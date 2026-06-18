<div class="wrap hm-wrap">
  <h1>گزارش</h1>
  <div class="hm-card">
    <p>فیلتر تاریخ شمسی/میلادی را می‌توان در مرحله بعدی به تقویم افزونه‌ای متصل کرد. در این نسخه، خروجی و فیلتر تاریخ میلادی پشتیبانی شده است.</p>
    <form method="get" action="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
      <input type="hidden" name="action" value="hm_inventory_export_report" />
      <input type="hidden" name="nonce" value="<?php echo esc_attr(wp_create_nonce('hm_inventory_nonce')); ?>" />
      <select name="type">
        <option value="stock">موجودی</option>
        <option value="category">دسته‌بندی</option>
        <option value="sales">فروش و گردش</option>
        <option value="dead">راکد</option>
        <option value="value">ارزش موجودی</option>
        <option value="no_movement">بدون حرکت</option>
        <option value="alerts">اخطار</option>
      </select>
      <select name="format"><option value="xlsx">Excel</option><option value="csv">CSV</option></select>
      <input type="date" name="from" />
      <input type="date" name="to" />
      <button class="button button-primary">دانلود گزارش</button>
    </form>
  </div>
</div>
