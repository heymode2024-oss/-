<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_Reports {
    private $db;
    private $stock;

    public function __construct($db, $stock) {
        $this->db = $db;
        $this->stock = $stock;
    }

    public function init() {}

    public function date_filter_sql($from, $to, &$params = []) {
        global $wpdb;
        $where = 'WHERE 1=1';
        if ($from) {
            $where .= ' AND t.created_at >= %s';
            $params[] = $from . ' 00:00:00';
        }
        if ($to) {
            $where .= ' AND t.created_at <= %s';
            $params[] = $to . ' 23:59:59';
        }
        return $where;
    }

    public function category_report($from = '', $to = '') {
        global $wpdb;
        $params = [];
        $date_sql = $this->date_filter_sql($from, $to, $params);
        $sql = "SELECT tt.term_id, tt.name AS category_name, p.ID AS product_id, p.post_title, s.sku, s.current_qty,
                SUM(CASE WHEN t.transaction_type='inbound' THEN t.qty ELSE 0 END) AS inbound_qty,
                SUM(CASE WHEN t.transaction_type='outbound' THEN t.qty ELSE 0 END) AS outbound_qty
            FROM {$this->db->tables['transactions']} t
            INNER JOIN {$wpdb->posts} p ON p.ID = t.product_id
            LEFT JOIN {$this->db->tables['stock']} s ON s.product_id = p.ID
            LEFT JOIN {$wpdb->term_relationships} tr ON tr.object_id = p.ID
            LEFT JOIN {$wpdb->term_taxonomy} ttax ON ttax.term_taxonomy_id = tr.term_taxonomy_id AND ttax.taxonomy = 'product_cat'
            LEFT JOIN {$wpdb->terms} tt ON tt.term_id = ttax.term_id
            {$date_sql}
            GROUP BY tt.term_id, p.ID
            ORDER BY tt.name, p.post_title";
        return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    }

    public function sales_turnover_report($from = '', $to = '') {
        global $wpdb;
        $params = [];
        $date_sql = $this->date_filter_sql($from, $to, $params);
        $sql = "SELECT t.product_id, p.post_title, s.sku, s.last_purchase_cost, t.unit_price AS last_sale_price,
                SUM(CASE WHEN t.transaction_type='inbound' THEN t.qty ELSE 0 END) AS inbound_qty,
                SUM(CASE WHEN t.transaction_type='outbound' THEN t.qty ELSE 0 END) AS sold_qty,
                MAX(t.created_at) AS last_tx_at
            FROM {$this->db->tables['transactions']} t
            INNER JOIN {$wpdb->posts} p ON p.ID = t.product_id
            LEFT JOIN {$this->db->tables['stock']} s ON s.product_id = p.ID
            {$date_sql}
            GROUP BY t.product_id
            HAVING sold_qty > 0 OR inbound_qty > 0
            ORDER BY sold_qty DESC";
        return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    }

    public function product_search_report($product_id = 0, $from = '', $to = '') {
        global $wpdb;
        $params = [];
        $where = $this->date_filter_sql($from, $to, $params);
        if ($product_id) {
            $where .= ' AND t.product_id = %d';
            $params[] = (int) $product_id;
        }
        $sql = "SELECT t.product_id, p.post_title, s.sku, t.counterparty_id, cp.name AS counterparty_name,
                SUM(CASE WHEN t.transaction_type='inbound' THEN t.qty ELSE 0 END) AS inbound_qty,
                SUM(CASE WHEN t.transaction_type='outbound' THEN t.qty ELSE 0 END) AS outbound_qty,
                MIN(t.created_at) AS first_tx_at,
                MAX(t.created_at) AS last_tx_at
            FROM {$this->db->tables['transactions']} t
            INNER JOIN {$wpdb->posts} p ON p.ID = t.product_id
            LEFT JOIN {$this->db->tables['stock']} s ON s.product_id = p.ID
            LEFT JOIN {$this->db->prefix}hm_inventory_counterparties cp ON cp.id = t.counterparty_id
            {$where}
            GROUP BY t.product_id, t.counterparty_id
            ORDER BY last_tx_at DESC";
        return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    }

    public function dead_stock_report($from = '', $to = '') {
        global $wpdb;
        $current_date = current_time('mysql', true);
        $sql = "SELECT s.product_id, p.post_title, s.sku, s.current_qty, s.average_cost, s.last_outbound_at,
                    DATEDIFF(%s, COALESCE(s.last_outbound_at, '1970-01-01 00:00:00')) AS days_without_sale,
                    (s.current_qty * s.average_cost) AS stock_value
                FROM {$this->db->tables['stock']} s
                INNER JOIN {$wpdb->posts} p ON p.ID = s.product_id
                WHERE s.current_qty > 0
                ORDER BY days_without_sale DESC, stock_value DESC";
        return $wpdb->get_results($wpdb->prepare($sql, $current_date), ARRAY_A);
    }

    public function stock_value_report() {
        global $wpdb;
        $sql = "SELECT s.product_id, p.post_title, s.sku, s.current_qty, s.average_cost, (s.current_qty * s.average_cost) AS stock_value
                FROM {$this->db->tables['stock']} s INNER JOIN {$wpdb->posts} p ON p.ID = s.product_id ORDER BY stock_value DESC";
        return $wpdb->get_results($sql, ARRAY_A);
    }

    public function inventory_flow_report($product_id = 0, $from = '', $to = '') {
        global $wpdb;
        $params = [];
        $where = $this->date_filter_sql($from, $to, $params);
        if ($product_id) { $where .= ' AND t.product_id = %d'; $params[] = (int) $product_id; }
        $sql = "SELECT t.product_id, p.post_title, s.sku,
                SUM(CASE WHEN t.transaction_type='inbound' THEN t.qty ELSE 0 END) AS purchase_qty,
                SUM(CASE WHEN t.transaction_type='outbound' THEN t.qty ELSE 0 END) AS sale_qty,
                MIN(CASE WHEN t.transaction_type='inbound' THEN t.stock_after END) AS opening_stock,
                MAX(t.stock_after) AS ending_stock
                FROM {$this->db->tables['transactions']} t
                INNER JOIN {$wpdb->posts} p ON p.ID = t.product_id
                LEFT JOIN {$this->db->tables['stock']} s ON s.product_id = p.ID
                {$where}
                GROUP BY t.product_id";
        return $wpdb->get_results($wpdb->prepare($sql, $params), ARRAY_A);
    }

    public function no_movement_report($from = '', $to = '') {
        global $wpdb;
        $params = [];
        $date_sql = $this->date_filter_sql($from, $to, $params);
        $sql = "SELECT s.product_id, p.post_title, s.sku, s.current_qty
                FROM {$this->db->tables['stock']} s
                INNER JOIN {$wpdb->posts} p ON p.ID = s.product_id
                LEFT JOIN {$this->db->tables['transactions']} t ON t.product_id = s.product_id AND 1=1
                GROUP BY s.product_id
                HAVING SUM(CASE WHEN t.created_at BETWEEN %s AND %s THEN 1 ELSE 0 END)=0";
        if ($from && $to) {
            return $wpdb->get_results($wpdb->prepare($sql, $from . ' 00:00:00', $to . ' 23:59:59'), ARRAY_A);
        }
        $sql = "SELECT s.product_id, p.post_title, s.sku, s.current_qty FROM {$this->db->tables['stock']} s INNER JOIN {$wpdb->posts} p ON p.ID = s.product_id ORDER BY p.post_title";
        return $wpdb->get_results($sql, ARRAY_A);
    }
}
