<main class="wrap guide inbox">
  <h1>Уведомления</h1>
  <div class="inbox-tools">
    <button class="button-secondary" id="settings"><span aria-hidden="true">⚙</span> Настройки уведомлений</button>
    <button class="button-secondary" id="read-all">Отметить все как прочитанные</button>
  </div>
  <div id="messages"></div>
  <button id="back-top" aria-label="Вернуться к началу уведомлений" inert><svg><use href="#arrow"/></svg></button>
</main>
<dialog id="preferences" aria-labelledby="prefs-title">
  <h2 id="prefs-title">Настройки уведомлений</h2>
  <div class="inbox-tools">
    <button class="button-secondary" data-enable="true">Включить все</button>
    <button class="button-secondary" data-enable="false">Отключить все</button>
  </div>
  <?php foreach ($data['notificationTypes'] as $key => $label): ?>
    <label class="switch"><input type="checkbox" role="switch" data-pref="<?= $escape($key) ?>" checked><?= $escape($label) ?></label>
  <?php endforeach; ?>
  <button class="button-red" id="prefs-done">Готово</button>
</dialog>
