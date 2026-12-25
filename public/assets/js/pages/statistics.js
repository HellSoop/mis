function createCalendar(history) {
  const timeline = byId('timeline');
  const track = byId('track');
  const preview = byId('preview');
  const earlier = byId('earlier');
  const later = byId('later');
  const dateFormat = new Intl.DateTimeFormat('ru', { day: 'numeric', month: 'long', year: 'numeric' });
  const monthFormat = new Intl.DateTimeFormat('ru', { month: 'short' });
  const donations = history.map(item => ({ ...item, day: new Date(item.date + 'T12:00:00') }))
    .sort((a, b) => a.day - b.day);
  const monthIndex = date => date.getFullYear() * 12 + date.getMonth();
  const last = donations.at(-1).day;
  const end = monthIndex(last) + (last.getDate() > 18 ? 1 : 0);
  const start = Math.min(monthIndex(donations[0].day) - 1, end - 11);
  const months = end - start + 1;
  const monthDate = index => new Date(Math.floor(index / 12), index % 12, 1);
  const monthName = date => monthFormat.format(date).replace('.', '');
  let monthWidth;
  let visibleMonths;
  let activeMark;

  for (let index = start; index <= end; index++) {
    const label = document.createElement('span');
    label.className = 'month';
    label.textContent = monthName(monthDate(index));
    track.append(label);
  }

  function hidePreview() {
    preview.hidden = true;
    activeMark = null;
  }

  function showPreview(mark, description) {
    activeMark = mark;
    preview.textContent = description;
    preview.hidden = false;
    const rect = mark.getBoundingClientRect();
    const left = rect.left + (rect.width - preview.offsetWidth) / 2;
    const rightLimit = document.documentElement.clientWidth - preview.offsetWidth - 10;
    preview.style.left = Math.max(10, Math.min(left, rightLimit)) + 'px';
    preview.style.top = Math.max(6, rect.top - preview.offsetHeight - 6) + 'px';
  }

  for (const donation of donations) {
    const date = donation.day;
    const days = new Date(date.getFullYear(), date.getMonth() + 1, 0).getDate();
    const position = monthIndex(date) - start + (date.getDate() - 0.5) / days;
    const label = dateFormat.format(date);
    const volume = value => Number(value).toLocaleString('ru') + ' мл';
    const summary = donation.type + (donation.volume ? ' · ' + volume(donation.volume) : '');
    const mark = document.createElement('button');
    mark.className = 'donation-mark';
    mark.style.left = position / months * 100 + '%';
    mark.setAttribute('aria-label', label + ', ' + summary);
    mark.setAttribute('aria-haspopup', 'dialog');
    const show = () => showPreview(mark, label + '\n' + summary);
    mark.addEventListener('mouseenter', show);
    mark.addEventListener('mouseleave', hidePreview);
    mark.addEventListener('focus', show);
    mark.addEventListener('blur', hidePreview);
    mark.addEventListener('click', () => {
      hidePreview();
      const details = [summary];
      for (const part of donation.components) {
        if (part.name === donation.type && !part.units) continue;
        const units = part.units ? ' · Доз — ' + part.units : '';
        details.push(part.name + ' · ' + volume(part.volume) + units);
      }
      details.push(donation.center + ', ' + donation.address);
      if (donation.unpaid != null) {
        details.push(donation.unpaid ? 'Безвозмездная донация' : 'Платная донация');
      }
      if (donation.recipients != null) details.push('Реципиентов — ' + donation.recipients);
      openPanel(label, details);
    });
    track.append(mark);
  }

  let firstVisible;
  let lastVisible;

  function updateRange() {
    const offset = Math.round(timeline.scrollLeft / monthWidth);
    const first = start + offset;
    const final = first + visibleMonths - 1;
    if (firstVisible !== first || lastVisible !== final) {
      firstVisible = first;
      lastVisible = final;
      const caption = date => monthName(date) + ' ' + date.getFullYear();
      byId('range').textContent = caption(monthDate(first)) + ' — ' + caption(monthDate(final));
      const counts = new Map();
      for (const donation of donations) {
        const month = monthIndex(donation.day);
        if (month >= first && month <= final) {
          counts.set(donation.type, (counts.get(donation.type) || 0) + 1);
        }
      }
      const list = byId('period-types');
      list.replaceChildren();
      for (const [type, count] of counts) {
        const item = document.createElement('li');
        item.textContent = type + ' · ' + count;
        list.append(item);
      }
      if (!counts.size) list.textContent = 'За этот период донаций нет';
    }
    earlier.disabled = timeline.scrollLeft <= 1;
    later.disabled = timeline.scrollLeft + timeline.clientWidth >= timeline.scrollWidth - 1;
    if (activeMark) {
      const rect = activeMark.getBoundingClientRect();
      const bounds = timeline.getBoundingClientRect();
      if (rect.right < bounds.left || rect.left > bounds.right) hidePreview();
      else showPreview(activeMark, preview.textContent);
    }
  }

  function resize() {
    const right = monthWidth ? Math.round(timeline.scrollLeft / monthWidth) + visibleMonths : months;
    visibleMonths = Math.min(12, Math.max(4, Math.floor(timeline.clientWidth / 64)));
    monthWidth = timeline.clientWidth / visibleMonths;
    track.style.width = months * monthWidth + 'px';
    timeline.scrollLeft = (right - visibleMonths) * monthWidth;
    updateRange();
  }

  function move(direction) {
    timeline.scrollBy({
      left: direction * (visibleMonths - 1) * monthWidth,
      behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth'
    });
  }

  earlier.onclick = () => move(-1);
  later.onclick = () => move(1);
  timeline.closest('.calendar').addEventListener('wheel', event => {
    const { deltaMode, deltaX, deltaY } = event;
    if (event.ctrlKey || event.shiftKey || Math.abs(deltaX) >= Math.abs(deltaY)) return;

    const max = timeline.scrollWidth - timeline.clientWidth;
    const atEdge = deltaY < 0 ? timeline.scrollLeft <= 0 : timeline.scrollLeft >= max - 1;
    if (max <= 0 || atEdge) return;

    const unit = deltaMode === WheelEvent.DOM_DELTA_PAGE ? timeline.clientWidth : 16;
    const distance = deltaMode === WheelEvent.DOM_DELTA_PIXEL ? deltaY : deltaY * unit;
    event.preventDefault();
    timeline.scrollBy({ left: distance, behavior: 'instant' });
  }, { passive: false });
  timeline.addEventListener('scroll', updateRange);
  window.addEventListener('scroll', hidePreview, { passive: true });
  document.addEventListener('keydown', event => {
    if (event.key === 'Escape') hidePreview();
  });
  resize();
  new ResizeObserver(resize).observe(timeline);
}

if (demo.history.length) createCalendar(demo.history);
