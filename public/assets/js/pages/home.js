const type = byId('type');
const booking = byId('booking');
const visitDialog = byId('visit-dialog');
const form = byId('visit-form');
const visitType = byId('visit-type');
const preparationTip = byId('visit-preparation-tip');
const center = byId('visit-center');
const submitVisit = byId('submit-visit');
const dayLabel = new Intl.DateTimeFormat('ru', {day:'numeric', month:'short', weekday:'short'});
const fullDate = new Intl.DateTimeFormat('ru', {day:'numeric', month:'long', year:'numeric'});

const visitKey = `demo.${document.body.dataset.donor}.visit`;
let visitTimer;

function slotStart(day, time) {
  return Date.parse(day + 'T' + time + ':00+03:00');
}

function slotEnd(day, time) {
  return slotStart(day, time) + demo.slotMinutes * 60000;
}

function readLegacyVisit(label) {
  // Ранее в браузере сохранялась только подпись с датой вида «12 мая 2026 г.».
  const [, , date, time] = label.split(' · ');
  const match = date?.match(/^(\d{1,2})\s+(\S+)\s+(\d{4})/);
  if (!match) return null;
  const months = ['января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
    'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря'];
  const month = String(months.indexOf(match[2]) + 1).padStart(2, '0');
  const day = [match[3], month, match[1].padStart(2, '0')].join('-');
  return {label, endsAt: slotEnd(day, time)};
}

function currentVisit() {
  const stored = localStorage.getItem(visitKey);
  if (!stored) return null;
  let visit;
  try {
    visit = JSON.parse(stored);
  } catch {
    visit = readLegacyVisit(stored);
  }
  if (visit?.label && Number.isFinite(visit.endsAt) && visit.endsAt > Date.now()) return visit;
  if (localStorage.getItem(visitKey) === stored) localStorage.removeItem(visitKey);
  return null;
}

function renderVisit() {
  clearTimeout(visitTimer);
  const visit = currentVisit();
  if (visit) visitTimer = setTimeout(renderVisit, Math.min(visit.endsAt - Date.now(), 2147483647));
  byId('status').textContent = visit?.label || 'Вы уже можете записаться на следующую донацию.';
  booking.textContent = visit ? 'Отменить запись' : 'Записаться';
  if (!visit) booking.insertAdjacentHTML('beforeend', '<svg><use href="#arrow"/></svg>');
}

function availableDays() {
  const schedule = demo.schedule[center.value]?.[visitType.value] || {};
  const days = {};
  for (const [day, times] of Object.entries(schedule)) {
    const future = times.filter(time => slotStart(day, time) > Date.now());
    if (future.length) days[day] = future;
  }
  return days;
}

function renderOptions(container, name, values, format) {
  container.replaceChildren();
  for (const value of values) {
    const label = document.createElement('label');
    const radio = document.createElement('input');
    radio.type = 'radio';
    radio.name = name;
    radio.value = value;
    const caption = document.createElement('span');
    caption.textContent = format(value);
    label.append(radio, caption);
    container.append(label);
  }
}

function updateDays() {
  const days = Object.keys(availableDays());
  renderOptions(byId('days'), 'day', days, day => dayLabel.format(new Date(day + 'T12:00:00')));
  byId('day-group').hidden = !days.length;
  byId('times').replaceChildren();
  byId('time-group').hidden = true;
  submitVisit.disabled = true;
}

function updateVisitType() {
  preparationTip.textContent = demo.visitPreparation.byType[visitType.value] ?? '';
  updateDays();
}

center.onchange = updateDays;
visitType.onchange = updateVisitType;
byId('days').onchange = event => {
  const times = availableDays()[event.target.value];
  if (!times) {
    updateDays();
    return;
  }
  renderOptions(byId('times'), 'time', times, time => time);
  byId('time-group').hidden = false;
  submitVisit.disabled = true;
};
byId('times').onchange = () => { submitVisit.disabled = false; };
byId('cancel-visit-form').onclick = () => visitDialog.close();
form.onsubmit = event => {
  event.preventDefault();
  const values = new FormData(form);
  const day = values.get('day');
  const time = values.get('time');
  if (!availableDays()[day]?.includes(time)) {
    updateDays();
    return;
  }
  if (!currentVisit()) {
    const visit = [visitType.value, center.value, fullDate.format(new Date(day + 'T12:00:00')), time].join(' · ');
    localStorage.setItem(visitKey, JSON.stringify({label: visit, endsAt: slotEnd(day, time)}));
    type.value = visitType.value;
    addVisitMessage('appointment', 'Вы записаны на донацию', visit);
  }
  visitDialog.close();
  renderVisit();
};
booking.onclick = () => {
  const visit = currentVisit();
  if (visit) {
    openPanel('Отменить запись?', [visit.label], 'Отменить запись', () => {
      if (currentVisit()?.label === visit.label) {
        localStorage.removeItem(visitKey);
        addVisitMessage('cancellation', 'Заявка отменена', visit.label);
      }
      dialog.close();
      renderVisit();
    });
    return;
  }
  form.reset();
  visitType.value = type.value;
  updateVisitType();
  visitDialog.showModal();
};
renderVisit();
document.addEventListener('visibilitychange', renderVisit);
window.addEventListener('pageshow', renderVisit);
window.addEventListener('storage', renderVisit);
