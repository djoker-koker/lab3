<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$activePage = '';
$pageTitle = 'Корзина — Nexcent Travel';
$items = cart_items();
$total = cart_total($items);
include __DIR__ . '/includes/header.php';
?>
<main class="main">
  <section class="section section_surface_silver"><div class="container"><p class="eyebrow">ВАШ ВЫБОР</p><h1 class="section__title">Корзина</h1><p class="section__subtitle">Здесь собраны путешествия, которые вы выбрали.</p></div></section>
  <section class="section"><div class="container">
    <?php if (!$items): ?>
      <div class="empty-state"><h2>Корзина пока пуста</h2><p>Загляните в каталог и добавьте понравившиеся маршруты.</p><a class="button button_theme_primary" href="/tours.php">Перейти к турам</a></div>
    <?php else: ?>
      <div class="cart-layout"><div class="cart-items">
        <?php foreach ($items as $item): ?>
          <article class="cart-item"><img src="/<?= e($item['image']) ?>" alt="<?= e($item['name']) ?>"><div class="cart-item__info"><h2><?= e($item['name']) ?></h2><p><?= money($item['price']) ?> за человека</p><p>Свободных мест: <?= (int)$item['stock'] ?><?= !$item['available'] ? ' · Тур недоступен' : '' ?></p><label class="quantity-label">Количество: <input class="form-field__input quantity-input" type="number" min="1" max="65535" step="1" value="<?= (int)$item['quantity'] ?>" data-cart-quantity="<?= (int)$item['product_id'] ?>"></label><button class="button button_theme_secondary button_size_s" type="button" data-set-cart="<?= (int)$item['product_id'] ?>">Изменить</button><p class="inline-status" data-cart-status="<?= (int)$item['product_id'] ?>" aria-live="polite"><?php if ((int)$item['quantity'] > (int)$item['stock']): ?>Недостаточно мест. Уменьшите количество.<?php endif; ?></p></div><strong class="cart-item__sum"><?= money((float)$item['price'] * (int)$item['quantity']) ?></strong><button class="remove-button" type="button" data-remove-cart="<?= (int)$item['product_id'] ?>" aria-label="Удалить <?= e($item['name']) ?>">×</button></article>
        <?php endforeach; ?>
      </div><aside class="cart-summary"><h2>Итого</h2><p class="cart-summary__total"><?= money($total) ?></p><p class="form-hint">При оформлении заказа выбранные места списываются из наличия. Оплата в учебном проекте не проводится.</p>
        <?php if (is_logged_in()): ?><button class="button button_theme_primary cart-summary__button" type="button" data-checkout>Оформить заказ</button><?php else: ?><a class="button button_theme_primary cart-summary__button" href="/login.php">Войдите, чтобы оформить заявку</a><?php endif; ?>
        <p class="form-card__status" data-checkout-status role="status" aria-live="polite"></p><a class="text-link" href="/tours.php">Продолжить выбор →</a>
      </aside></div>
    <?php endif; ?>
  </div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
