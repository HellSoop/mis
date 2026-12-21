const mode = document.querySelector('#adaptive');
const sections = document.querySelector('#sections');
const fullOrder = [...sections.children];
const backTop = document.querySelector('#back-top');

// TODO: привязать режим к настройке аккаунта при подключении базы.
function showGuide() {
  const preferred = demo.donations ? 'next' : 'first';
  sections.replaceChildren(...fullOrder);
  if (mode.checked) {
    sections.prepend(sections.querySelector('[data-topic="' + preferred + '"]'));
  }
}

mode.checked = localStorage.getItem('demo.guideAdaptive') !== 'false';
showGuide();
mode.addEventListener('change', () => {
  showGuide();
  localStorage.setItem('demo.guideAdaptive', String(mode.checked));
});

function updateBackButton() {
  backTop.inert = mode.getBoundingClientRect().bottom > 0;
}

window.addEventListener('scroll', updateBackButton, { passive: true });
window.addEventListener('resize', updateBackButton);
updateBackButton();

backTop.addEventListener('click', () => {
  mode.focus({ preventScroll: true });
  window.scrollTo(0, 0);
  updateBackButton();
});
