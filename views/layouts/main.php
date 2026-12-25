<!doctype html>
<html lang="ru">
<head>
  <link rel="stylesheet" href="/assets/css/pages/auth.css">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Донор — <?= $escape($title) ?></title>
  <link rel="icon" type="image/svg+xml" href="/assets/icons/brand.svg">
  <link rel="stylesheet" href="/assets/css/base.css">
  <link rel="stylesheet" href="/assets/css/select.css">
  <?php if ($donor): ?>
    <link rel="stylesheet" href="/assets/css/components.css">
    <script defer src="/assets/js/session.js"></script>
    <script defer src="/assets/js/main.js"></script>
    <script defer src="/assets/js/components/notifications.js"></script>
  <?php endif; ?>
  <?php if ($template === 'guide/index'): ?>
    <link rel="stylesheet" href="/assets/css/pages/guide.css">
    <script defer src="/assets/js/components/back-to-top.js"></script>
    <script defer src="/assets/js/pages/guide.js"></script>
  <?php elseif ($template === 'notifications/index'): ?>
    <link rel="stylesheet" href="/assets/css/pages/guide.css">
    <link rel="stylesheet" href="/assets/css/pages/notifications.css">
    <script defer src="/assets/js/components/back-to-top.js"></script>
    <script defer src="/assets/js/pages/notifications.js"></script>
  <?php elseif ($template === 'statistics/index'): ?>
    <link rel="stylesheet" href="/assets/css/pages/statistics.css">
    <script defer src="/assets/js/pages/statistics.js"></script>
  <?php elseif ($template === 'home/donor'): ?>
    <link rel="stylesheet" href="/assets/css/pages/appointments.css">
    <script defer src="/assets/js/pages/home.js"></script>
  <?php elseif ($template === 'home/guest'): ?>
    <link rel="stylesheet" href="/assets/css/pages/home.css">
  <?php elseif ($template === 'profile/index'): ?>
    <link rel="stylesheet" href="/assets/css/pages/profile.css">
    <script defer src="/assets/js/pages/profile.js"></script>
  <?php endif; ?>
</head>
<body<?php if ($donor): ?> data-donor="<?= $escape($donor['id']) ?>" data-csrf="<?= $escape($csrf) ?>" data-remaining="<?= $remaining ?>"<?php endif; ?>>
  <svg class="symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="drop" viewBox="0 0 24 24"><path d="M12 2C10 6 4.5 10 4.5 15a7.5 7.5 0 0 0 15 0C19.5 10 14 6 12 2Z"/><path d="M8 15a4 4 0 0 0 3 4"/></symbol>
    <symbol id="book" viewBox="0 0 24 24"><path d="M12 6Q8 3 2 5v15q6-2 10 1 4-3 10-1V5q-6-2-10 1v15"/></symbol>
    <symbol id="bell" viewBox="0 0 24 24"><path d="M5 10a7 7 0 0 1 14 0c0 6 3 6 2 8H3c-1-2 2-2 2-8M10 21q2 2 4 0M12 2V1"/></symbol>
    <symbol id="down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></symbol>
    <symbol id="people" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 5 0 0 1 14 0v1M16 4a4 4 0 0 1 0 8m2 3q4 1 4 6"/></symbol>
    <symbol id="award" viewBox="0 0 24 24"><circle cx="12" cy="9" r="7"/><path d="m7 14-1 8 6-3 6 3-1-8"/></symbol>
    <symbol id="chart" viewBox="0 0 24 24"><path d="M4 20v-6m8 6V4m8 16V9" stroke-width="3"/></symbol>
    <symbol id="account-profile" viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21v-1a8 8 0 0 1 16 0v1"/></symbol>
    <symbol id="account-logout" viewBox="0 0 24 24"><path d="M11 4H5v16h6m-2-8h12m-5-5 5 5-5 5"/></symbol>
    <symbol id="account-email" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="14" rx="3"/><path d="m4 7 8 6 8-6"/></symbol>
    <symbol id="account-password" viewBox="0 0 24 24"><rect x="5" y="10" width="14" height="11" rx="3"/><path d="M8 10V7a4 4 0 0 1 8 0v3m-4 5v2"/></symbol>
    <symbol id="account-delete" viewBox="0 0 24 24"><path d="m6 6 12 12M18 6 6 18"/></symbol>
    <symbol id="profile-edit-icon" viewBox="0 0 24 24"><path d="m4 16-1 5 5-1L20 8l-4-4L4 16Zm10-10 4 4m-2-6 2-2 4 4-2 2"/></symbol>
  </svg>
  <?php if ($donor): ?>
    <?php require __DIR__ . '/../components/header.php'; ?>
  <?php else: ?>
    <header>
      <div class="wrap bar guest-bar">
        <a class="brand" href="/"><img src="/assets/icons/brand.svg" alt="" width="37" height="42">Донор</a>
        <nav><a href="/guide" <?= $template === 'guide/index' ? 'aria-current="page"' : '' ?>>Памятка</a></nav>
        <a class="link" href="/login">Войти</a>
      </div>
    </header>
  <?php endif; ?>
  <?php require __DIR__ . '/../' . $template . '.php'; ?>
  <?php if ($donor): ?>
  <form id="logout-form" method="post" action="/logout" hidden><input type="hidden" name="csrf" value="<?= $escape($csrf) ?>"></form>
  <dialog id="panel-dialog" aria-labelledby="title">
    <button id="close" aria-label="Закрыть">×</button>
    <h2 id="title"></h2>
    <div id="body"></div>
  </dialog>
  <dialog id="account-dialog" aria-labelledby="account-dialog-title" aria-describedby="account-dialog-text">
    <h2 id="account-dialog-title"></h2>
    <p id="account-dialog-text"></p>
    <form id="account-action-form" method="dialog">
      <?php if ($template === 'profile/index'): ?>
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <fieldset id="account-fields" class="account-fields" hidden disabled>
          <label data-account-field="email" hidden>Новая электронная почта
            <input type="email" name="email" autocomplete="email" required disabled>
          </label>
          <label data-account-field="current_password">Текущий пароль
            <input type="password" name="current_password" autocomplete="current-password" required>
          </label>
          <label data-account-field="password" hidden>Новый пароль
            <input type="password" name="new_password" autocomplete="new-password" required disabled>
          </label>
          <label data-account-field="password" hidden>Повторите новый пароль
            <input type="password" name="password_confirmation" autocomplete="new-password" required disabled>
          </label>
        </fieldset>
        <p id="account-action-error" class="account-action-error" role="alert"></p>
      <?php endif; ?>
      <div class="account-dialog-actions">
        <button id="account-cancel" class="button-secondary" type="button" autofocus>Отмена</button>
        <button id="account-confirm" class="button-red" type="submit">Подтвердить</button>
      </div>
    </form>
  </dialog>
  <script type="application/json" id="demo"><?= json_encode(array_diff_key($data, ['donor' => true, 'sections' => true]), JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
  <?php endif; ?>
</body>
</html>
