<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$activePage = 'about';
$pageTitle = 'О компании — Nexcent Travel';
include __DIR__ . '/includes/header.php';
?>
<main class="main">
  <section class="section section_surface_silver"><div class="container"><p class="eyebrow">NEXCENT TRAVEL</p><h1 class="section__title">О компании</h1><p class="section__subtitle">Команда, структура и принципы организации поездок.</p></div></section>
  <section class="section"><div class="container split-block">
    <div class="split-block__media"><img class="split-block__image" src="/assets/images/community-team.jpg" alt="Команда Nexcent Travel" loading="lazy"></div>
    <div class="split-block__content"><h2 class="section__title">Путешествия, в которых важна каждая деталь</h2><p class="split-block__text">Nexcent Travel — туристическое агентство, которое помогает открывать новые места в комфортном темпе. Мы организуем групповые и индивидуальные поездки, объединяя продуманную логистику, понятные условия и внимательное сопровождение клиентов.</p><ul class="bullet-list"><li>Проверенные маршруты и расписание заездов</li><li>Прозрачные условия бронирования и оплаты</li><li>Поддержка участников до и во время поездки</li><li>Небольшие группы и внимание к пожеланиям путешественников</li></ul><a class="button button_theme_primary" href="/contacts.php">Связаться с нами</a></div>
  </div></section>
  <section class="section section_surface_silver"><div class="container stats-section"><div><h2 class="section__title">Наш подход</h2><p class="section__subtitle">Мы не просто продаём поездки — мы берём на себя организационные вопросы, чтобы вы могли сосредоточиться на впечатлениях.</p></div><ul class="metrics-grid"><li class="metric-item"><img class="metric-item__icon" src="/assets/images/metric-members.svg" alt=""><div><span class="metric-item__value">9</span><span class="metric-item__label">готовых маршрутов</span></div></li><li class="metric-item"><img class="metric-item__icon" src="/assets/images/metric-clubs.svg" alt=""><div><span class="metric-item__value">3</span><span class="metric-item__label">направления путешествий</span></div></li><li class="metric-item"><img class="metric-item__icon" src="/assets/images/metric-events.svg" alt=""><div><span class="metric-item__value">24/7</span><span class="metric-item__label">на связи в поездке</span></div></li><li class="metric-item"><img class="metric-item__icon" src="/assets/images/metric-payments.svg" alt=""><div><span class="metric-item__value">100%</span><span class="metric-item__label">прозрачные условия</span></div></li></ul></div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
