<!doctype html>
<html lang="ru">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Донор — Ошибка сервера</title>
  <link rel="stylesheet" href="/assets/css/base.css">
</head>
<body>
  <main class="wrap">
    <h1>Не удалось загрузить страницу</h1>
    <p>Попробуйте ещё раз через несколько минут.</p>
    <a class="link" href="/">На главную</a>
    <?php if ($debug): ?>
      <pre><?= htmlspecialchars((string) $error, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') ?></pre>
    <?php endif; ?>
  </main>
</body>
</html>
