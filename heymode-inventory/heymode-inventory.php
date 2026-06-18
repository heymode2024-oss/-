<?php
/**
 * Plugin Name: Heymode Inventory
 * Description: Professional WooCommerce inventory management for inbound/outbound stock, reports, alerts, and Excel exports.
 * Version: 1.0.0
 * Author: OpenAI
 * Text Domain: heymode-inventory
 */

if (!defined('ABSPATH')) {
    exit;
}

define('HM_INV_VERSION', '1.0.0');
define('HM_INV_FILE', __FILE__);
define('HM_INV_PATH', plugin_dir_path(__FILE__));
define('HM_INV_URL', plugin_dir_url(__FILE__));
define('HM_INV_BASENAME', plugin_basename(__FILE__));

require_once HM_INV_PATH . 'includes/class-hm-inventory-plugin.php';
register_activation_hook(__FILE__, ['HM_Inventory_Activator', 'activate']);
register_deactivation_hook(__FILE__, ['HM_Inventory_Activator', 'deactivate']);

function hm_inventory_boot() {
    return HM_Inventory_Plugin::instance();
}
hm_inventory_boot();
