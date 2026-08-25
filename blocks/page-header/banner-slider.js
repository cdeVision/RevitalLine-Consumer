// Page Header Banner Slideshow — iframe-safe (WP 7+)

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

  function initializeBannerSlick() {
    $('.page-header-block .banner_slideshow').not('.slick-initialized').each(function () {
      var $slideshow = $(this);
      if (!$slideshow.children().length) {
        return;
      }
      if (typeof $slideshow.slick !== 'function') {
        return;
      }
      $slideshow.slick({
        useTransform: true,
        autoplay: true,
        pauseOnHover: true,
        autoplaySpeed: 4000,
        arrows: viewportWidth() > 1360,
        dots: false,
        infinite: true,
        speed: 800,
        cssEase: 'ease-out',
        fade: true
      });
    });

    $('.page-header-block .header-slideshow .header-banner-text').addClass('show');
  }

  function runInit() {
    initializeBannerSlick();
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
    $('.page-header-block .banner_slideshow.slick-initialized').each(function () {
      $(this).slick('slickSetOption', 'arrows', wide, true);
    });
  });
})(jQuery);
