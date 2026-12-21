  <main class="wrap">
    <section class="hero">
      <h1 id="greeting">Здравствуйте, <?= $escape($data['firstName']) ?>!</h1>
      <p id="status" aria-live="polite"></p>
      <div class="actions">
        <label><svg><use href="#drop"/></svg><select id="type" aria-label="Вид донации">
          <?php foreach ($data['types'] as $type): ?>
            <option><?= $escape($type) ?></option>
          <?php endforeach; ?>
        </select><svg><use href="#down"/></svg></label>
        <button id="booking"></button>
      </div>
    </section>
    <div class="heading">
      <h2>Ваш вклад</h2>
      <button class="link" data-panel="stats">Вся статистика <svg><use href="#arrow"/></svg></button>
    </div>
    <section class="cards" aria-label="Показатели донора">
      <article><span class="icon"><svg><use href="#drop"/></svg></span><div><strong id="total"><?= $escape($data['donations']) ?></strong>Донаций</div></article>
      <article><span class="icon pink"><svg><use href="#people"/></svg></span><div><strong id="helped"><?= $escape($data['recipients'] ?? 'Нет данных') ?></strong>Реципиентов</div></article>
      <article class="honor">
        <span class="icon gold"><svg><use href="#award"/></svg></span>
        <div><b>Почётный донор России</b><span id="progress"><?= $escape($data['credited']) ?> из <?= $escape($data['goal']) ?> донаций</span></div>
        <div class="ring" id="percent" style="--value: <?= $escape($data['percent']) ?>"><?= $escape($data['percent']) ?></div>
      </article>
    </section>
    <aside>
      <span class="icon"><svg><use href="#book"/></svg></span>
      <div><b>Совет для вас</b><p id="tip"><?= $escape($data['tip']) ?></p></div>
      <button class="link" data-panel="guide">Читать памятку <svg><use href="#arrow"/></svg></button>
    </aside>
  </main>
  <dialog aria-labelledby="title">
    <button id="close" aria-label="Закрыть">×</button>
    <h2 id="title"></h2>
    <div id="body"></div>
  </dialog>
  <script type="application/json" id="demo"><?= json_encode($data, JSON_HEX_TAG | JSON_THROW_ON_ERROR) ?></script>
