<?php
declare(strict_types=1);

function create_user_session(int $userId): void
{
    if (!empty($_SESSION['session_db_token'])) {
        db()->prepare('DELETE FROM user_sessions WHERE session_token = ?')->execute([$_SESSION['session_db_token']]);
    }
    session_regenerate_id(true);
    $_SESSION['user_id'] = $userId;
    $token = hash('sha256', session_id());
    $_SESSION['session_db_token'] = $token;
    $stmt = db()->prepare(
        'INSERT INTO user_sessions (user_id, session_token, ip_address, user_agent, expires_at)
         VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 DAY))'
    );
    $stmt->execute([
        $userId,
        $token,
        substr($_SERVER['REMOTE_ADDR'] ?? '', 0, 45),
        substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500),
    ]);

    // Переносим гостевую корзину в аккаунт после входа.
    $pdo = db(); $pdo->beginTransaction();
    try {
        $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$userId]);
        $guestCart = $_SESSION['cart'] ?? []; ksort($guestCart);
        foreach ($guestCart as $productId => $quantity) {
            $stmt = $pdo->prepare('SELECT stock,available FROM products WHERE id=? FOR UPDATE');
            $stmt->execute([(int)$productId]); $product = $stmt->fetch();
            if (!$product || !$product['available']) continue;
            $stmt = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id=? AND product_id=?');
            $stmt->execute([$userId,(int)$productId]); $old = (int)$stmt->fetchColumn();
            $qty = min((int)$quantity, max(0, min(65535,(int)$product['stock'])-$old));
            if ($qty < (int)$quantity) set_flash('error','Часть гостевой корзины не перенесена: недостаточно свободных мест.');
            if ($qty > 0) $pdo->prepare('INSERT INTO cart_items (user_id,product_id,quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity=quantity+VALUES(quantity)')->execute([$userId,(int)$productId,$qty]);
        }
        $pdo->commit();
    } catch (Throwable $e) { if ($pdo->inTransaction()) $pdo->rollBack(); throw $e; }
    $savedCart = db()->prepare('SELECT product_id, quantity FROM cart_items WHERE user_id = ?');
    $savedCart->execute([$userId]);
    $_SESSION['cart'] = [];
    foreach ($savedCart->fetchAll() as $cartRow) {
        $_SESSION['cart'][(int)$cartRow['product_id']] = (int)$cartRow['quantity'];
    }
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

function destroy_user_session(): void
{
    if (!empty($_SESSION['session_db_token'])) {
        $stmt = db()->prepare('DELETE FROM user_sessions WHERE session_token = ?');
        $stmt->execute([$_SESSION['session_db_token']]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}
