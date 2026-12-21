const byId = id => document.getElementById(id);
const demo = JSON.parse(byId('demo').textContent);
const dialog = document.querySelector('dialog');
const content = byId('body');
let unread = demo.messages.length;

function openPanel(title, lines, action, callback) {
  byId('title').textContent = title;
  content.replaceChildren();
  for (const line of lines) {
    const row = document.createElement('p');
    row.textContent = line;
    content.append(row);
  }
  if (action) {
    const button = document.createElement('button');
    button.className = 'primary';
    button.textContent = action;
    button.onclick = callback;
    content.append(button);
  }
  dialog.showModal();
}

const panels = {
  profile() {
    openPanel('Профиль', [demo.firstName + ' ' + demo.lastName, demo.email,
      'Дата рождения · ' + demo.birthDate, 'Пол · ' + demo.sex]);
  },
  stats() {
    openPanel('Последние донации', demo.history.map(date => date + ' · Цельная кровь · ' + demo.center));
  },
  notifications() {
    openPanel('Уведомления', demo.messages, unread ? 'Отметить все прочитанными' : '', () => {
      unread = 0;
      byId('count').textContent = '';
      dialog.close();
    });
  }
};

for (const button of document.querySelectorAll('[data-panel]')) {
  button.onclick = panels[button.dataset.panel];
}
byId('close').onclick = () => dialog.close();
