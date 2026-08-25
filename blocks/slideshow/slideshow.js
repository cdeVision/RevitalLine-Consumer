// Slideshow — iframe-safe (WP 7+; loads via block.json inside canvas)

(function ($) {
  'use strict';

  function isEditorCanvas() {
    try {
      return !!(window.frameElement && window.frameElement.getAttribute('name') === 'editor-canvas');
    } catch (e) {
      return document.documentElement.classList.contains('block-editor-iframe__html');
    }
  }

  function viewportWidth() {
    var width = $(window).width();
    if (isEditorCanvas()) {
      try {
        width = Math.max(width, window.parent.innerWidth || 0);
      } catch (e) {}
    }
    return width;
  }

  function initializeSlick() {
    var wide = viewportWidth() > 1360;
    var slickSettings = {
      useTransform: true,
      autoplay: false,
      pauseOnHover: true,
      autoplaySpeed: 4000,
      arrows: wide,
      dots: !wide,
      infinite: true,
      speed: 800,
      cssEase: 'ease-out',
      fade: true
    };

    $('.slideshow').not('.slick-initialized').each(function () {
      var $slideshow = $(this);
      if (!$slideshow.children().length) {
        return;
      }
      if (typeof $slideshow.slick !== 'function') {
        return;
      }
      $slideshow.slick(slickSettings);
    });
  }

  function runInit() {
    initializeSlick();
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', runInit);
  } else {
    runInit();
  }

  if (typeof window.wp !== 'undefined' && window.wp.domReady) {
    window.wp.domReady(runInit);
  }

  var debounceTimer;
  var domObserver = new MutationObserver(function () {
    clearTimeout(debounceTimer);
    debounceTimer = window.setTimeout(runInit, 100);
  });

  if (document.documentElement) {
    domObserver.observe(document.documentElement, { childList: true, subtree: true });
  }

  $(window).on('resize', function () {
    var wide = viewportWidth() > 1360;
    $('.slideshow.slick-initialized').each(function () {
      var $s = $(this);
      $s.slick('slickSetOption', 'arrows', wide, false);
      $s.slick('slickSetOption', 'dots', !wide, true);
    });
  });
})(jQuery);
