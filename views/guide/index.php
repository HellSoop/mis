<main class="wrap guide">
  <h1 id="guide-title" tabindex="-1">Памятка донора</h1>
  <?php
    $mode = !empty($donor['guide_adaptive']) ? 'adaptive' : 'full';
    $anchors = [
        'Первый визит по шагам' => 'first-visit',
        'Освобождение от работы' => 'donor-rights',
        'Что засчитывают для награждения?' => 'honorary-donor',
    ];
  ?>
  <?php if ($donor): ?>
    <label class="switch guide-mode">
      <input id="adaptive" type="checkbox" role="switch" aria-describedby="guide-mode-status" <?= $mode === 'adaptive' ? 'checked' : '' ?>>
      Адаптивный режим памятки
    </label>
    <p id="guide-mode-status" class="guide-mode-status" role="status"></p>
  <?php else: ?>
    <nav id="guide-links" class="guide-links" aria-label="Быстрые переходы по памятке">
      <a href="#first-visit">Первый визит</a>
      <a href="#donor-rights">Дни отдыха</a>
      <a href="#honorary-donor">Почётное донорство</a>
    </nav>
  <?php endif; ?>
  <div id="sections">
    <?php foreach ($data['sections'] as $name => $items): ?>
      <div id="guide-<?= $name ?>" <?= $mode !== $name ? 'hidden' : '' ?>>
        <?php if (!$items): ?><p>Пока нет опубликованных материалов.</p><?php endif; ?>
        <?php foreach ($items as $i => $item): ?>
          <?php if (!$i || $items[$i - 1]['section'] !== $item['section']): ?>
            <section class="guide-block">
              <h2><?= $escape($item['section'] ?? 'Памятка') ?></h2>
          <?php endif; ?>
          <?php $anchor = $name === 'full' ? ($anchors[$item['title']] ?? null) : null; ?>
          <h3<?= $anchor ? ' id="' . $escape($anchor) . '"' : '' ?>><?= $escape($item['title']) ?></h3>
          <p><?= $escape($item['body']) ?></p>
          <?php if (!isset($items[$i + 1]) || $items[$i + 1]['section'] !== $item['section']): ?>
            </section>
          <?php endif; ?>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <button id="back-top" type="button" aria-label="Вернуться к началу памятки" inert>
    <svg aria-hidden="true"><use href="#arrow"/></svg>
  </button>
</main>
