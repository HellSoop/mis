const type = byId('type');
const booking = byId('booking');
const visitDialog = byId('visit-dialog');
const form = byId('visit-form');
const visitType = byId('visit-type');
const center = byId('visit-center');
const submitVisit = byId('submit-visit');
const feedback = byId('visit-status');
const plasmaWarning = byId('visit-plasma-warning');
const dayLabel = new Intl.DateTimeFormat('ru', {day:'numeric', month:'short', weekday:'short'});
const liters = new Intl.NumberFormat('ru', {maximumFractionDigits: 5});
const milliliters = new Intl.NumberFormat('ru', {maximumFractionDigits: 2});
const visit = demo.visit;
let slots = [];
let request = 0;
let saving = false;

function guideItem(id) {
  const article = demo.guide.articles[id];
  const item = document.createElement('div');
  const title = document.createElement('b');
  const body = document.createElement('p');
  title.textContent = article.title;
  body.textContent = article.body;
  item.append(title, body);
  return item;
}

const visitMode = byId('visit-adaptive');
const morePreparation = byId('more-preparation');
function showPreparation() {
  const collection = demo.guide.visits[visitType.value];
  const ids = collection[visitMode.checked ? 'adaptive' : 'full'];
  byId('visit-preparation-tip').replaceChildren(...ids.slice(0, 1).map(guideItem));
  morePreparation.hidden = ids.length < 2;
  morePreparation.querySelector('div').replaceChildren(...ids.slice(1).map(guideItem));
  visitMode.defaultChecked = visitMode.checked;
}
bindGuideMode(visitMode, byId('visit-guide-status'), showPreparation);

function renderVisit() {
  const restriction = type.value ? demo.restrictions[type.value] : 'Выберите вид донации, чтобы узнать срок следующей сдачи.';
  const status = visit?.label || restriction || 'Вы уже можете записаться на следующую донацию.';
  byId('status').textContent = [demo.deferral, status].filter(Boolean).join(' ');
  booking.disabled = !visit && !!restriction;
  booking.textContent = visit ? 'Отменить запись' : 'Записаться';
  if (!visit) booking.insertAdjacentHTML('beforeend', '<svg><use href="#arrow"/></svg>');
}

function refreshHome(deadline) {
  const delay = deadline - Date.now();
  if (delay > 0) {
    setTimeout(refreshHome, Math.min(delay + 500, 2147483647), deadline);
  } else if (visitDialog.open) {
    visitDialog.addEventListener('close', () => location.reload(), {once: true});
  } else {
    location.reload();
  }
}

function saveVisit(path, fields) {
  return postForm('/appointments' + path, new URLSearchParams({csrf: document.body.dataset.csrf, ...fields}));
}

let planned = type.value;
type.onchange = async () => {
  type.disabled = booking.disabled = true;
  try {
    if (await saveVisit('/plan', {type: type.value})) {
      planned = type.value;
      byId('tip').replaceChildren(...demo.guide.tips[planned].map(guideItem));
      updateBell();
    }
  } catch (error) {
    type.value = planned;
    openPanel('Не удалось изменить вид донации', [error.message]);
  } finally {
    type.disabled = false;
    renderVisit();
  }
};

function renderOptions(container, name, options) {
  container.replaceChildren();
  for (const [value, text] of options) {
    const label = document.createElement('label');
    const radio = document.createElement('input');
    radio.type = 'radio';
    radio.name = name;
    radio.value = value;
    const caption = document.createElement('span');
    caption.textContent = text;
    label.append(radio, caption);
    container.append(label);
  }
}

function showPlasmaWarning(day = '') {
  const warning = demo.plasmaWarnings[visitType.value];
  const visible = Boolean(warning && (!day || day.startsWith(warning.year + '-')));
  plasmaWarning.hidden = !visible;
  plasmaWarning.textContent = visible
    ? `По данным кабинета, в этом году учтено ${liters.format(warning.donatedMl / 1000)} л плазмы. До расчётного лимита осталось ${milliliters.format(warning.remainingMl)} мл, меньше ${milliliters.format(warning.referenceMl)} мл. Уточните допустимый объём в пункте сдачи.`
    : '';
}

async function updateDays(message = '') {
  const version = ++request;
  slots = [];
  byId('days').replaceChildren();
  byId('times').replaceChildren();
  showPlasmaWarning();
  byId('day-group').hidden = byId('time-group').hidden = submitVisit.disabled = true;
  feedback.textContent = demo.restrictions[visitType.value] || (!demo.centers.length ? 'Нет доступных пунктов сдачи.' : '');
  if (feedback.textContent || !center.value) return;

  feedback.textContent = 'Загружаем расписание…';
  const params = new URLSearchParams({type: visitType.value, center: center.value});
  try {
    const response = await fetch('/appointments/slots?' + params);
    if (response.status === 401) return location.replace('/login?expired=1');
    const result = await response.json();
    if (version !== request) return;
    if (!response.ok) {
      feedback.textContent = result.errors.join(' ');
      return;
    }
    slots = result;
    const days = [...new Set(slots.map(slot => slot.day))];
    renderOptions(byId('days'), 'day', days.map(day => [day, dayLabel.format(new Date(day + 'T12:00:00'))]));
    byId('day-group').hidden = !days.length;
    feedback.textContent = message || (days.length ? '' : 'Свободного времени нет. Выберите другой пункт или вид донации.');
  } catch {
    if (version === request) feedback.textContent = 'Не удалось загрузить расписание. Повторите выбор пункта.';
  }
}

center.onchange = () => updateDays();
visitType.onchange = () => {
  showPreparation();
  updateDays();
};
byId('days').onchange = event => {
  showPlasmaWarning(event.target.value);
  const times = slots.filter(slot => slot.day === event.target.value);
  renderOptions(byId('times'), 'slot', times.map(slot => [slot.id, slot.time]));
  byId('time-group').hidden = false;
  feedback.textContent = '';
  submitVisit.disabled = true;
};
byId('times').onchange = () => { submitVisit.disabled = saving; };
byId('cancel-visit-form').onclick = () => visitDialog.close();
visitDialog.oncancel = event => { if (saving) event.preventDefault(); };
form.onsubmit = async event => {
  event.preventDefault();
  const slot = new FormData(form).get('slot');
  if (saving || !slot) return;
  saving = true;
  for (const control of form.elements) control.disabled = true;
  try {
    if (await saveVisit('', {type: visitType.value, center: center.value, slot})) location.reload();
  } catch (error) {
    await updateDays(error.message);
  } finally {
    saving = false;
    for (const control of form.elements) control.disabled = false;
    submitVisit.disabled = true;
  }
};

booking.onclick = () => {
  if (visit) {
    openPanel('Отменить запись?', [visit.label], 'Отменить запись', async event => {
      event.target.disabled = true;
      try {
        if (await saveVisit('/cancel', {appointment: visit.id})) location.reload();
      } catch (error) {
        content.querySelector('p').textContent = error.message;
        event.target.disabled = false;
      }
    });
    return;
  }
  form.reset();
  visitType.value = type.value;
  morePreparation.open = false;
  showPreparation();
  updateDays();
  visitDialog.showModal();
};
renderVisit();
refreshHome(Date.now() + Math.min(demo.secondsToMidnight, visit?.remaining ?? Infinity) * 1000);
