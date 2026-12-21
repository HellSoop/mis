const byId = id => document.getElementById(id);
const dialog = document.querySelector('dialog');
const content = byId('body');
const type = byId('type');
const booking = byId('booking');

// TODO: заменить локальное состояние макета запросами к серверу.
let visit = null;
let unread = demo.messages.length;

byId('avatar').textContent = demo.firstName[0] + demo.lastName[0];
byId('name').textContent = demo.firstName + ' ' + demo.lastName[0] + '.';
byId('greeting').textContent = 'Здравствуйте, ' + demo.firstName + '!';
byId('total').textContent = demo.donations;
byId('helped').textContent = demo.recipients ?? 'Нет данных';
byId('progress').textContent = demo.credited + ' из ' + demo.goal + ' донаций';
const percent = Math.round(demo.credited / demo.goal * 100) + '%';
byId('percent').textContent = percent;
byId('percent').style.setProperty('--value', percent);
byId('tip').textContent = demo.tip;
for (const name of demo.types) type.add(new Option(name, name));

function renderVisit() {
  byId('count').textContent = unread || '';
  byId('status').textContent = visit || 'Вы уже можете записаться на следующую донацию.';
  booking.textContent = visit ? 'Отменить запись' : 'Записаться';
  if (!visit) booking.insertAdjacentHTML('beforeend', '<svg><use href="#arrow"/></svg>');
}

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
  guide() {
    openPanel('Памятка донора', [demo.tip, 'В пункте сдачи обратитесь в регистратуру и заполните анкету донора. Затем вас направят на обследование.']);
  },
  notifications() {
    openPanel('Уведомления', demo.messages, unread ? 'Отметить все прочитанными' : '', () => {
      unread = 0;
      renderVisit();
      dialog.close();
    });
  }
};

for (const button of document.querySelectorAll('[data-panel]')) {
  button.onclick = panels[button.dataset.panel];
}
byId('close').onclick = () => dialog.close();

function updateVisit(next) {
  demo.messages.unshift(next ? 'Вы записаны. ' + next : 'Запись отменена. ' + visit);
  visit = next;
  unread++;
  renderVisit();
  dialog.close();
}

booking.onclick = () => {
  if (visit) {
    openPanel('Отменить запись?', [visit], 'Отменить запись', () => updateVisit(null));
    return;
  }
  openPanel('Запись на донацию', [type.value + ' · ' + demo.center, 'Выберите время визита']);
  const form = document.createElement('form');
  for (const slot of demo.slots) {
    const button = document.createElement('button');
    button.type = 'button';
    button.textContent = slot;
    button.onclick = () => updateVisit([type.value, slot, demo.center].join(' · '));
    form.append(button);
  }
  content.append(form);
};
renderVisit();
