<?php
declare(strict_types=1);

function e(mixed $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function verify_csrf(?string $token = null): void
{
    $token ??= $_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($_POST['_csrf'] ?? '');
    if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(419);
        if (str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'message' => 'Срок действия формы истёк. Обновите страницу и попробуйте ещё раз.'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        exit('Ошибка проверки безопасности формы. Обновите страницу.');
    }
}

function set_flash(string $type, string $message): void
{
    $_SESSION['_flash'] = ['type' => $type, 'message' => $message];
}

function take_flash(): ?array
{
    $flash = $_SESSION['_flash'] ?? null;
    unset($_SESSION['_flash']);
    return $flash;
}

function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    $stmt = db()->prepare('SELECT id, name, email, role, created_at, last_login FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([(int)$id]);
    $user = $stmt->fetch() ?: null;
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        set_flash('error', 'Для доступа к личному кабинету сначала войдите в аккаунт.');
        redirect('/login.php');
    }
}

function require_admin(): void
{
    $user = current_user();
    if (!$user) {
        set_flash('error', 'Войдите под учётной записью администратора.');
        redirect('/login.php');
    }
    if (($user['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo 'Доступ разрешён только администратору.';
        exit;
    }
}

function log_action(string $action, ?string $page = null): void
{
    $user = current_user();
    if (!$user) {
        return;
    }
    $stmt = db()->prepare('INSERT INTO user_actions (user_id, action, page) VALUES (?, ?, ?)');
    $stmt->execute([(int)$user['id'], mb_substr($action, 0, 160), $page ?? ($_SERVER['REQUEST_URI'] ?? null)]);
}

function money(mixed $value): string
{
    return number_format((float)$value, 0, ',', ' ') . ' ₽';
}

function cart_items(): array
{
    if ($user = current_user()) {
        $stmt = db()->prepare(
            'SELECT ci.product_id, ci.quantity, p.name, p.price, p.image, p.available, p.stock
             FROM cart_items ci JOIN products p ON p.id = ci.product_id
             WHERE ci.user_id = ? ORDER BY ci.created_at DESC'
        );
        $stmt->execute([(int)$user['id']]);
        return $stmt->fetchAll();
    }

    $cart = $_SESSION['cart'] ?? [];
    if (!$cart) {
        return [];
    }
    $ids = array_values(array_filter(array_map('intval', array_keys($cart))));
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id AS product_id, name, price, image, available, stock FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);
    $products = $stmt->fetchAll();
    foreach ($products as &$product) {
        $product['quantity'] = max(1, (int)($cart[$product['product_id']] ?? 1));
    }
    return $products;
}

function cart_count(): int
{
    if ($user = current_user()) {
        $stmt = db()->prepare('SELECT COALESCE(SUM(quantity), 0) FROM cart_items WHERE user_id = ?');
        $stmt->execute([(int)$user['id']]);
        return (int)$stmt->fetchColumn();
    }
    return array_sum(array_map('intval', $_SESSION['cart'] ?? []));
}

function cart_total(array $items): float
{
    $total = 0.0;
    foreach ($items as $item) {
        $total += (float)$item['price'] * (int)$item['quantity'];
    }
    return $total;
}

function product_card(array $product): void
{
    ?>
    <article class="tour-card">
      <a class="tour-card__image-link" href="tour.php?id=<?= (int)$product['id'] ?>">
        <img class="tour-card__image" src="<?= e($product['image'] ?: 'assets/images/tour-city-1.jpg') ?>" alt="<?= e($product['name']) ?>" loading="lazy">
      </a>
      <p class="tour-card__category"><?= e($product['category_name'] ?? '') ?></p>
      <h3 class="tour-card__title"><a href="tour.php?id=<?= (int)$product['id'] ?>"><?= e($product['name']) ?></a></h3>
      <p class="tour-card__text"><?= e($product['short_description']) ?></p>
      <p class="tour-card__price"><?= money($product['price']) ?> <span>/ чел.</span></p>
      <p class="stock-info">Свободных мест: <strong><?= (int)$product['stock'] ?></strong></p>
      <div class="tour-card__actions">
        <a class="button button_theme_secondary" href="tour.php?id=<?= (int)$product['id'] ?>">Подробнее</a>
        <button class="button button_theme_primary" type="button" data-add-cart="<?= (int)$product['id'] ?>">В корзину</button>
      </div>
      <p class="inline-status" data-product-status="<?= (int)$product['id'] ?>" aria-live="polite"></p>
    </article>
    <?php
}
