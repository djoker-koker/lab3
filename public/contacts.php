<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$activePage = 'contacts';
$pageTitle = 'Контакты и формы — Nexcent Travel';
$user = current_user();
include __DIR__ . '/includes/header.php';
?>
<main class="main">
  <section class="section section_surface_silver"><div class="container"><p class="eyebrow">МЫ НА СВЯЗИ</p><h1 class="section__title">Контакты</h1><p class="section__subtitle">Задайте вопрос, отправьте заявку или войдите в личный кабинет.</p></div></section>
  <section class="section"><div class="container contacts-layout">
    <div class="contacts-layout__info"><h2 class="section__title">Как нас найти</h2><address class="contacts-layout__address"><strong>Адрес:</strong> г. Москва, ул. Тверская, д. 12<br><strong>Телефон:</strong> <a class="text-link" href="tel:+74950000000">+7 (495) 000-00-00</a><br><strong>Email:</strong> <a class="text-link" href="mailto:hello@nexcent.local">hello@nexcent.local</a><br><br><strong>Часы работы:</strong><br>Пн–Пт: 10:00–19:00<br>Сб–Вс: по предварительной записи</address></div>
    <div class="map-frame-wrap"><iframe class="map-frame-wrap__iframe" src="https://www.openstreetmap.org/export/embed.html?bbox=37.6030%2C55.7610%2C37.6180%2C55.7680&amp;layer=mapnik&amp;marker=55.7645%2C37.6105" title="Карта расположения Nexcent Travel" loading="lazy" allowfullscreen></iframe></div>
  </div></section>
  <section class="section section_surface_silver"><div class="container">
    <div class="section__head"><h2 class="section__title">Формы и обратная связь</h2><p class="section__subtitle">Расскажите нам, чем мы можем помочь.</p></div>
    <?php if ($user): ?><div class="alert alert_success">Вы вошли как <strong><?= e($user['name']) ?></strong>. <a href="/profile.php">Перейти в личный кабинет</a>.</div><?php endif; ?>
    <div class="forms-grid">
      <form class="form-card" id="feedback-form" action="/api/feedback" method="post" data-api-form="feedback" data-status-target="fb-status">
        <h3 class="form-card__title">Обратная связь / отзыв</h3>
        <?php if (!$user): ?>
        <div class="form-field"><label class="form-field__label" for="fb-name">Имя <span class="req-star">*</span></label><input class="form-field__input" id="fb-name" name="name" type="text" minlength="2" required></div>
        <div class="form-field"><label class="form-field__label" for="fb-email">Email <span class="req-star">*</span></label><input class="form-field__input" id="fb-email" name="email" type="email" required></div>
        <?php else: ?><p class="form-hint">Обращение будет сохранено в вашем личном кабинете как пользователь <?= e($user['email']) ?>.</p><?php endif; ?>
        <div class="form-field"><label class="form-field__label" for="fb-subject">Тема <span class="req-star">*</span></label><select class="form-field__select" id="fb-subject" name="subject" required><option value="">Выберите тему</option><option value="tour">Подбор тура</option><option value="booking">Бронирование</option><option value="support">Поддержка</option><option value="review">Отзыв</option></select></div>
        <div class="form-field"><label class="form-field__label" for="fb-rating">Оценка (необязательно)</label><select class="form-field__select" id="fb-rating" name="rating"><option value="">Без оценки</option><option value="5">5 — отлично</option><option value="4">4 — хорошо</option><option value="3">3 — нормально</option><option value="2">2 — плохо</option><option value="1">1 — очень плохо</option></select></div>
        <div class="form-field"><label class="form-field__label" for="fb-message">Сообщение <span class="req-star">*</span></label><textarea class="form-field__textarea" id="fb-message" name="message" rows="5" minlength="10" required></textarea></div>
        <div class="form-field form-field_checkbox"><input class="form-field__checkbox" id="fb-privacy" name="privacy" type="checkbox" value="1" required><label class="form-field__checkbox-label" for="fb-privacy">Согласен(на) на обработку данных <span class="req-star">*</span></label></div>
        <button class="button button_theme_primary form-card__submit" type="submit">Отправить сообщение</button><p class="form-card__status" id="fb-status" role="status" aria-live="polite"></p>
      </form>
    </div>
  </div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
