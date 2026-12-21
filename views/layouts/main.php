<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Донор — <?= $escape($title) ?></title>
  <link rel="stylesheet" href="/assets/css/base.css">
  <?php if ($data): ?>
    <script defer src="/assets/js/main.js"></script>
  <?php endif; ?>
  <?php if ($template === 'guide/index'): ?>
    <link rel="stylesheet" href="/assets/css/pages/guide.css">
    <script defer src="/assets/js/pages/guide.js"></script>
  <?php elseif ($template === 'home/donor'): ?>
    <script defer src="/assets/js/pages/home.js"></script>
  <?php endif; ?>
</head>
<body>
  <svg class="symbols" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
    <symbol id="drop" viewBox="0 0 24 24"><path d="M12 2C10 6 4.5 10 4.5 15a7.5 7.5 0 0 0 15 0C19.5 10 14 6 12 2Z"/><path d="M8 15a4 4 0 0 0 3 4"/></symbol>
    <symbol id="book" viewBox="0 0 24 24"><path d="M12 6Q8 3 2 5v15q6-2 10 1 4-3 10-1V5q-6-2-10 1v15"/></symbol>
    <symbol id="bell" viewBox="0 0 24 24"><path d="M5 10a7 7 0 0 1 14 0c0 6 3 6 2 8H3c-1-2 2-2 2-8M10 21q2 2 4 0M12 2V1"/></symbol>
    <symbol id="down" viewBox="0 0 24 24"><path d="m6 9 6 6 6-6"/></symbol>
    <symbol id="arrow" viewBox="0 0 24 24"><path d="M3 12h17m-7-7 7 7-7 7"/></symbol>
    <symbol id="people" viewBox="0 0 24 24"><circle cx="9" cy="8" r="4"/><path d="M2 21v-1a7 5 0 0 1 14 0v1M16 4a4 4 0 0 1 0 8m2 3q4 1 4 6"/></symbol>
    <symbol id="award" viewBox="0 0 24 24"><circle cx="12" cy="9" r="7"/><path d="m7 14-1 8 6-3 6 3-1-8"/></symbol>
    <symbol id="chart" viewBox="0 0 24 24"><path d="M4 20v-6m8 6V4m8 16V9" stroke-width="3"/></symbol>
  </svg>
  <?php if ($data): ?>
    <?php require __DIR__ . '/../components/header.php'; ?>
  <?php endif; ?>
  <?php require __DIR__ . '/../' . $template . '.php'; ?>
  <?php if ($data): ?>
  <dialog aria-labelledby="title">
    <button id="close" aria-label="Закрыть">×</button>
    <h2 id="title"></h2>
    <div id="body"></div>
  </dialog>
  <script type="application/json" id="demo"><?= json_encode($data, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
  <?php endif; ?>
</body>
</html>
