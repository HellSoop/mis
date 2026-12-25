<?php
$donor = $data['donor'];
$sexLabels = ['female' => 'Женский', 'male' => 'Мужской'];
$birthDate = new DateTimeImmutable($donor['birth_date']);
$fieldGroups = [
    'ФИО' => [
        'last_name' => ['label' => 'Фамилия', 'required' => true],
        'first_name' => ['label' => 'Имя', 'required' => true],
        'middle_name' => ['label' => 'Отчество'],
    ],
    'Дата рождения и пол' => [
        'birth_date' => ['label' => 'Дата рождения', 'type' => 'date', 'required' => true, 'display' => $birthDate->format('d.m.Y')],
        'sex' => ['label' => 'Пол', 'options' => $sexLabels, 'display' => $sexLabels[$donor['sex']]],
    ],
    'Рост и вес' => [
        'height_cm' => ['label' => 'Рост, см', 'type' => 'number'],
        'weight_kg' => ['label' => 'Вес, кг', 'type' => 'number'],
    ],
];
?>
<main class="wrap profile-page">
  <div class="profile-page-heading">
    <h1>Профиль</h1>
  </div>
  <?php if (($_GET['saved'] ?? null) === 'details'): ?>
    <p class="profile-notice" role="status">Личные данные сохранены.</p>
  <?php elseif (($_GET['saved'] ?? null) === 'email'): ?>
    <p class="profile-notice" role="status">Почта обновлена. Используйте новый адрес при входе.</p>
  <?php endif; ?>

  <div class="profile-layout">
    <section class="profile-card profile-account" aria-labelledby="profile-account-title">
      <div class="profile-account-top">
        <span class="profile-avatar" aria-hidden="true"><?= $escape(mb_substr($donor['first_name'], 0, 1) . mb_substr($donor['last_name'], 0, 1)) ?></span>
        <div>
          <h2 id="profile-account-title">Аккаунт</h2>
          <p class="profile-account-name"><?= $escape($donor['first_name'] . ' ' . $donor['last_name']) ?></p>
        </div>
      </div>
      <dl class="profile-email">
        <dt>Электронная почта</dt>
        <dd><?= $escape($donor['email']) ?></dd>
      </dl>
      <div class="profile-account-actions">
        <button type="button" data-account-action="email"><svg aria-hidden="true"><use href="#account-email"/></svg>Сменить email</button>
        <button type="button" data-account-action="password"><svg aria-hidden="true"><use href="#account-password"/></svg>Сменить пароль</button>
        <button type="button" data-account-action="logout"><svg aria-hidden="true"><use href="#account-logout"/></svg>Выйти</button>
        <button type="button" data-account-action="delete"><svg aria-hidden="true"><use href="#account-delete"/></svg>Удалить аккаунт</button>
      </div>
    </section>

    <section class="profile-card profile-data" aria-labelledby="profile-data-title">
      <div class="profile-data-heading">
        <h2 id="profile-data-title">Личные данные</h2>
        <button id="profile-edit" class="profile-edit" type="button" aria-label="Редактировать личные данные" aria-controls="profile-form" aria-pressed="false" title="Редактировать личные данные">
          <svg aria-hidden="true"><use href="#profile-edit-icon"/></svg>
        </button>
      </div>
      <div class="profile-preferences">
        <label class="switch">
          <input id="profile-guide-mode" type="checkbox" name="guide_adaptive" role="switch" aria-describedby="profile-guide-status" <?= $donor['guide_adaptive'] ? 'checked' : '' ?>>
          Адаптивный режим памятки
        </label>
        <p id="profile-guide-status" class="guide-mode-status" role="status"></p>
      </div>

      <form id="profile-form" class="profile-form" method="post" action="/profile">
        <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
        <fieldset id="profile-fields" disabled aria-label="Личные данные">
          <?php foreach ($fieldGroups as $heading => $fields): ?>
            <section class="profile-field-group">
              <h3><?= $escape($heading) ?></h3>
              <div class="profile-field-grid">
                <?php foreach ($fields as $name => $field): ?>
                  <?php $value = $donor[$name] ?? ''; ?>
                  <div class="profile-field">
                    <label for="profile-<?= $escape($name) ?>"><?= $escape($field['label']) ?></label>
                    <div class="profile-field-control">
                      <span class="profile-field-value"><?= $escape($field['display'] ?? ($value === '' ? 'Не указано' : $value)) ?></span>
                      <?php if (isset($field['options'])): ?>
                        <select class="themed-select" id="profile-<?= $escape($name) ?>" name="<?= $escape($name) ?>" required>
                          <?php foreach ($field['options'] as $option => $label): ?>
                            <option value="<?= $escape($option) ?>" <?= $option === $value ? 'selected' : '' ?>><?= $escape($label) ?></option>
                          <?php endforeach; ?>
                        </select>
                      <?php else: ?>
                        <input id="profile-<?= $escape($name) ?>" name="<?= $escape($name) ?>"
                               type="<?= $escape($field['type'] ?? 'text') ?>" value="<?= $escape($value) ?>"
                               <?= ($field['required'] ?? false) ? 'required' : '' ?>
                               <?= ($field['type'] ?? '') === 'number' ? 'min="0.01" max="999.99" step="0.01" inputmode="decimal"' : '' ?>>
                      <?php endif; ?>
                    </div>
                  </div>
                <?php endforeach; ?>
              </div>
            </section>
          <?php endforeach; ?>
        </fieldset>
        <div id="profile-edit-footer" class="profile-edit-footer" inert>
          <div class="profile-edit-content">
            <div class="profile-edit-actions">
              <button class="button-red" type="submit">Сохранить</button>
              <button class="button-secondary" id="profile-cancel" type="button">Отмена</button>
            </div>
          </div>
        </div>
        <p id="profile-status" class="profile-status" role="status"></p>
      </form>
    </section>
  </div>
</main>
