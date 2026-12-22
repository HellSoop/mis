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

function renderVisit() {
  const visit = localStorage.getItem(`demo.${document.body.dataset.donor}.visit`);
  byId('status').textContent = visit || 'Вы уже можете записаться на следующую донацию.';
  booking.textContent = visit ? 'Отменить запись' : 'Записаться';
  if (!visit) booking.insertAdjacentHTML('beforeend', '<svg><use href="#arrow"/></svg>');
}

function availableDays() {
  return demo.schedule[center.value]?.[visitType.value] || {};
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
  renderOptions(byId('times'), 'time', availableDays()[event.target.value], time => time);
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
  if (!availableDays()[day]?.includes(time)) return;
  if (!localStorage.getItem(`demo.${document.body.dataset.donor}.visit`)) {
    const visit = [visitType.value, center.value, fullDate.format(new Date(day + 'T12:00:00')), time].join(' · ');
    localStorage.setItem(`demo.${document.body.dataset.donor}.visit`, visit);
    type.value = visitType.value;
    addVisitMessage('appointment', 'Вы записаны на донацию', visit);
  }
  visitDialog.close();
  renderVisit();
};
booking.onclick = () => {
  const visit = localStorage.getItem(`demo.${document.body.dataset.donor}.visit`);
  if (visit) {
    openPanel('Отменить запись?', [visit], 'Отменить запись', () => {
      if (localStorage.getItem(`demo.${document.body.dataset.donor}.visit`) === visit) {
        localStorage.removeItem(`demo.${document.body.dataset.donor}.visit`);
        addVisitMessage('cancellation', 'Заявка отменена', visit);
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
window.addEventListener('pageshow', renderVisit);
window.addEventListener('storage', renderVisit);
