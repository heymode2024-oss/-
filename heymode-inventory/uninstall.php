<?php
if (!defined('WP_UNINSTALL_PLUGIN')) { exit; }
global $wpdb;
$tables = [
    $wpdb->prefix . 'hm_inventory_transactions',
    $wpdb->prefix . 'hm_inventory_stock',
    $wpdb->prefix . 'hm_inventory_alerts',
    $wpdb->prefix . 'hm_inventory_alert_rules',
    $wpdb->prefix . 'hm_inventory_counterparties',
];
foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}
delete_option('hm_inventory_db_version');
