<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';
require_login();
$user = current_user();
log_action('Просмотр личного кабинета', '/profile.php');
$feedbackStmt = db()->prepare('SELECT subject, message, rating, status, created_at FROM feedback WHERE user_id=? ORDER BY created_at DESC');
$feedbackStmt->execute([(int)$user['id']]);
$feedbackItems = $feedbackStmt->fetchAll();
$reviewStmt = db()->prepare('SELECT r.*,p.name AS product_name,u.name AS author FROM product_reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id ' . (is_admin() ? '' : 'WHERE r.user_id=? ') . 'ORDER BY r.created_at DESC,r.id DESC');
$reviewStmt->execute(is_admin() ? [] : [(int)$user['id']]);
$reviews = $reviewStmt->fetchAll();
$actionsStmt = db()->prepare('SELECT action, page, created_at FROM user_actions WHERE user_id=? ORDER BY created_at DESC LIMIT 12');
$actionsStmt->execute([(int)$user['id']]);
$actions = $actionsStmt->fetchAll();
$ordersStmt = db()->prepare('SELECT id, status, total_amount, created_at FROM orders WHERE user_id=? ORDER BY created_at DESC LIMIT 10');
$ordersStmt->execute([(int)$user['id']]);
$orders = $ordersStmt->fetchAll();
$recentIds = array_values(array_filter(array_map('intval', $_SESSION['last_viewed'] ?? [])));
$recentProducts = [];
if ($recentIds) {
    $placeholders = implode(',', array_fill(0, count($recentIds), '?'));
    $recentStmt = db()->prepare("SELECT id, name FROM products WHERE id IN ($placeholders)");
    $recentStmt->execute($recentIds);
    $recentProducts = $recentStmt->fetchAll();
    usort($recentProducts, static fn($a, $b) => array_search((int)$a['id'], $recentIds, true) <=> array_search((int)$b['id'], $recentIds, true));
}
$searchHistory = $_SESSION['search_history'] ?? [];
$pageTitle = 'Личный кабинет — Nexcent Travel';
include __DIR__ . '/includes/header.php';
?>
<main class="main">
  <section class="section section_surface_silver"><div class="container profile-heading"><div><p class="eyebrow">ЛИЧНЫЙ КАБИНЕТ</p><h1 class="section__title">Здравствуйте, <?= e($user['name']) ?>!</h1><p class="section__subtitle">Управляйте профилем, заявками и историей активности.</p></div><form action="/api/logout" method="post" data-api-form="logout" data-status-target="logout-status"><button class="button button_theme_secondary" type="submit">Выйти</button><p id="logout-status" class="form-card__status" role="status"></p></form></div></section>
  <section class="section"><div class="container profile-grid">
    <form class="form-card" action="/api/profile" method="post" data-api-form="profile" data-method="PUT" data-status-target="profile-status"><h2 class="form-card__title">Мои данные</h2><div class="form-field"><label class="form-field__label" for="profile-name">Имя</label><input class="form-field__input" id="profile-name" name="name" value="<?= e($user['name']) ?>" minlength="2" required></div><div class="form-field"><label class="form-field__label" for="profile-email">Email</label><input class="form-field__input" id="profile-email" name="email" type="email" value="<?= e($user['email']) ?>" required></div><button class="button button_theme_primary" type="submit">Сохранить профиль</button><p class="form-card__status" id="profile-status" role="status" aria-live="polite"></p></form>
    <form class="form-card" action="/api/profile/password" method="post" data-api-form="profile/password" data-status-target="password-status"><h2 class="form-card__title">Смена пароля</h2><div class="form-field"><label class="form-field__label" for="current-password">Текущий пароль</label><input class="form-field__input" id="current-password" name="current_password" type="password" autocomplete="current-password" required></div><div class="form-field"><label class="form-field__label" for="new-password">Новый пароль</label><input class="form-field__input" id="new-password" name="new_password" type="password" minlength="8" autocomplete="new-password" required></div><div class="form-field"><label class="form-field__label" for="new-password-confirm">Повторите новый пароль</label><input class="form-field__input" id="new-password-confirm" name="new_password_confirm" type="password" minlength="8" autocomplete="new-password" required></div><button class="button button_theme_primary" type="submit">Изменить пароль</button><p class="form-card__status" id="password-status" role="status" aria-live="polite"></p></form>
  </div></section>
  <section class="section section_surface_silver"><div class="container"><div class="section__head section__head_between"><div><h2 class="section__title">Мои заказы</h2><p class="section__subtitle">История оформленных заявок.</p></div><a class="button button_theme_secondary" href="/cart.php">Открыть корзину</a></div>
    <?php if ($orders): ?><div class="table-wrap"><table class="schedule-table"><thead><tr><th scope="col">Заказ</th><th scope="col">Дата</th><th scope="col">Сумма</th><th scope="col">Статус</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><th scope="row">#<?= (int)$order['id'] ?></th><td><?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></td><td><?= money($order['total_amount']) ?></td><td><span class="status-pill status-pill_<?= e($order['status']) ?>"><?= e(['new'=>'Новая','confirmed'=>'Подтверждена','completed'=>'Завершена','cancelled'=>'Отменена'][$order['status']] ?? $order['status']) ?></span></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="empty-state empty-state_compact">Пока нет оформленных заявок. <a href="/tours.php">Выберите путешествие</a>.</p><?php endif; ?>
  </div></section>
  <section class="section section_surface_silver"><div class="container profile-grid">
    <div><h2 class="section__title">Последние просмотренные туры</h2><?php if ($recentProducts): ?><ul class="recent-list"><?php foreach ($recentProducts as $recent): ?><li><a href="/tour.php?id=<?= (int)$recent['id'] ?>"><?= e($recent['name']) ?></a></li><?php endforeach; ?></ul><?php else: ?><p class="form-hint">Просмотренные туры появятся здесь.</p><?php endif; ?></div>
    <div><h2 class="section__title">История поиска в текущей сессии</h2><?php if ($searchHistory): ?><ul class="recent-list"><?php foreach (array_reverse($searchHistory) as $term): ?><li><a href="/tours.php?q=<?= rawurlencode($term) ?>"><?= e($term) ?></a></li><?php endforeach; ?></ul><?php else: ?><p class="form-hint">История поиска пока пуста.</p><?php endif; ?></div>
  </div></section>
  <section class="section"><div class="container profile-grid">
    <div><h2 class="section__title">Мои обращения и отзывы</h2><?php if ($feedbackItems): ?><div class="history-list"><?php foreach ($feedbackItems as $item): ?><article class="history-card"><div class="history-card__top"><strong><?= e(['tour'=>'Подбор тура','booking'=>'Бронирование','support'=>'Поддержка','review'=>'Отзыв'][$item['subject']] ?? $item['subject']) ?></strong><span class="status-pill status-pill_<?= e($item['status']) ?>"><?= e(['new'=>'Новое','in_progress'=>'В работе','resolved'=>'Решено'][$item['status']] ?? $item['status']) ?></span></div><p><?= e($item['message']) ?></p><small><?= e(date('d.m.Y H:i', strtotime($item['created_at']))) ?><?= $item['rating'] ? ' · Оценка: ' . (int)$item['rating'] . '/5' : '' ?></small></article><?php endforeach; ?></div><?php else: ?><p class="form-hint">Вы пока не отправляли обращений.</p><?php endif; ?><a class="text-link" href="/contacts.php#feedback-form">Написать нам →</a></div>
    <div><h2 class="section__title">История действий</h2><?php if ($actions): ?><div class="history-list"><?php foreach ($actions as $action): ?><article class="history-card history-card_compact"><strong><?= e($action['action']) ?></strong><small><?= e(date('d.m.Y H:i', strtotime($action['created_at']))) ?></small></article><?php endforeach; ?></div><?php else: ?><p class="form-hint">История пока пуста.</p><?php endif; ?></div>
  </div></section>
  <section class="section"><div class="container"><h2 class="section__title"><?= is_admin() ? 'Отзывы всех пользователей о турах' : 'Мои отзывы о турах' ?> (<?= count($reviews) ?>)</h2><?php if (!$reviews): ?><p class="form-hint">Пока отзывов нет.</p><?php else: ?><div class="history-list review-list"><?php foreach ($reviews as $review): ?><article class="history-card"><div class="history-card__top"><a class="text-link" href="/tour.php?id=<?= (int)$review['product_id'] ?>#reviews"><?= e($review['product_name']) ?></a><span class="review-rating"><?= (int)$review['rating'] ?>/5 ★</span></div><?php if (is_admin()): ?><small>Автор: <?= e($review['author']) ?></small><?php endif; ?><p><?= nl2br(e($review['message'])) ?></p><small><?= e(date('d.m.Y H:i',strtotime($review['created_at']))) ?></small><?php if (is_admin()): ?><form method="post" action="/admin.php" onsubmit="return confirm('Удалить отзыв?')"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_review"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><input type="hidden" name="return_profile" value="1"><button class="link-danger" type="submit">Удалить отзыв</button></form><?php endif; ?></article><?php endforeach; ?></div><?php endif; ?></div></section>
  <?php if (is_admin()): ?><section class="section section_surface_silver"><div class="container"><a class="button button_theme_primary" href="/admin.php">Открыть панель администратора</a></div></section><?php endif; ?>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
