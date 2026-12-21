const type = byId('type');
const booking = byId('booking');

// TODO: заменить локальное состояние макета запросами к серверу.
let visit = null;

function renderVisit() {
  byId('count').textContent = unread || '';
  byId('status').textContent = visit || 'Вы уже можете записаться на следующую донацию.';
  booking.textContent = visit ? 'Отменить запись' : 'Записаться';
  if (!visit) booking.insertAdjacentHTML('beforeend', '<svg><use href="#arrow"/></svg>');
}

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
