<?php
if (!defined('ABSPATH')) { exit; }

final class HM_Inventory_WooCommerce {
    private $stock;
    private $db;

    public function __construct($stock, $db) {
        $this->stock = $stock;
        $this->db = $db;
    }

    public function init() {
        add_action('woocommerce_order_status_completed', [$this, 'handle_completed_order'], 20, 1);
    }

    public function handle_completed_order($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) return;
        if ($order->get_meta('_hm_inventory_processed')) return;

        $items = [];
        foreach ($order->get_items() as $item_id => $item) {
            $product = $item->get_product();
            if (!$product) continue;
            $product_id = $product->get_id();
            $qty = (float) $item->get_quantity();
            $line_total = (float) $item->get_total();
            $unit_price = $qty > 0 ? ($line_total / $qty) : 0;
            $items[] = [
                'product_id' => $product_id,
                'qty' => $qty,
                'unit_cost' => $this->stock->get_stock_row($product_id)['last_purchase_cost'] ?? 0,
                'unit_price' => $unit_price,
            ];
        }

        if (!empty($items)) {
            $this->stock->bulk_adjust($items, 'out', 0, 'WooCommerce completed order', $order_id, '', get_current_user_id());
        }
        $order->update_meta_data('_hm_inventory_processed', 1);
        $order->save();
    }
}
