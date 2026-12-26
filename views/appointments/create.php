<dialog id="visit-dialog" aria-labelledby="visit-title">
  <h2 id="visit-title">Запись на донацию</h2>
  <form id="visit-form">
    <div class="visit-fields">
      <label>Вид донации<select class="themed-select" id="visit-type" required>
        <?php foreach ($data['types'] as $type): ?><option value="<?= $escape($type['id']) ?>"><?= $escape($type['name']) ?></option><?php endforeach; ?>
      </select></label>
      <label>Пункт сдачи<select class="themed-select" id="visit-center" required>
        <option value="">Выберите пункт сдачи</option>
        <?php foreach ($data['centers'] as $center): ?><option value="<?= $escape($center['id']) ?>"><?= $escape($center['name'] . ' · ' . $center['address']) ?></option><?php endforeach; ?>
      </select></label>
    </div>
    <p id="visit-plasma-warning" class="visit-plasma-warning" role="status" hidden></p>
    <section class="visit-preparation" aria-labelledby="visit-preparation-title">
      <span class="visit-preparation-icon" aria-hidden="true"><svg><use href="#book"/></svg></span>
      <div>
        <h3 id="visit-preparation-title">Как подготовиться</h3>
        <label class="switch">
          <input type="checkbox" id="visit-adaptive" role="switch" <?= $donor['guide_adaptive'] ? 'checked' : '' ?>>
          Адаптивный режим памятки
        </label>
        <p id="visit-guide-status" role="status"></p>
        <div id="visit-preparation-tip" aria-live="polite"></div>
        <details id="more-preparation">
          <summary>Все рекомендации по подготовке</summary>
          <div></div>
        </details>
      </div>
    </section>
    <fieldset id="day-group" hidden><legend>Доступные дни</legend><div id="days"></div></fieldset>
    <fieldset id="time-group" hidden><legend>Свободное время</legend><div id="times"></div></fieldset>
    <div id="visit-status" role="status"></div>
    <div class="visit-footer">
      <button class="button-secondary" id="cancel-visit-form" type="button">Отмена</button>
      <button class="button-red" id="submit-visit" disabled>Записаться</button>
    </div>
  </form>
</dialog>
