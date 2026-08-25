// Gallery "View More" — iframe-safe (WP 7+; loads via block.json)

(function ($) {
  'use strict';

  function isEditorCanvas() {
    try {
      return !!(window.frameElement && window.frameElement.getAttribute('name') === 'editor-canvas');
    } catch (e) {
      return document.documentElement.classList.contains('block-editor-iframe__html');
    }
  }

  $(document).on('click', '.gallery_view_more a.box', function (e) {
    e.preventDefault();
    var $viewMore = $(this).closest('.gallery_view_more');
    $viewMore.hide();
    $viewMore.prev('div').find('a').fadeIn(400);
  });

  // Fancybox lightbox isn't initialized inside the editor iframe — clicking a
  // gallery image would navigate the canvas away. Front end is unaffected.
  $(document).on('click', '.gallery-item a', function (e) {
    if (isEditorCanvas()) {
      e.preventDefault();
    }
  });
})(jQuery);
