<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_Admin {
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
        add_action('admin_menu', [$this, 'menu']);
        add_action('admin_enqueue_scripts', [$this, 'assets']);
    }

    public function menu() {
        $cap = 'manage_woocommerce';
        $slug = 'hm-inventory';
        add_menu_page(__('انبار هی‌مد', 'heymode-inventory'), __('انبار هی‌مد', 'heymode-inventory'), $cap, $slug, [$this, 'render_dashboard'], 'dashicons-archive', 56);
        add_submenu_page($slug, __('ورود به انبار', 'heymode-inventory'), __('ورود به انبار', 'heymode-inventory'), $cap, 'hm-inventory-inbound', [$this, 'render_inbound']);
        add_submenu_page($slug, __('خروج از انبار', 'heymode-inventory'), __('خروج از انبار', 'heymode-inventory'), $cap, 'hm-inventory-outbound', [$this, 'render_outbound']);
        add_submenu_page($slug, __('باقی‌مانده انبار', 'heymode-inventory'), __('باقی‌مانده انبار', 'heymode-inventory'), $cap, 'hm-inventory-stock', [$this, 'render_stock']);
        add_submenu_page($slug, __('گزارش', 'heymode-inventory'), __('گزارش', 'heymode-inventory'), $cap, 'hm-inventory-reports', [$this, 'render_reports']);
        add_submenu_page($slug, __('حد اخطار', 'heymode-inventory'), __('حد اخطار', 'heymode-inventory'), $cap, 'hm-inventory-alerts', [$this, 'render_alerts']);
    }

    public function assets($hook) {
        if (strpos($hook, 'hm-inventory') === false) return;
        wp_enqueue_style('hm-inventory-admin', HM_INV_URL . 'includes/assets/admin.css', [], HM_INV_VERSION);
        wp_enqueue_script('hm-inventory-admin', HM_INV_URL . 'includes/assets/admin.js', ['jquery'], HM_INV_VERSION, true);
        wp_localize_script('hm-inventory-admin', 'HMInventory', [
            'ajaxUrl' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('hm_inventory_nonce'),
        ]);
    }

    private function render_view($file, $vars = []) {
        extract($vars);
        include HM_INV_PATH . 'includes/admin/views/' . $file;
    }

    public function render_dashboard() { $this->render_view('dashboard.php'); }
    public function render_inbound() { $this->render_view('inbound.php', ['counterparties' => $this->get_counterparties()]); }
    public function render_outbound() { $this->render_view('outbound.php'); }
    public function render_stock() { $this->render_view('stock.php', ['rows' => $this->stock->get_stock_list(['per_page' => 200])]); }
    public function render_reports() { $this->render_view('reports.php'); }
    public function render_alerts() { $this->render_view('alerts.php', ['alerts' => $this->stock->get_alerts(), 'rules' => $this->get_rules()]); }

    private function get_counterparties() {
        global $wpdb;
        return $wpdb->get_results("SELECT * FROM {$this->db->tables['counterparties']} ORDER BY name ASC", ARRAY_A);
    }

    private function get_rules() {
        global $wpdb;
        return $wpdb->get_results("SELECT r.*, p.post_title FROM {$this->db->tables['rules']} r LEFT JOIN {$wpdb->posts} p ON p.ID = r.product_id ORDER BY r.updated_at DESC", ARRAY_A);
    }
}
