const mode = document.querySelector('#adaptive');
const sections = document.querySelector('#sections');
const fullOrder = [...sections.children];

function showGuide() {
  const preferred = demo.donations ? 'next' : 'first';
  sections.replaceChildren(...fullOrder);
  if (mode.checked) {
    sections.prepend(sections.querySelector('[data-topic="' + preferred + '"]'));
  }
}

bindGuideMode(mode, byId('guide-mode-status'), showGuide);

bindBackToTop(mode, mode);
