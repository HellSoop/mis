<main class="wrap">
    <section class="hero">
      <h1 id="greeting">Здравствуйте, <?= $escape($data['donor']['first_name']) ?>!</h1>
      <p id="status" aria-live="polite"></p>
      <div class="actions">
        <div class="donation-choice">
          <svg aria-hidden="true"><use href="#drop"/></svg>
          <select class="themed-select" id="type" aria-label="Вид донации">
            <?php if (!$data['planned']): ?>
              <option value="" selected disabled hidden>Выберите вид</option>
            <?php endif; ?>
            <?php foreach ($data['types'] as $type): ?>
              <option value="<?= $escape($type['id']) ?>" <?= $data['planned'] === $type['id'] ? 'selected' : '' ?>><?= $escape($type['name']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <button id="booking"></button>
      </div>
    </section>
    <div class="heading">
      <h2>Ваш вклад</h2>
      <a class="link" href="/statistics">Вся статистика <svg><use href="#arrow"/></svg></a>
    </div>
    <section class="cards" aria-label="Показатели донора">
      <article><span class="icon"><svg><use href="#drop"/></svg></span><div><strong id="total"><?= $escape($data['donations']) ?></strong>Донаций</div></article>
      <article><span class="icon pink"><svg><use href="#people"/></svg></span><div><strong id="helped"><?= $escape($data['recipients'] ?? 'Нет данных') ?></strong>Реципиентов</div></article>
      <article class="honor">
        <span class="icon gold"><svg><use href="#award"/></svg></span>
        <?php $award = $data['award']; ?>
        <div>
          <b><?= $escape($award['title']) ?></b>
          <span id="progress"><?= $escape($award['path']) ?> · <?= $award['count'] ?> из <?= $award['goal'] ?></span>
        </div>
        <div class="ring" id="percent" style="--value: <?= $award['percent'] ?>%"><?= $award['percent'] ?>%</div>
      </article>
    </section>
    <aside>
      <span class="icon"><svg><use href="#book"/></svg></span>
      <div id="tip" aria-live="polite">
        <?php foreach ($data['guide']['tips'][$data['planned'] ?? 'initial'] as $id): ?>
          <?php $tip = $data['guide']['articles'][$id]; ?>
          <div><b><?= $escape($tip['title']) ?></b><p><?= $escape($tip['body']) ?></p></div>
        <?php endforeach; ?>
      </div>
      <a class="link" href="/guide">Читать памятку <svg><use href="#arrow"/></svg></a>
    </aside>
  </main>
<?php require __DIR__ . '/../appointments/create.php'; ?>
