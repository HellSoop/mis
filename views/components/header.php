  <header>
    <div class="wrap bar">
      <a class="brand" href="/">
        <svg viewBox="0 0 40 44"><path fill="currentColor" stroke="none" d="M20 0C14 9 2 19 2 27a18 17 0 0 0 36 0C38 19 26 9 20 0Z"/><path fill="white" stroke="none" d="M20 35 11 26C6 20 15 14 20 21 25 14 34 20 29 26Z"/></svg>Донор
      </a>
      <nav>
        <a href="/" <?= $template === 'home/donor' ? 'aria-current="page"' : '' ?>>Главная</a>
        <button data-panel="stats"><svg><use href="#chart"/></svg>Статистика</button>
        <a href="/guide" <?= $template === 'guide/index' ? 'aria-current="page"' : '' ?>><svg><use href="#book"/></svg>Памятка</a>
      </nav>
      <button class="bell" data-panel="notifications" aria-label="Уведомления"><svg><use href="#bell"/></svg><span id="count"><?= count($data['messages']) ?: '' ?></span></button>
      <button class="profile" data-panel="profile" aria-label="Профиль"><span id="avatar"><?= $escape(mb_substr($data['firstName'], 0, 1)) ?><?= $escape(mb_substr($data['lastName'], 0, 1)) ?></span><span id="name"><?= $escape($data['firstName']) ?> <?= $escape(mb_substr($data['lastName'], 0, 1)) ?>.</span><svg><use href="#down"/></svg></button>
    </div>
  </header>
