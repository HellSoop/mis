const mode = document.getElementById('adaptive');
if (mode) {
  bindGuideMode(mode, byId('guide-mode-status'), () => {
    byId('guide-full').hidden = mode.checked;
    byId('guide-adaptive').hidden = !mode.checked;
  });
  bindBackToTop(mode, mode);
  window.addEventListener('pageshow', event => { if (event.persisted) location.reload(); });
} else {
  bindBackToTop(document.getElementById('guide-links'), document.getElementById('guide-title'));
}
