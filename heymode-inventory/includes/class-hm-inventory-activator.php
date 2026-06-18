<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_Activator {
    public static function activate() {
        if (!class_exists('WooCommerce')) {
            deactivate_plugins(HM_INV_BASENAME);
            wp_die(esc_html__('Heymode Inventory requires WooCommerce.', 'heymode-inventory'));
        }
        $db = new HM_Inventory_DB();
        $db->create_tables();
        update_option($db->version_option, $db->db_version, false);
        flush_rewrite_rules();
    }

    public static function deactivate() {
        flush_rewrite_rules();
    }
}
