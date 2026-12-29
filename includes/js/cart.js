// Cart page — quantity steppers. The cart form is replaced after every update, so events are delegated.

(function ($) {
  'use strict';

  $(document).on('click', '.woocommerce-cart-form .qty-step', function () {
    var $input = $(this).siblings('input.qty');
    var max = parseInt($input.attr('max'), 10) || 999;
    var qty = (parseInt($input.val(), 10) || 0) + parseInt($(this).data('step'), 10);
    $input.val(Math.min(Math.max(qty, 0), max)).trigger('change'); // enables "Update cart"
  });
})(jQuery);
