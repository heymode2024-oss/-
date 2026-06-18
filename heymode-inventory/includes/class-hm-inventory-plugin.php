<?php
if (!defined('ABSPATH')) { exit; }

require_once HM_INV_PATH . 'includes/class-hm-inventory-utils.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-db.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-activator.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-stock.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-exporter.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-reports.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-woocommerce.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-ajax.php';
require_once HM_INV_PATH . 'includes/class-hm-inventory-admin.php';

final class HM_Inventory_Plugin {
    private static $instance = null;
    public $db;
    public $stock;
    public $reports;
    public $exporter;
    public $admin;
    public $ajax;
    public $wc;

    public static function instance() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $this->db = new HM_Inventory_DB();
        $this->stock = new HM_Inventory_Stock($this->db);
        $this->reports = new HM_Inventory_Reports($this->db, $this->stock);
        $this->exporter = new HM_Inventory_Exporter();
        $this->wc = new HM_Inventory_WooCommerce($this->stock, $this->db);
        $this->ajax = new HM_Inventory_AJAX($this->stock, $this->reports, $this->exporter, $this->db);
        $this->admin = new HM_Inventory_Admin($this->stock, $this->reports, $this->exporter, $this->db);

        add_action('plugins_loaded', [$this, 'bootstrap']);
    }

    public function bootstrap() {
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', function () {
                if (!current_user_can('manage_woocommerce')) { return; }
                echo '<div class="notice notice-error"><p>' . esc_html__('Heymode Inventory نیاز به WooCommerce دارد.', 'heymode-inventory') . '</p></div>';
            });
            return;
        }

        $this->db->init();
        $this->stock->init();
        $this->reports->init();
        $this->wc->init();
        $this->ajax->init();
        $this->admin->init();
    }
}
