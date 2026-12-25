function bindBackToTop(anchor, focusTarget) {
  const backTop = document.getElementById('back-top');
  function updateBackButton() {
    backTop.inert = anchor.getBoundingClientRect().bottom > 0;
  }

  window.addEventListener('scroll', updateBackButton, { passive: true });
  window.addEventListener('resize', updateBackButton);
  updateBackButton();

  backTop.addEventListener('click', () => {
    focusTarget.focus({ preventScroll: true });
    window.scrollTo(0, 0);
    updateBackButton();
  });
}
