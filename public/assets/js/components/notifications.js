// TODO: заменить локальное состояние макета данными текущего аккаунта.
function readDemoList(key) {
  return JSON.parse(localStorage.getItem(`demo.${document.body.dataset.donor}.` + key) || '[]');
}

function inboxMessages() {
  return [...readDemoList('visitMessages'), ...(demo.messages ?? [])];
}

function updateBell() {
  const read = new Set(readDemoList('readMessages'));
  const count = inboxMessages().filter(([id]) => !read.has(id)).length;
  byId('count').textContent = count || '';
  document.querySelector('.bell').setAttribute('aria-label', 'Уведомления. Непрочитанных: ' + count);
}

function addVisitMessage(kind, title, visit) {
  if (localStorage.getItem(`demo.${document.body.dataset.donor}.` + kind) === 'false') return;
  const messages = readDemoList('visitMessages');
  const date = new Date().toLocaleDateString('ru', {day:'numeric', month:'long'});
  messages.unshift([crypto.randomUUID(), date, title, visit, title + '. ' + visit + '.']);
  localStorage.setItem(`demo.${document.body.dataset.donor}.visitMessages`, JSON.stringify(messages));
  updateBell();
}

updateBell();
window.addEventListener('pageshow', updateBell);
window.addEventListener('storage', updateBell);
