<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$activePage = 'home';
$pageTitle = 'Nexcent Travel — путешествия, которые остаются с вами';
$categories = db()->query('SELECT id, name, alias, description FROM categories ORDER BY id')->fetchAll();
$featured = db()->query('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.available=1 ORDER BY p.id LIMIT 3')->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<main class="main">
  <section class="hero hero-slider" aria-label="Популярные направления">
    <div class="container hero__grid">
      <div class="hero__content">
        <p class="eyebrow">NEXCENT TRAVEL · ПУТЕШЕСТВУЙТЕ С НАМИ</p>
        <div class="hero-slides" data-slider>
          <article class="hero-slide hero-slide_active" data-slide>
            <h1 class="hero__title">Откройте мир<br><span class="hero__title_accent">новых впечатлений</span></h1>
            <p class="hero__subtitle">Авторские маршруты, продуманная организация и люди, которым можно доверить свой отдых.</p>
            <div class="hero__actions"><a class="button button_theme_primary" href="/tours.php">Выбрать путешествие</a><a class="button button_theme_secondary" href="/about.php">О компании</a></div>
          </article>
          <article class="hero-slide" data-slide hidden>
            <h1 class="hero__title">Ближе к природе,<br><span class="hero__title_accent">выше привычного</span></h1>
            <p class="hero__subtitle">Горные тропы, чистый воздух и панорамы, ради которых хочется остановиться.</p>
            <div class="hero__actions"><a class="button button_theme_primary" href="/tours.php?category=mountains">Горные маршруты</a></div>
          </article>
          <article class="hero-slide" data-slide hidden>
            <h1 class="hero__title">Ваше время<br><span class="hero__title_accent">у моря и солнца</span></h1>
            <p class="hero__subtitle">Спокойные побережья, морские прогулки и отдых в комфортном ритме.</p>
            <div class="hero__actions"><a class="button button_theme_primary" href="/tours.php?category=coast">Отдых у моря</a></div>
          </article>
        </div>
      </div>
      <div class="hero__media hero-slider__media">
        <img class="hero__image" data-slide-image src="/assets/images/tour-city-1.jpg" alt="Путешествие Nexcent Travel">
        <div class="hero-slider__controls"><button type="button" class="slider-arrow" data-slide-prev aria-label="Предыдущий слайд">‹</button><button type="button" class="slider-arrow" data-slide-next aria-label="Следующий слайд">›</button></div>
      </div>
    </div>
    <div class="hero__dots" data-slider-dots aria-label="Выбор слайда"><button class="hero__dot hero__dot_active" type="button" aria-label="Слайд 1"></button><button class="hero__dot" type="button" aria-label="Слайд 2"></button><button class="hero__dot" type="button" aria-label="Слайд 3"></button></div>
  </section>

  <section class="section" aria-labelledby="directions-title">
    <div class="container">
      <div class="section__head section__head_center"><h2 class="section__title" id="directions-title">Выберите свой формат путешествия</h2><p class="section__subtitle">Три направления — десятки способов провести время так, как хочется именно вам.</p></div>
      <div class="community-grid">
        <?php foreach ($categories as $index => $category):
          $images = ['assets/images/tour-mountain-1.jpg','assets/images/tour-coast-1.jpg','assets/images/tour-city-1.jpg']; ?>
          <article class="community-card <?= $index === 1 ? 'community-card_featured' : '' ?>">
            <img class="community-card__icon category-image" src="/<?= e($images[$index] ?? $images[0]) ?>" alt="<?= e($category['name']) ?>">
            <h3 class="community-card__title"><?= e($category['name']) ?></h3>
            <p class="community-card__text"><?= e($category['description']) ?></p>
            <a class="text-link category-link" href="/tours.php?category=<?= e($category['alias']) ?>">Смотреть туры <span aria-hidden="true">→</span></a>
          </article>
        <?php endforeach; ?>
      </div>
    </div>
  </section>

  <section class="section section_surface_silver" aria-labelledby="popular-title">
    <div class="container">
      <div class="section__head section__head_between"><div><h2 class="section__title" id="popular-title">Популярные путешествия</h2><p class="section__subtitle">Подобрали маршруты, с которых приятно начать знакомство с Nexcent Travel.</p></div><a class="text-link" href="/tours.php">Весь каталог →</a></div>
      <div class="catalog-grid">
        <?php foreach ($featured as $product) product_card($product); ?>
      </div>
    </div>
  </section>

  <section class="section" aria-labelledby="why-title">
    <div class="container split-block">
      <div class="split-block__media"><img class="split-block__image" src="/assets/images/community-team.jpg" alt="Команда Nexcent Travel планирует путешествия" loading="lazy"></div>
      <div class="split-block__content">
        <p class="eyebrow">ПОЧЕМУ NEXCENT TRAVEL</p>
        <h2 class="section__title" id="why-title">Мы продумываем детали, чтобы вы наслаждались дорогой</h2>
        <p class="split-block__text">Мы объединяем интересные маршруты, понятные условия и внимательное сопровождение. До поездки помогаем подготовиться, а во время путешествия остаёмся на связи.</p>
        <ul class="bullet-list"><li>Проверенные маршруты и небольшие группы</li><li>Прозрачная стоимость без неожиданных доплат</li><li>Поддержка координатора на каждом этапе</li></ul>
        <a class="button button_theme_primary" href="/about.php">Познакомиться с нами</a>
      </div>
    </div>
  </section>

  <section class="section section_surface_silver cta-band"><div class="container cta-band__inner"><h2 class="cta-band__title">Пора выбрать следующее<br>воспоминание</h2><a class="button button_theme_primary" href="/tours.php">Найти свой тур →</a></div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
