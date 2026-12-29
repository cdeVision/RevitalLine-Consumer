// Parts Order — quantity steppers, live order box, in-cart labels and larger-image pop-up

(function ($) {
  'use strict';

  function getQty($input) {
    var max = parseInt($input.attr('max'), 10) || 999;
    return Math.min(Math.max(parseInt($input.val(), 10) || 0, 0), max);
  }

  function updateOrder($form) {
    var money = new Intl.NumberFormat('en-US', { style: 'currency', currency: $form.data('currency') || 'USD' });
    var $lines = $form.find('.order-box__lines').empty();
    var totalCents = 0;

    $form.find('.part-row').each(function () {
      var $row = $(this);
      var qty = getQty($row.find('input'));
      $row.toggleClass('selected', qty > 0);
      if (!qty) return;

      // Work in cents so sums stay exact
      var cents = Math.round(parseFloat($row.data('price')) * 100) * qty;
      totalCents += cents;
      $('<li>')
        .append($('<span>').text(qty + ' × ' + $row.attr('data-name')))
        .append($('<span>').addClass('amount').text(money.format(cents / 100)))
        .appendTo($lines);
    });

    $form.find('.order-box__total .amount').text(money.format(totalCents / 100));
    $form.find('.order-box__empty').toggle(!totalCents);
    $form.find('.order-box__button').prop('disabled', !totalCents);
  }

  // Show what is already in the cart: a note above the table and a label on each part
  function updateInCart() {
    $('.parts-order').each(function () {
      var $block = $(this);
      var parts = $block.find('.parts-order__cart-data').data('parts') || {};
      var total = 0;

      $block.find('.part-row').each(function () {
        var qty = parseInt(parts[$(this).data('id')], 10) || 0;
        total += qty;
        $(this).find('.part__in-cart').text(qty ? qty + ' in cart' : '').prop('hidden', !qty);
      });

      $block.find('.parts-order__in-cart-count')
        .text('You have ' + total + (total === 1 ? ' part' : ' parts') + ' from this page in your cart.');
      $block.find('.parts-order__in-cart').prop('hidden', !total);
    });
  }
  // WooCommerce refreshes the cart data on cached pages and after the Back button
  $(document.body).on('wc_fragments_loaded wc_fragments_refreshed', updateInCart);

  $(document).on('click', '.parts-order .qty-stepper__btn', function () {
    var $input = $(this).siblings('input');
    $input.val(getQty($input) + parseInt($(this).data('step'), 10));
    $input.val(getQty($input)).trigger('change');
  });

  $(document).on('input change', '.parts-order .qty-stepper input', function (e) {
    var $input = $(this);
    if (e.type === 'change') $input.val(getQty($input));
    updateOrder($input.closest('form'));
  });

  // Select the 0 so typing replaces it
  $(document).on('focus', '.parts-order .qty-stepper input', function () {
    this.select();
  });

  // Larger image only
  $(document).on('click', '.parts-order__zoom, .parts-order__zoom-image', function (e) {
    var dialog = $(this).closest('.parts-order').find('dialog')[0];
    if (!dialog || !dialog.showModal) return; // link opens the image instead
    e.preventDefault();
    var name = $(this).closest('.part-row').attr('data-name');
    $(dialog).find('h2').text(name);
    $(dialog).find('img').attr({ src: this.href, alt: name });
    dialog.showModal();
  });

  $(document).on('click', '.parts-order__dialog', function (e) {
    if (e.target === this || $(e.target).closest('.parts-order__dialog-close').length) this.close();
  });

  // pageshow also covers quantities restored by the browser's Back button
  $(window).on('pageshow', function () {
    $('.parts-order__form').each(function () {
      updateOrder($(this));
    });
  });
  $(function () {
    updateInCart();
    $('.parts-order__form').each(function () {
      updateOrder($(this));
    });
  });
})(jQuery);
