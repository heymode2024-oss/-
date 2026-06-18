<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_Stock {
    private $db;
    private $table_stock;
    private $table_transactions;
    private $table_alerts;
    private $table_rules;

    public function __construct($db) {
        $this->db = $db;
    }

    public function init() {
        $this->table_stock = $this->db->tables['stock'];
        $this->table_transactions = $this->db->tables['transactions'];
        $this->table_alerts = $this->db->tables['alerts'];
        $this->table_rules = $this->db->tables['rules'];
    }

    public function get_stock_row($product_id) {
        global $wpdb;
        return $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table_stock} WHERE product_id = %d", $product_id), ARRAY_A);
    }

    public function get_current_qty($product_id) {
        $row = $this->get_stock_row($product_id);
        return $row ? (float) $row['current_qty'] : 0.0;
    }

    public function upsert_stock_from_transaction($product_id, $delta_qty, $unit_cost, $counterparty_id, $transaction_type, $note = '', $order_id = 0, $invoice_no = '', $unit_price = 0, $created_by = 0) {
        global $wpdb;
        $product = wc_get_product($product_id);
        if (!$product) {
            return new WP_Error('invalid_product', __('Invalid product', 'heymode-inventory'));
        }

        $existing = $this->get_stock_row($product_id);
        $now = HM_Inventory_Utils::now_gmt();
        $sku = $product->get_sku();
        $brand = HM_Inventory_Utils::get_brand_name($product_id);
        $delta_qty = (float) $delta_qty;
        $unit_cost = (float) $unit_cost;
        $unit_price = (float) $unit_price;

        $current = $existing ? (float) $existing['current_qty'] : 0.0;
        $inbound = $existing ? (float) $existing['inbound_qty'] : 0.0;
        $outbound = $existing ? (float) $existing['outbound_qty'] : 0.0;
        $last_purchase_cost = $existing ? (float) $existing['last_purchase_cost'] : 0.0;
        $avg_cost = $existing ? (float) $existing['average_cost'] : 0.0;

        if ($delta_qty > 0) {
            $inbound += $delta_qty;
            $new_current = $current + $delta_qty;
            $avg_cost = $new_current > 0 ? (($avg_cost * max($current, 0)) + ($unit_cost * $delta_qty)) / $new_current : $unit_cost;
            $last_purchase_cost = $unit_cost;
        } else {
            $outbound += abs($delta_qty);
            $new_current = $current + $delta_qty;
        }

        $stock_data = [
            'product_id' => $product_id,
            'sku' => $sku,
            'brand' => $brand,
            'inbound_qty' => $inbound,
            'outbound_qty' => $outbound,
            'current_qty' => $new_current,
            'last_purchase_cost' => $last_purchase_cost,
            'last_counterparty_id' => (int) $counterparty_id,
            'last_change_at' => $now,
            'last_outbound_at' => $delta_qty < 0 ? $now : ($existing['last_outbound_at'] ?? null),
            'average_cost' => $avg_cost,
        ];

        if ($existing) {
            $wpdb->update($this->table_stock, $stock_data, ['product_id' => $product_id]);
        } else {
            $wpdb->insert($this->table_stock, $stock_data);
        }

        $after = $new_current;
        $wpdb->insert($this->table_transactions, [
            'product_id' => $product_id,
            'order_id' => $order_id,
            'invoice_no' => $invoice_no,
            'counterparty_id' => (int) $counterparty_id,
            'transaction_type' => $transaction_type,
            'qty' => abs($delta_qty),
            'unit_cost' => $unit_cost,
            'unit_price' => $unit_price,
            'stock_after' => $after,
            'note' => $note,
            'created_by' => (int) $created_by,
            'created_at' => $now,
        ]);

        $this->sync_alert_state($product_id, $after, $now);
        return true;
    }

    public function bulk_adjust(array $items, $direction, $counterparty_id = 0, $note = '', $order_id = 0, $invoice_no = '', $created_by = 0) {
        $results = [];
        foreach ($items as $item) {
            $product_id = absint($item['product_id'] ?? 0);
            $qty = (float) ($item['qty'] ?? 0);
            $unit_cost = (float) ($item['unit_cost'] ?? 0);
            $unit_price = (float) ($item['unit_price'] ?? 0);
            if (!$product_id || $qty <= 0) continue;
            $delta = $direction === 'in' ? $qty : (-1 * $qty);
            $results[] = $this->upsert_stock_from_transaction($product_id, $delta, $unit_cost, $counterparty_id, $direction === 'in' ? 'inbound' : 'outbound', $note, $order_id, $invoice_no, $unit_price, $created_by);
        }
        return $results;
    }

    public function sync_alert_state($product_id, $current_qty, $now = null) {
        global $wpdb;
        $now = $now ?: HM_Inventory_Utils::now_gmt();
        $rule = $wpdb->get_row($wpdb->prepare("SELECT * FROM {$this->table_rules} WHERE product_id = %d", $product_id), ARRAY_A);

        if (!$rule) {
            $wpdb->delete($this->table_alerts, ['product_id' => $product_id]);
            return;
        }

        $threshold = (float) $rule['threshold_qty'];
        if ((float) $current_qty <= $threshold) {
            $wpdb->replace($this->table_alerts, [
                'product_id' => $product_id,
                'threshold_qty' => $threshold,
                'notified_at' => $now,
                'created_at' => $now,
            ]);
        } else {
            $wpdb->delete($this->table_alerts, ['product_id' => $product_id]);
        }
    }

    public function set_rule($product_id, $threshold_qty, $created_by = 0) {
        global $wpdb;
        $now = HM_Inventory_Utils::now_gmt();
        $wpdb->replace($this->table_rules, [
            'product_id' => (int) $product_id,
            'threshold_qty' => (float) $threshold_qty,
            'created_by' => (int) $created_by,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $current = $this->get_current_qty($product_id);
        $this->sync_alert_state($product_id, $current, $now);
        return true;
    }

    public function delete_rule($product_id) {
        global $wpdb;
        $wpdb->delete($this->table_rules, ['product_id' => (int) $product_id]);
        $wpdb->delete($this->table_alerts, ['product_id' => (int) $product_id]);
        return true;
    }

    public function get_alerts() {
        global $wpdb;
        return $wpdb->get_results("SELECT a.*, s.current_qty, s.last_purchase_cost, s.last_counterparty_id, p.post_title FROM {$this->table_alerts} a LEFT JOIN {$this->table_stock} s ON s.product_id = a.product_id LEFT JOIN {$wpdb->posts} p ON p.ID = a.product_id ORDER BY a.notified_at DESC", ARRAY_A);
    }

    public function get_stock_list($args = []) {
        global $wpdb;
        $defaults = ['search' => '', 'paged' => 1, 'per_page' => 30, 'orderby' => 'last_change_at', 'order' => 'DESC'];
        $args = wp_parse_args($args, $defaults);
        $where = 'WHERE 1=1';
        $params = [];
        if ($args['search']) {
            $search = '%' . $wpdb->esc_like($args['search']) . '%';
            $where .= " AND (p.post_title LIKE %s OR s.sku LIKE %s OR s.brand LIKE %s)";
            $params = [$search, $search, $search];
        }
        $offset = max(0, ((int) $args['paged'] - 1) * (int) $args['per_page']);
        $orderby = preg_replace('/[^a-z_]/i', '', $args['orderby']);
        $order = strtoupper($args['order']) === 'ASC' ? 'ASC' : 'DESC';
        $sql = "SELECT s.*, p.post_title, p.post_status FROM {$this->table_stock} s LEFT JOIN {$wpdb->posts} p ON p.ID = s.product_id {$where} ORDER BY {$orderby} {$order} LIMIT %d OFFSET %d";
        $params[] = (int) $args['per_page'];
        $params[] = $offset;
        return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    }
}
