<div class="wrap hm-wrap">
  <h1>حد اخطار</h1>
  <div class="hm-card">
    <h3>تنظیمات</h3>
    <p>از جستجوی محصول در پنل ورود به انبار می‌توان برای تعریف حد اخطار استفاده کرد. در این نسخه API ذخیره‌سازی آماده است.</p>
  </div>
  <table class="widefat striped hm-table">
    <thead><tr><th>ردیف</th><th>Thumbnail</th><th>نام محصول</th><th>باقی‌مانده</th><th>قیمت خرید قبلی</th><th>آخرین طرف حساب</th><th>تاریخ دریافت اخطار</th></tr></thead>
    <tbody>
      <?php foreach ($alerts as $i => $row): ?>
        <tr>
          <td><?php echo (int) $i + 1; ?></td>
          <td><?php echo HM_Inventory_Utils::get_thumbnail($row['product_id']); ?></td>
          <td><?php echo esc_html($row['post_title']); ?></td>
          <td><?php echo esc_html($row['current_qty']); ?></td>
          <td><?php echo esc_html($row['last_purchase_cost']); ?></td>
          <td><?php echo esc_html($row['last_counterparty_id']); ?></td>
          <td><?php echo esc_html($row['notified_at']); ?></td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
</div>
