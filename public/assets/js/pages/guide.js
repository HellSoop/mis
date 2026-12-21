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

bindDemoPreference(mode, 'guideAdaptive', showGuide);

bindBackToTop(mode, mode);
