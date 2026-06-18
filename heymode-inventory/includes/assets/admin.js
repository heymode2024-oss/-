jQuery(function($){
  const state = { items: [] };

  function renderItems() {
    const $tbody = $('#hm-inbound-items tbody');
    $tbody.empty();
    state.items.forEach((item, idx) => {
      const tr = $('<tr/>');
      tr.append($('<td/>').text(item.name));
      tr.append($('<td/>').text(item.sku || ''));
      tr.append($('<td/>').text(item.brand || ''));
      tr.append($('<td/>').html('<input type="number" min="1" step="1" class="hm-qty" data-idx="'+idx+'" value="'+item.qty+'" style="width:90px">'));
      tr.append($('<td/>').html('<input type="number" min="0" step="0.01" class="hm-cost" data-idx="'+idx+'" value="'+item.unit_cost+'" style="width:120px">'));
      tr.append($('<td/>').html('<button class="button hm-remove" data-idx="'+idx+'">حذف</button>'));
      $tbody.append(tr);
    });
  }

  $('#hm-open-inbound').on('click', function(){ $('#hm-inbound-panel').slideToggle(180); });

  let timer;
  $('#hm-product-search').on('input', function(){
    clearTimeout(timer);
    const q = $(this).val();
    timer = setTimeout(() => {
      $.post(HMInventory.ajaxUrl, {action:'hm_inventory_search_products', nonce:HMInventory.nonce, q}, function(resp){
        const $box = $('#hm-product-results').empty();
        if (!resp.success) return;
        (resp.data.items || []).forEach(item => {
          const div = $('<div class="hm-result-item"/>');
          div.data('item', item);
          div.text(item.post_title + ' — SKU: ' + (item.sku || '') + ' — برند: ' + (item.brand || ''));
          $box.append(div);
        });
      });
    }, 250);
  });

  $(document).on('click', '.hm-result-item', function(){
    const item = $(this).data('item');
    const exists = state.items.find(x => x.product_id == item.ID);
    if (exists) { exists.qty = (parseInt(exists.qty,10) || 0) + 1; }
    else { state.items.push({product_id:item.ID, name:item.post_title, sku:item.sku, brand:item.brand, qty:1, unit_cost:0, unit_price:0}); }
    renderItems();
  });

  $(document).on('click', '.hm-remove', function(){
    state.items.splice(parseInt($(this).data('idx'),10), 1);
    renderItems();
  });

  $(document).on('input', '.hm-qty', function(){ state.items[parseInt($(this).data('idx'),10)].qty = $(this).val(); });
  $(document).on('input', '.hm-cost', function(){ state.items[parseInt($(this).data('idx'),10)].unit_cost = $(this).val(); });

  $('#hm-add-counterparty').on('click', function(e){
    e.preventDefault();
    const name = $('#hm-new-counterparty-name').val();
    $.post(HMInventory.ajaxUrl, {action:'hm_inventory_add_counterparty', nonce:HMInventory.nonce, name}, function(resp){
      if (resp.success) location.reload();
      else alert(resp.data.message || 'Error');
    });
  });

  $('#hm-save-inbound').on('click', function(e){
    e.preventDefault();
    if (!confirm('فاکتور ثبت شود؟')) return;
    $.post(HMInventory.ajaxUrl, {
      action:'hm_inventory_save_inbound',
      nonce:HMInventory.nonce,
      counterparty_id: $('#hm-counterparty-select').val(),
      invoice_no: $('#hm-invoice-no').val(),
      items: JSON.stringify(state.items)
    }, function(resp){
      if (resp.success) {
        alert('فاکتور ذخیره شد');
        location.reload();
      } else {
        alert(resp.data.message || 'Error');
      }
    });
  });
});
