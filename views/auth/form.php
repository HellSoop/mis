<main class="auth-card">
  <h1><?= $register ? 'Создать кабинет' : 'Вход в кабинет' ?></h1>
  <?php if (!$register && isset($_GET['registered'])): ?><p role="status">Аккаунт создан. Войдите с указанной почтой и паролем.</p><?php endif; ?>
  <?php if (!$register && ($_GET['account'] ?? null) === 'password'): ?><p role="status">Пароль изменён. Войдите с новым паролем.</p><?php endif; ?>
  <?php if (!$register && ($_GET['account'] ?? null) === 'deleted'): ?><p role="status">Аккаунт удалён.</p><?php endif; ?>
  <?php if (isset($_GET['expired'])): ?><p role="status">Время сеанса истекло. Войдите снова.</p><?php endif; ?>
  <?php if ($data['errors']): ?><ul class="auth-errors" role="alert">
    <?php foreach ($data['errors'] as $message): ?><li><?= $escape($message) ?></li><?php endforeach; ?>
  </ul><?php endif; ?>
  <form method="post" action="<?= $register ? '/register' : '/login' ?>">
    <input type="hidden" name="csrf" value="<?= $escape($csrf) ?>">
    <?php if ($register): ?>
      <?php foreach (['last_name'=>['Фамилия','family-name'], 'first_name'=>['Имя','given-name'], 'middle_name'=>['Отчество (при наличии)','additional-name']] as $name => [$label,$autocomplete]): ?>
        <label><?= $label ?><input name="<?= $name ?>" autocomplete="<?= $autocomplete ?>" value="<?= $escape($data['values'][$name] ?? '') ?>" <?= $name !== 'middle_name' ? 'required' : '' ?>></label>
      <?php endforeach; ?>
      <label>Дата рождения<input type="date" name="birth_date" autocomplete="bday" required value="<?= $escape($data['values']['birth_date'] ?? '') ?>"></label>
      <label>Пол<select class="themed-select" name="sex" required><option value="">Выберите пол</option>
        <?php foreach (['female'=>'Женский','male'=>'Мужской'] as $key=>$label): ?><option value="<?= $key ?>" <?= ($data['values']['sex'] ?? '') === $key ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?>
      </select></label>
    <?php endif; ?>
    <label>Электронная почта<input type="email" name="email" autocomplete="username" required value="<?= $escape($data['values']['email'] ?? '') ?>"></label>
    <label>Пароль<input type="password" name="password" autocomplete="<?= $register ? 'new-password' : 'current-password' ?>" required></label>
    <?php if ($register): ?><label class="auth-consent"><input type="checkbox" name="consent" value="1" required <?= ($data['values']['consent'] ?? '') === '1' ? 'checked' : '' ?>>Даю согласие на обработку персональных данных</label><?php endif; ?>
    <button class="auth-primary"><?= $register ? 'Создать кабинет' : 'Войти' ?></button>
  </form>
  <a class="link" href="<?= $register ? '/login' : '/register' ?>"><?= $register ? 'Уже есть кабинет? Войти' : 'Создать личный кабинет' ?></a>
</main>
