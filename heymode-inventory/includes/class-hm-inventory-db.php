<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_DB {
    public $version_option = 'hm_inventory_db_version';
    public $db_version = '1.0.0';
    public $tables = [];

    public function __construct() {
        global $wpdb;
        $this->tables = [
            'transactions' => $wpdb->prefix . 'hm_inventory_transactions',
            'stock'        => $wpdb->prefix . 'hm_inventory_stock',
            'alerts'       => $wpdb->prefix . 'hm_inventory_alerts',
            'rules'        => $wpdb->prefix . 'hm_inventory_alert_rules',
            'counterparties' => $wpdb->prefix . 'hm_inventory_counterparties',
        ];
    }

    public function init() {
        if (get_option($this->version_option) !== $this->db_version) {
            $this->create_tables();
            update_option($this->version_option, $this->db_version, false);
        }
    }

    public function create_tables() {
        global $wpdb;
        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        $charset = $wpdb->get_charset_collate();
        $t = $this->tables;

        $sql = [];
        $sql[] = "CREATE TABLE {$t['counterparties']} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            name VARCHAR(190) NOT NULL,
            phone VARCHAR(50) DEFAULT '',
            email VARCHAR(190) DEFAULT '',
            type VARCHAR(30) DEFAULT 'supplier',
            created_at DATETIME NOT NULL,
            PRIMARY KEY  (id),
            KEY type_idx (type),
            KEY name_idx (name)
        ) $charset;";

        $sql[] = "CREATE TABLE {$t['transactions']} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            order_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            invoice_no VARCHAR(100) DEFAULT '',
            counterparty_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            transaction_type VARCHAR(20) NOT NULL,
            qty DECIMAL(20,4) NOT NULL DEFAULT 0,
            unit_cost DECIMAL(20,4) NOT NULL DEFAULT 0,
            unit_price DECIMAL(20,4) NOT NULL DEFAULT 0,
            stock_after DECIMAL(20,4) NOT NULL DEFAULT 0,
            note TEXT NULL,
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            KEY product_idx (product_id),
            KEY order_idx (order_id),
            KEY type_idx (transaction_type),
            KEY created_at_idx (created_at),
            KEY cp_idx (counterparty_id)
        ) $charset;";

        $sql[] = "CREATE TABLE {$t['stock']} (
            product_id BIGINT UNSIGNED NOT NULL,
            sku VARCHAR(190) DEFAULT '',
            brand VARCHAR(190) DEFAULT '',
            inbound_qty DECIMAL(20,4) NOT NULL DEFAULT 0,
            outbound_qty DECIMAL(20,4) NOT NULL DEFAULT 0,
            current_qty DECIMAL(20,4) NOT NULL DEFAULT 0,
            last_purchase_cost DECIMAL(20,4) NOT NULL DEFAULT 0,
            last_counterparty_id BIGINT UNSIGNED NOT NULL DEFAULT 0,
            last_change_at DATETIME NOT NULL,
            last_outbound_at DATETIME DEFAULT NULL,
            average_cost DECIMAL(20,4) NOT NULL DEFAULT 0,
            PRIMARY KEY (product_id),
            KEY sku_idx (sku),
            KEY brand_idx (brand),
            KEY current_qty_idx (current_qty),
            KEY last_change_idx (last_change_at)
        ) $charset;";

        $sql[] = "CREATE TABLE {$t['alerts']} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL,
            threshold_qty DECIMAL(20,4) NOT NULL DEFAULT 0,
            notified_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY product_unique (product_id),
            KEY notified_idx (notified_at)
        ) $charset;";

        $sql[] = "CREATE TABLE {$t['rules']} (
            id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            product_id BIGINT UNSIGNED NOT NULL,
            threshold_qty DECIMAL(20,4) NOT NULL DEFAULT 0,
            created_by BIGINT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY product_unique (product_id),
            KEY threshold_idx (threshold_qty)
        ) $charset;";

        foreach ($sql as $statement) {
            dbDelta($statement);
        }
    }
}
