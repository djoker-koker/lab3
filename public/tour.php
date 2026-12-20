<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.id=? AND p.available=1 LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch();
if (!$product) { http_response_code(404); $pageTitle = 'Тур не найден'; }
else {
    $pageTitle = $product['name'] . ' — Nexcent Travel';
    $_SESSION['last_viewed'] = array_values(array_filter($_SESSION['last_viewed'] ?? [], static fn($viewedId) => (int)$viewedId !== $id));
    $_SESSION['last_viewed'][] = $id;
    $_SESSION['last_viewed'] = array_slice($_SESSION['last_viewed'], -5);
    log_action('Просмотр тура: ' . $product['name'], '/tour.php?id=' . $id);
}
$activePage = 'tours';
$properties = [];
if ($product) { $p = db()->prepare('SELECT property_name, property_value FROM product_properties WHERE product_id=? ORDER BY id'); $p->execute([$id]); $properties = $p->fetchAll(); }
$reviews = [];
if ($product) {
    $r = db()->prepare('SELECT r.*,u.name AS author FROM product_reviews r JOIN users u ON u.id=r.user_id WHERE r.product_id=? ORDER BY r.created_at DESC,r.id DESC');
    $r->execute([$id]); $reviews = $r->fetchAll();
}
include __DIR__ . '/includes/header.php';
?>
<main class="main">
<?php if (!$product): ?>
  <section class="section"><div class="container empty-state"><h1>Тур не найден</h1><p>Возможно, он был удалён или временно недоступен.</p><a class="button button_theme_primary" href="/tours.php">Вернуться в каталог</a></div></section>
<?php else: ?>
  <section class="section section_surface_silver"><div class="container"><p class="eyebrow"><?= e($product['category_name']) ?></p><h1 class="section__title"><?= e($product['name']) ?></h1><p class="section__subtitle"><?= e($product['short_description']) ?></p></div></section>
  <section class="section"><div class="container split-block tour-detail">
    <div class="split-block__media"><img class="split-block__image tour-detail__image" src="/<?= e($product['image']) ?>" alt="<?= e($product['name']) ?>"></div>
    <div class="split-block__content"><p class="eyebrow">NEXCENT TRAVEL</p><h2 class="section__title">О маршруте</h2><p class="split-block__text"><?= nl2br(e($product['description'])) ?></p>
      <?php if ($properties): ?><dl class="property-list"><?php foreach ($properties as $property): ?><div><dt><?= e($property['property_name']) ?></dt><dd><?= e($property['property_value']) ?></dd></div><?php endforeach; ?></dl><?php endif; ?>
      <p class="tour-card__price tour-detail__price"><?= money($product['price']) ?> <span>/ чел.</span></p>
      <p class="stock-info">Свободных мест: <strong><?= (int)$product['stock'] ?></strong></p>
      <label class="quantity-label" for="tour-quantity">Количество мест</label><input id="tour-quantity" class="form-field__input quantity-input" type="number" min="1" max="65535" step="1" value="1" data-add-quantity>
      <button class="button button_theme_primary" type="button" data-add-cart="<?= (int)$product['id'] ?>">Добавить в корзину</button><p class="inline-status" data-product-status="<?= (int)$product['id'] ?>" aria-live="polite"></p>
    </div>
  </div></section>
  <section class="section section_surface_silver" id="reviews"><div class="container">
    <h2 class="section__title">Отзывы о туре (<?= count($reviews) ?>)</h2>
    <?php if ($reviews): ?><div class="history-list review-list"><?php foreach ($reviews as $review): ?><article class="history-card"><div class="history-card__top"><strong><?= e($review['author']) ?></strong><span class="review-rating"><?= (int)$review['rating'] ?>/5 ★</span></div><p><?= nl2br(e($review['message'])) ?></p><small><?= e(date('d.m.Y H:i',strtotime($review['created_at']))) ?></small></article><?php endforeach; ?></div><?php else: ?><p class="form-hint">Пока отзывов нет. Оставьте первый!</p><?php endif; ?>
    <?php if (is_logged_in()): ?><form class="form-card review-form" action="/api/reviews" method="post" data-api-form="reviews" data-status-target="review-status"><h3 class="form-card__title">Оставить отзыв</h3><input type="hidden" name="product_id" value="<?= $id ?>"><div class="form-field"><label class="form-field__label" for="review-rating">Оценка</label><select class="form-field__select" id="review-rating" name="rating" required><option value="">Выберите оценку</option><?php for ($i=5;$i>=1;$i--): ?><option value="<?= $i ?>"><?= $i ?> / 5</option><?php endfor; ?></select></div><div class="form-field"><label class="form-field__label" for="review-message">Ваш отзыв</label><textarea class="form-field__textarea" id="review-message" name="message" minlength="10" maxlength="4000" rows="4" required></textarea></div><button class="button button_theme_primary" type="submit">Опубликовать отзыв</button><p class="form-card__status" id="review-status" role="status" aria-live="polite"></p></form><?php else: ?><p><a class="text-link" href="/login.php">Войдите</a>, чтобы оставить отзыв.</p><?php endif; ?>
  </div></section>
<?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
