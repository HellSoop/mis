<main class="wrap guide inbox">
  <h1>Уведомления</h1>
  <div class="inbox-tools">
    <button class="button-secondary" id="settings" type="button"><span aria-hidden="true">⚙</span> Настройки уведомлений</button>
    <button class="button-secondary" id="read-all" type="button" disabled>Отметить все как прочитанные</button>
  </div>
  <?php if (!$data['messages']): ?><p class="inbox-empty">У вас пока нет уведомлений.</p><?php endif; ?>
  <div id="messages"></div>
  <button id="back-top" aria-label="Вернуться к началу уведомлений" inert><svg><use href="#arrow"/></svg></button>
</main>
<dialog id="preferences" aria-labelledby="prefs-title">
  <h2 id="prefs-title">Настройки уведомлений</h2>
  <form id="notification-preferences" method="dialog">
    <label class="switch">
      <input type="checkbox" id="notify-interval-end" role="switch" <?= $data['intervalEnabled'] ? 'checked' : '' ?>>
      Окончание интервала
    </label>
    <p>Сообщения о записи, отмене визита и завершении медотвода приходят автоматически.</p>
    <p class="prefs-error" id="prefs-error" role="alert"></p>
    <div class="inbox-tools">
      <button class="button-secondary" id="prefs-cancel" type="button">Отмена</button>
      <button class="button-red" id="prefs-done" type="submit">Сохранить</button>
    </div>
  </form>
</dialog>
