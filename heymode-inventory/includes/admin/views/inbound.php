<div class="wrap hm-wrap">
  <h1>ورود به انبار</h1>
  <p><button class="button button-primary" id="hm-open-inbound">+ ثبت فاکتور جدید</button></p>
  <div class="hm-panel" id="hm-inbound-panel" style="display:none;">
    <div class="hm-form-grid">
      <label>طرف حساب
        <select id="hm-counterparty-select">
          <option value="">انتخاب کنید</option>
          <?php foreach ($counterparties as $cp): ?>
            <option value="<?php echo esc_attr($cp['id']); ?>"><?php echo esc_html($cp['name']); ?></option>
          <?php endforeach; ?>
        </select>
      </label>
      <label>فاکتور / شماره مرجع
        <input type="text" id="hm-invoice-no" value="" />
      </label>
      <label>طرف حساب جدید
        <input type="text" id="hm-new-counterparty-name" placeholder="نام" />
      </label>
      <button class="button" id="hm-add-counterparty">افزودن طرف حساب</button>
      <label>جستجوی محصول
        <input type="text" id="hm-product-search" placeholder="نام، برند یا SKU" />
      </label>
    </div>
    <div id="hm-product-results" class="hm-results"></div>
    <table class="widefat striped hm-table" id="hm-inbound-items">
      <thead><tr><th>محصول</th><th>SKU</th><th>برند</th><th>تعداد</th><th>قیمت خرید</th><th></th></tr></thead>
      <tbody></tbody>
    </table>
    <p><button class="button button-primary button-large" id="hm-save-inbound">ثبت نهایی فاکتور</button></p>
  </div>
</div>
