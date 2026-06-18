<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_AJAX {
    private $stock;
    private $reports;
    private $exporter;
    private $db;

    public function __construct($stock, $reports, $exporter, $db) {
        $this->stock = $stock;
        $this->reports = $reports;
        $this->exporter = $exporter;
        $this->db = $db;
    }

    public function init() {
        $actions = [
            'hm_inventory_search_products',
            'hm_inventory_save_inbound',
            'hm_inventory_get_counterparties',
            'hm_inventory_add_counterparty',
            'hm_inventory_save_alert_rule',
            'hm_inventory_delete_alert_rule',
            'hm_inventory_export_report',
        ];
        foreach ($actions as $action) {
            add_action('wp_ajax_' . $action, [$this, str_replace('hm_inventory_', '', $action)]);
        }
    }

    private function must_manage() {
        if (!current_user_can('manage_woocommerce')) {
            wp_send_json_error(['message' => __('Unauthorized', 'heymode-inventory')], 403);
        }
    }

    public function search_products() {
        $this->must_manage();
        check_ajax_referer('hm_inventory_nonce', 'nonce');
        global $wpdb;
        $q = sanitize_text_field($_POST['q'] ?? '');
        $like = '%' . $wpdb->esc_like($q) . '%';
        $brand_tax = apply_filters('hm_inventory_brand_taxonomies', ['product_brand', 'pa_brand', 'brand']);
        $tax_join = '';
        $tax_select = '"" AS brand';
        if (!empty($brand_tax)) {
            $tax_join = "LEFT JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID LEFT JOIN {$wpdb->term_taxonomy} ttax ON ttax.term_taxonomy_id = tr.term_taxonomy_id LEFT JOIN {$wpdb->terms} t ON t.term_id = ttax.term_id";
            $tax_select = 'COALESCE(t.name, "") AS brand';
        }
        $sql = "SELECT DISTINCT p.ID, p.post_title, pm.meta_value AS sku, {$tax_select}
                FROM {$wpdb->posts} p
                LEFT JOIN {$wpdb->postmeta} pm ON pm.post_id = p.ID AND pm.meta_key = '_sku'
                {$tax_join}
                WHERE p.post_type='product' AND p.post_status IN ('publish','private')
                AND (p.post_title LIKE %s OR pm.meta_value LIKE %s OR t.name LIKE %s)
                ORDER BY p.post_title ASC LIMIT 30";
        $rows = $wpdb->get_results($wpdb->prepare($sql, $like, $like, $like), ARRAY_A);
        wp_send_json_success(['items' => $rows]);
    }

    public function get_counterparties() {
        $this->must_manage();
        check_ajax_referer('hm_inventory_nonce', 'nonce');
        global $wpdb;
        $rows = $wpdb->get_results("SELECT * FROM {$this->db->tables['counterparties']} ORDER BY name ASC", ARRAY_A);
        wp_send_json_success(['items' => $rows]);
    }

    public function add_counterparty() {
        $this->must_manage();
        check_ajax_referer('hm_inventory_nonce', 'nonce');
        global $wpdb;
        $name = sanitize_text_field($_POST['name'] ?? '');
        if (!$name) wp_send_json_error(['message' => __('Name required', 'heymode-inventory')], 400);
        $wpdb->insert($this->db->tables['counterparties'], [
            'name' => $name,
            'phone' => sanitize_text_field($_POST['phone'] ?? ''),
            'email' => sanitize_email($_POST['email'] ?? ''),
            'type' => sanitize_text_field($_POST['type'] ?? 'supplier'),
            'created_at' => HM_Inventory_Utils::now_gmt(),
        ]);
        wp_send_json_success(['id' => $wpdb->insert_id]);
    }

    public function save_inbound() {
        $this->must_manage();
        check_ajax_referer('hm_inventory_nonce', 'nonce');
        $counterparty_id = absint($_POST['counterparty_id'] ?? 0);
        $invoice_no = sanitize_text_field($_POST['invoice_no'] ?? '');
        $items = json_decode(stripslashes($_POST['items'] ?? '[]'), true);
        if (!is_array($items) || empty($items)) {
            wp_send_json_error(['message' => __('No items', 'heymode-inventory')], 400);
        }
        $this->stock->bulk_adjust($items, 'in', $counterparty_id, $invoice_no, 0, $invoice_no, get_current_user_id());
        wp_send_json_success(['message' => __('Saved', 'heymode-inventory')]);
    }

    public function save_alert_rule() {
        $this->must_manage();
        check_ajax_referer('hm_inventory_nonce', 'nonce');
        $product_id = absint($_POST['product_id'] ?? 0);
        $threshold = (float) ($_POST['threshold'] ?? 0);
        $this->stock->set_rule($product_id, $threshold, get_current_user_id());
        wp_send_json_success(['message' => __('Rule saved', 'heymode-inventory')]);
    }

    public function delete_alert_rule() {
        $this->must_manage();
        check_ajax_referer('hm_inventory_nonce', 'nonce');
        $product_id = absint($_POST['product_id'] ?? 0);
        $this->stock->delete_rule($product_id);
        wp_send_json_success(['message' => __('Rule deleted', 'heymode-inventory')]);
    }

    public function export_report() {
        $this->must_manage();
        check_ajax_referer('hm_inventory_nonce', 'nonce');
        $type = sanitize_text_field($_GET['type'] ?? $_POST['type'] ?? 'stock');
        $from = HM_Inventory_Utils::parse_date($_GET['from'] ?? $_POST['from'] ?? '');
        $to = HM_Inventory_Utils::parse_date($_GET['to'] ?? $_POST['to'] ?? '');
        $format = sanitize_text_field($_GET['format'] ?? 'xlsx');

        switch ($type) {
            case 'category': $rows = $this->reports->category_report($from, $to); break;
            case 'sales': $rows = $this->reports->sales_turnover_report($from, $to); break;
            case 'search': $rows = $this->reports->product_search_report(absint($_GET['product_id'] ?? 0), $from, $to); break;
            case 'dead': $rows = $this->reports->dead_stock_report($from, $to); break;
            case 'flow': $rows = $this->reports->inventory_flow_report(absint($_GET['product_id'] ?? 0), $from, $to); break;
            case 'value': $rows = $this->reports->stock_value_report(); break;
            case 'no_movement': $rows = $this->reports->no_movement_report($from, $to); break;
            case 'alerts': $rows = $this->stock->get_alerts(); break;
            default: $rows = $this->stock->get_stock_list(['per_page' => 5000]); break;
        }

        $filename = 'heymode-inventory-' . $type . '-' . gmdate('Ymd-His') . '.xlsx';
        if ($format === 'csv') {
            $this->exporter->export_csv(str_replace('.xlsx', '.csv', $filename), $rows);
        }
        $this->exporter->export_xlsx($filename, $rows, ucfirst($type));
    }
}
