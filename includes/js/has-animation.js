// Has Animation — iframe-safe (WP 7+ block canvas)

function isEditorCanvas() {
  try {
    return !!(window.frameElement && window.frameElement.getAttribute("name") === "editor-canvas");
  } catch (e) {
    return document.documentElement.classList.contains("block-editor-iframe__html");
  }
}

function getViewportHeight() {
  return window.innerHeight || document.documentElement.clientHeight || 0;
}

function initAnimations() {
  const elements = document.querySelectorAll(".has-animation:not(.visible)");

  if (!elements.length) {
    return;
  }

  const inEditor = isEditorCanvas();
  const vh = getViewportHeight();

  // Iframe not laid out yet — don't leave blocks stuck at opacity: 0
  if (inEditor && !vh) {
    elements.forEach((el) => {
      el.classList.add("visible");
    });
    return;
  }

  const pending = [];

  elements.forEach((el) => {
    if (inEditor && el.getBoundingClientRect().top < vh) {
      el.classList.add("visible");
      return;
    }
    pending.push(el);
  });

  if (!pending.length) {
    return;
  }

  const isMobile = window.matchMedia("(max-width: 768px)").matches;
  const thresholdValue = isMobile ? 0.1 : 0.3;

  const observer = new IntersectionObserver((entries) => {
    entries.forEach((entry) => {
      if (entry.isIntersecting) {
        entry.target.classList.add("visible");
        observer.unobserve(entry.target);
      }
    });
  }, { threshold: thresholdValue });

  pending.forEach((el) => observer.observe(el));
}

function runInitAnimations() {
  initAnimations();
}

if (document.readyState === "loading") {
  document.addEventListener("DOMContentLoaded", runInitAnimations);
} else {
  runInitAnimations();
}

if (window.wp && wp.domReady) {
  wp.domReady(runInitAnimations);
}

let initTimeout;
const domObserver = new MutationObserver(() => {
  clearTimeout(initTimeout);
  initTimeout = setTimeout(runInitAnimations, 100);
});

if (document.documentElement) {
  domObserver.observe(document.documentElement, { childList: true, subtree: true });
}
