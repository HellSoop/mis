  <?php
  $donor = $data['donor'];
  $initials = mb_substr($donor['first_name'], 0, 1) . mb_substr($donor['last_name'], 0, 1);
  ?>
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
      <div class="account-menu">
        <button id="account-menu-toggle" class="account-menu-toggle" type="button" aria-label="Меню профиля" aria-expanded="false" aria-controls="account-menu-items">
          <span id="avatar" aria-hidden="true"><?= $escape($initials) ?></span>
          <span id="name"><?= $escape($donor['first_name']) ?> <?= $escape(mb_substr($donor['last_name'], 0, 1)) ?>.</span>
          <svg aria-hidden="true"><use href="#down"/></svg>
        </button>
        <div id="account-menu-items" class="account-menu-items" inert>
          <a href="/profile" <?= $template === 'profile/index' ? 'aria-current="page"' : '' ?>><svg aria-hidden="true"><use href="#account-profile"/></svg>Профиль</a>
          <button type="button" data-account-action="logout"><svg aria-hidden="true"><use href="#account-logout"/></svg>Выйти</button>
        </div>
      </div>
    </div>
  </header>
