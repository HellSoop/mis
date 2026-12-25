<main class="wrap statistics">
  <svg class="symbols" aria-hidden="true">
    <symbol id="calendar" viewBox="0 0 24 24"><rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 10h18M8 15h2m4 0h2"/></symbol>
    <symbol id="pulse" viewBox="0 0 24 24"><path d="M2 12h5l3-9 4 18 3-9h5"/></symbol>
  </svg>
  <h1>Статистика</h1>
  <section class="awards" aria-label="Прогресс до почётных званий">
    <?php foreach ($data['awards'] as $award): ?>
      <?php
      $percent = $award['percent'];
      $remaining = max(0, $award['goal'] - $award['count']);
      ?>
      <article class="honor">
        <div class="ring" style="--value: <?= $percent ?>%"><?= $percent ?>%</div>
        <div>
          <h2><?= $escape($award['title']) ?></h2>
          <p class="award-path"><?= $escape($award['path']) ?></p>
          <p>Зачтено <?= $award['count'] ?> из <?= $award['goal'] ?> донаций <span>· Осталось <?= $remaining ?></span></p>
        </div>
        <span class="icon gold"><svg aria-hidden="true"><use href="#award"/></svg></span>
      </article>
    <?php endforeach; ?>
  </section>
  <dl class="metrics">
    <?php foreach ($data['metrics'] as [$icon, $label, $value]): ?>
      <div>
        <dt><span class="icon"><svg aria-hidden="true"><use href="#<?= $escape($icon) ?>"/></svg></span><span class="metric-label"><?= $escape($label) ?></span></dt>
        <dd<?= is_string($value) ? ' class="missing"' : '' ?>><?= $escape($value) ?></dd>
      </div>
    <?php endforeach; ?>
  </dl>
  <section class="calendar" aria-labelledby="calendar-title">
    <div class="calendar-header">
      <h2 id="calendar-title">Календарь донаций</h2>
      <?php if ($data['history']): ?>
        <div class="period">
          <button id="earlier" aria-label="Предыдущий период"><svg aria-hidden="true"><use href="#arrow"/></svg></button>
          <span id="range"></span>
          <button id="later" aria-label="Следующий период"><svg aria-hidden="true"><use href="#arrow"/></svg></button>
        </div>
      <?php endif; ?>
    </div>
    <?php if ($data['history']): ?>
      <div id="timeline">
        <div id="track"></div>
      </div>
      <div id="preview" role="tooltip" hidden></div>
      <ul id="period-types" aria-label="Донации по видам за видимые месяцы"></ul>
    <?php else: ?>
      <p>Завершённых донаций пока нет.</p>
    <?php endif; ?>
  </section>
</main>
