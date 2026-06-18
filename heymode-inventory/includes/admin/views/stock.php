<div class="wrap hm-wrap">
  <h1>باقی‌مانده انبار</h1>
  <div class="hm-export-row">
    <a class="button" href="<?php echo esc_url(admin_url('admin-ajax.php?action=hm_inventory_export_report&type=stock&format=csv&nonce=' . wp_create_nonce('hm_inventory_nonce'))); ?>">خروجی اکسل</a>
  </div>
  <table class="widefat striped hm-table">
    <thead><tr><th>تصویر</th><th>نام محصول</th><th>SKU</th><th>برند</th><th>ورود</th><th>خروج</th><th>باقی‌مانده</th><th>آخرین قیمت خرید</th><th>آخرین طرف حساب</th><th>آخرین تغییر</th></tr></thead>
    <tbody>
      <?php foreach ($rows as $row): ?>
        <tr class="<?php echo ((float)$row['current_qty'] < 0) ? 'hm-negative' : ''; ?>">
          <td><?php echo HM_Inventory_Utils::get_thumbnail($row['product_id']); ?></td>
          <td><?php echo esc_html($row['post_title']); ?></td>
          <td><?php echo esc_html($row['sku']); ?></td>
          <td><?php echo esc_html($row['brand']); ?></td>
          <td><?php echo esc_html($row['inbound_qty']); ?></td>
          <td><?php echo esc_html($row['outbound_qty']); ?></td>
          <td><?php echo esc_html($row['current_qty']); ?></td>
          <td><?php echo esc_html($row['last_purchase_cost']); ?></td>
          <td><?php echo esc_html($row['last_counterparty_id']); ?></td>
          <td><?php echo esc_html($row['last_change_at']); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
