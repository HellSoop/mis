<dialog id="visit-dialog" aria-labelledby="visit-title">
  <h2 id="visit-title">Запись на донацию</h2>
  <form id="visit-form">
    <div class="visit-fields">
      <label>Вид донации<select class="themed-select" id="visit-type" required>
        <?php foreach ($data['types'] as $name): ?><option><?= $escape($name) ?></option><?php endforeach; ?>
      </select></label>
      <label>Пункт сдачи<select class="themed-select" id="visit-center" required>
        <option value="">Выберите пункт сдачи</option>
        <?php foreach (array_keys($data['schedule']) as $name): ?><option><?= $escape($name) ?></option><?php endforeach; ?>
      </select></label>
    </div>
    <section class="visit-preparation" aria-labelledby="visit-preparation-title">
      <span class="visit-preparation-icon" aria-hidden="true"><svg><use href="#book"/></svg></span>
      <div>
        <h3 id="visit-preparation-title">Как подготовиться</h3>
        <p><?= $escape($data['visitPreparation']['general']) ?> <span id="visit-preparation-tip" aria-live="polite"></span></p>
      </div>
    </section>
    <fieldset id="day-group" hidden><legend>Доступные дни</legend><div id="days"></div></fieldset>
    <fieldset id="time-group" hidden><legend>Свободное время</legend><div id="times"></div></fieldset>
    <div class="visit-footer">
      <button class="button-secondary" id="cancel-visit-form" type="button">Отмена</button>
      <button class="button-red" id="submit-visit" disabled>Записаться</button>
    </div>
  </form>
</dialog>
