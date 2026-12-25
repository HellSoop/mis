<main class="wrap guide">
  <h1>Памятка донора</h1>
  <?php if ($donor): ?><label class="switch guide-mode">
    <input id="adaptive" type="checkbox" role="switch" aria-describedby="guide-mode-status" <?= $donor['guide_adaptive'] ? 'checked' : '' ?>>
    Адаптивный режим памятки
  </label>
  <p id="guide-mode-status" class="guide-mode-status" role="status"></p><?php endif; ?>
  <div id="sections">
    <?php foreach ($data['sections'] as $section): ?>
      <section class="guide-block" data-topic="<?= $escape($section['topic']) ?>">
        <h2><?= $escape($section['title']) ?></h2>
        <?php foreach ($section['articles'] as $heading => $text): ?>
          <h3><?= $escape($heading) ?></h3>
          <p><?= $escape($text) ?></p>
        <?php endforeach; ?>
      </section>
    <?php endforeach; ?>
  </div>
  <?php if ($donor): ?><button id="back-top" type="button" aria-label="Вернуться к началу памятки" inert>
    <svg aria-hidden="true"><use href="#arrow"/></svg>
  </button><?php endif; ?>
</main>
