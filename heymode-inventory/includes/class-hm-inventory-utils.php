<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_Utils {
    public static function now_gmt() {
        return current_time('mysql', true);
    }

    public static function now_local() {
        return current_time('mysql');
    }

    public static function parse_date($date) {
        $date = sanitize_text_field($date);
        if (!$date) return '';
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) ? $date : '';
    }

    public static function get_brand_name($product_id) {
        $taxes = apply_filters('hm_inventory_brand_taxonomies', ['product_brand', 'pa_brand', 'brand']);
        foreach ((array) $taxes as $tax) {
            if (taxonomy_exists($tax)) {
                $terms = get_the_terms($product_id, $tax);
                if (!is_wp_error($terms) && !empty($terms)) {
                    return $terms[0]->name;
                }
            }
        }
        return '';
    }

    public static function get_product_name($product_id) {
        $product = wc_get_product($product_id);
        return $product ? $product->get_name() : get_the_title($product_id);
    }

    public static function get_thumbnail($product_id, $size = 'thumbnail') {
        return get_the_post_thumbnail($product_id, $size, ['style' => 'width:48px;height:48px;object-fit:cover;border-radius:8px;']);
    }

    public static function maybe_float($value) {
        if ($value === '' || $value === null) return 0.0;
        return (float) wc_format_decimal($value, wc_get_price_decimals());
    }

    public static function maybe_int($value) {
        return (int) $value;
    }

    public static function number($value, $decimals = 0) {
        return number_format((float) $value, $decimals, '.', ',');
    }

    public static function csv_headers($filename) {
        nocache_headers();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename=' . $filename);
    }
}
