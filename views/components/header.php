<?php
  $donor = $data['donor'];
  $initials = mb_substr($donor['first_name'], 0, 1) . mb_substr($donor['last_name'], 0, 1);
  ?>
  <header>
    <div class="wrap bar">
      <a class="brand" href="/">
        <img src="/assets/icons/brand.svg" alt="" width="37" height="42">Донор
      </a>
      <nav>
        <a href="/" <?= $template === 'home/donor' ? 'aria-current="page"' : '' ?>>Главная</a>
        <a href="/statistics" <?= $template === 'statistics/index' ? 'aria-current="page"' : '' ?>><svg><use href="#chart"/></svg>Статистика</a>
        <a href="/guide" <?= $template === 'guide/index' ? 'aria-current="page"' : '' ?>><svg><use href="#book"/></svg>Памятка</a>
      </nav>
      <a class="bell" href="/notifications" aria-label="Уведомления" <?= $template === 'notifications/index' ? 'aria-current="page"' : '' ?>><svg aria-hidden="true"><use href="#bell"/></svg><span id="count"></span></a>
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
