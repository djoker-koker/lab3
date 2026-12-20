<?php
declare(strict_types=1);
require_once dirname(__DIR__, 2) . '/app/bootstrap.php';
require_once dirname(__DIR__, 2) . '/app/auth.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

function api_response(array $data, int $status = 200): never
{
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function api_payload(): array
{
    $type = $_SERVER['CONTENT_TYPE'] ?? '';
    if (str_contains($type, 'application/json')) {
        $decoded = json_decode(file_get_contents('php://input'), true);
        return is_array($decoded) ? $decoded : [];
    }
    if (in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['PUT', 'PATCH', 'DELETE'], true)) {
        parse_str(file_get_contents('php://input'), $data);
        return is_array($data) ? $data : [];
    }
    return $_POST;
}

function api_require_auth(): array
{
    $user = current_user();
    if (!$user) {
        api_response(['ok' => false, 'message' => 'Для этого действия необходимо войти в аккаунт.'], 401);
    }
    return $user;
}

function api_string(array $data, string $key, int $max = 5000): string
{
    return trim(substr((string)($data[$key] ?? ''), 0, $max));
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$route = trim((string)($_GET['route'] ?? ''), '/');
$data = api_payload();

try {
    if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
        verify_csrf($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ($data['_csrf'] ?? null));
    }

    if ($route === 'register' && $method === 'POST') {
        $name = api_string($data, 'username', 120);
        if ($name === '') $name = api_string($data, 'name', 120);
        $email = strtolower(api_string($data, 'email', 190));
        $password = (string)($data['password'] ?? '');
        $confirm = (string)($data['password_confirm'] ?? ($data['confirm_password'] ?? ''));
        if (mb_strlen($name) < 2) api_response(['ok'=>false,'message'=>'Укажите имя длиной не менее 2 символов.'], 422);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) api_response(['ok'=>false,'message'=>'Укажите корректный email.'], 422);
        if (strlen($password) < 8) api_response(['ok'=>false,'message'=>'Пароль должен содержать минимум 8 символов.'], 422);
        if ($password !== $confirm) api_response(['ok'=>false,'message'=>'Пароли не совпадают.'], 422);
        if (empty($data['terms'])) api_response(['ok'=>false,'message'=>'Необходимо согласиться с условиями.'], 422);
        $check = db()->prepare('SELECT id FROM users WHERE email = ? LIMIT 1');
        $check->execute([$email]);
        if ($check->fetch()) api_response(['ok'=>false,'message'=>'Пользователь с таким email уже зарегистрирован.'], 409);
        if (is_logged_in()) api_response(['ok'=>false,'message'=>'Сначала выйдите из аккаунта.'], 409);
        $stmt = db()->prepare("INSERT INTO users (name, email, password_hash, role) VALUES (?, ?, ?, 'user')");
        try { $stmt->execute([$name, $email, password_hash($password, PASSWORD_BCRYPT)]); }
        catch (PDOException $e) { if ($e->getCode() === '23000') api_response(['ok'=>false,'message'=>'Пользователь с таким email уже зарегистрирован.'], 409); throw $e; }
        db()->prepare('INSERT INTO user_actions (user_id, action, page) VALUES (?, ?, ?)')->execute([(int)db()->lastInsertId(), 'Регистрация аккаунта', '/login.php']);
        set_flash('success', 'Регистрация прошла успешно. Войдите в аккаунт с вашим паролем.');
        api_response(['ok'=>true,'message'=>'Аккаунт создан. Теперь войдите.','redirect'=>'/login.php']);
    }

    if ($route === 'login' && $method === 'POST') {
        if (is_logged_in()) api_response(['ok'=>true,'message'=>'Вы уже вошли.','redirect'=>'/profile.php']);
        $email = strtolower(api_string($data, 'email', 190));
        $password = (string)($data['password'] ?? '');
        $stmt = db()->prepare('SELECT id, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $record = $stmt->fetch();
        if (!$record || !password_verify($password, $record['password_hash'])) {
            api_response(['ok'=>false,'message'=>'Неверный email или пароль.'], 401);
        }
        $userId = (int)$record['id'];
        $update = db()->prepare('UPDATE users SET last_login = NOW() WHERE id = ?');
        $update->execute([$userId]);
        create_user_session($userId);
        db()->prepare('INSERT INTO user_actions (user_id, action, page) VALUES (?, ?, ?)')->execute([$userId, 'Вход в аккаунт', '/login.php']);
        api_response(['ok'=>true,'message'=>'Вы успешно вошли.','redirect'=>'/profile.php']);
    }

    if ($route === 'logout' && $method === 'POST') {
        if (current_user()) log_action('Выход из аккаунта', '/profile.php');
        destroy_user_session();
        api_response(['ok'=>true,'message'=>'Вы вышли из аккаунта.','redirect'=>'/index.php']);
    }

    if ($route === 'profile' && $method === 'GET') {
        $user = api_require_auth();
        api_response(['ok'=>true,'user'=>$user]);
    }

    if ($route === 'profile' && $method === 'PUT') {
        $user = api_require_auth();
        $name = api_string($data, 'name', 120);
        $email = strtolower(api_string($data, 'email', 190));
        if (mb_strlen($name) < 2) api_response(['ok'=>false,'message'=>'Имя должно содержать не менее 2 символов.'], 422);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) api_response(['ok'=>false,'message'=>'Укажите корректный email.'], 422);
        $check = db()->prepare('SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1');
        $check->execute([$email, (int)$user['id']]);
        if ($check->fetch()) api_response(['ok'=>false,'message'=>'Этот email уже используется другим аккаунтом.'], 409);
        $stmt = db()->prepare('UPDATE users SET name = ?, email = ? WHERE id = ?');
        $stmt->execute([$name, $email, (int)$user['id']]);
        log_action('Изменение профиля', '/profile.php');
        api_response(['ok'=>true,'message'=>'Данные профиля обновлены.']);
    }

    if ($route === 'profile/password' && $method === 'POST') {
        $user = api_require_auth();
        $old = (string)($data['current_password'] ?? '');
        $new = (string)($data['new_password'] ?? '');
        $confirm = (string)($data['new_password_confirm'] ?? '');
        $stmt = db()->prepare('SELECT password_hash FROM users WHERE id = ?');
        $stmt->execute([(int)$user['id']]);
        $hash = (string)$stmt->fetchColumn();
        if (!password_verify($old, $hash)) api_response(['ok'=>false,'message'=>'Текущий пароль указан неверно.'], 422);
        if (strlen($new) < 8) api_response(['ok'=>false,'message'=>'Новый пароль должен содержать минимум 8 символов.'], 422);
        if ($new !== $confirm) api_response(['ok'=>false,'message'=>'Новые пароли не совпадают.'], 422);
        $update = db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $update->execute([password_hash($new, PASSWORD_DEFAULT), (int)$user['id']]);
        log_action('Смена пароля', '/profile.php');
        api_response(['ok'=>true,'message'=>'Пароль успешно изменён.']);
    }

    if ($route === 'feedback' && $method === 'POST') {
        $user = current_user();
        $name = $user['name'] ?? api_string($data, 'name', 120);
        $email = $user['email'] ?? strtolower(api_string($data, 'email', 190));
        $subject = api_string($data, 'subject', 80);
        $message = api_string($data, 'message', 4000);
        $rating = isset($data['rating']) && $data['rating'] !== '' ? (int)$data['rating'] : null;
        if (empty($data['privacy'])) api_response(['ok'=>false,'message'=>'Необходимо согласиться на обработку данных.'], 422);
        if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) api_response(['ok'=>false,'message'=>'Укажите имя и корректный email.'], 422);
        if (!in_array($subject, ['tour','booking','support','review'], true)) api_response(['ok'=>false,'message'=>'Выберите тему обращения.'], 422);
        if (mb_strlen($message) < 10) api_response(['ok'=>false,'message'=>'Сообщение должно содержать не менее 10 символов.'], 422);
        if ($rating !== null && ($rating < 1 || $rating > 5)) api_response(['ok'=>false,'message'=>'Оценка должна быть от 1 до 5.'], 422);
        $stmt = db()->prepare('INSERT INTO feedback (user_id, name, email, subject, message, rating) VALUES (?, ?, ?, ?, ?, ?)');
        $stmt->execute([$user['id'] ?? null, $name, $email, $subject, $message, $rating]);
        if ($user) log_action('Отправка обращения / отзыва', '/contacts.php');
        api_response(['ok'=>true,'message'=>'Спасибо! Ваше сообщение сохранено, мы свяжемся с вами.']);
    }

    if ($route === 'feedback' && $method === 'GET') {
        $user = api_require_auth();
        $stmt = db()->prepare('SELECT id, subject, message, rating, status, created_at FROM feedback WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
        $stmt->execute([(int)$user['id']]);
        api_response(['ok'=>true,'items'=>$stmt->fetchAll()]);
    }

    if ($route === 'reviews' && $method === 'POST') {
        $user = api_require_auth();
        $id = (int)($data['product_id'] ?? 0);
        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);
        $message = trim((string)($data['message'] ?? ''));
        if (!$rating || $rating < 1 || $rating > 5 || mb_strlen($message) < 10 || mb_strlen($message) > 4000) api_response(['ok'=>false,'message'=>'Укажите оценку от 1 до 5 и текст от 10 до 4000 символов.'], 422);
        $check = db()->prepare('SELECT id FROM products WHERE id=? AND available=1');
        $check->execute([$id]);
        if (!$check->fetch()) api_response(['ok'=>false,'message'=>'Тур не найден.'], 404);
        db()->prepare('INSERT INTO product_reviews (product_id,user_id,rating,message) VALUES (?,?,?,?)')->execute([$id,$user['id'],$rating,$message]);
        log_action('Отзыв о туре #' . $id, '/tour.php?id=' . $id);
        api_response(['ok'=>true,'message'=>'Отзыв опубликован.','redirect'=>'/tour.php?id='.$id.'&posted='.db()->lastInsertId().'#reviews']);
    }

    if ($route === 'search' && $method === 'GET') {
        $query = trim((string)($_GET['q'] ?? ''));
        if (mb_strlen($query) < 2) api_response(['ok'=>true,'items'=>[],'message'=>'Введите минимум 2 символа.']);
        $_SESSION['search_history'] = array_slice(array_values(array_unique(array_merge($_SESSION['search_history'] ?? [], [$query]))), -10);
        $like = '%' . $query . '%';
        $stmt = db()->prepare(
            'SELECT p.id, p.name, p.short_description, p.price, p.image, p.stock, c.name AS category_name
             FROM products p JOIN categories c ON c.id=p.category_id
             WHERE p.available=1 AND (p.name LIKE ? OR p.short_description LIKE ? OR p.description LIKE ? OR c.name LIKE ?)
             ORDER BY p.name LIMIT 30'
        );
        $stmt->execute([$like,$like,$like,$like]);
        api_response(['ok'=>true,'items'=>$stmt->fetchAll()]);
    }

    if ($route === 'actions' && $method === 'GET') {
        $user = api_require_auth();
        $stmt = db()->prepare('SELECT action, page, created_at FROM user_actions WHERE user_id = ? ORDER BY created_at DESC LIMIT 20');
        $stmt->execute([(int)$user['id']]);
        api_response(['ok'=>true,'items'=>$stmt->fetchAll()]);
    }

    if ($route === 'cart' && $method === 'GET') {
        api_response(['ok'=>true,'items'=>cart_items()]);
    }

    if (in_array($route, ['cart/add','cart/set'], true) && $method === 'POST') {
        $id = (int)($data['product_id'] ?? 0);
        $qty = filter_var($data['quantity'] ?? 1, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1,'max_range'=>65535]]);
        if ($qty === false) api_response(['ok'=>false,'message'=>'Укажите целое положительное количество мест.'], 422);
        $pdo = db(); $user = current_user();
        $pdo->beginTransaction();
        if ($user) {
            $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$user['id']]);
        }
        $stmt = $pdo->prepare('SELECT stock, available FROM products WHERE id=? FOR UPDATE');
        $stmt->execute([$id]); $product = $stmt->fetch();
        if (!$product || !$product['available']) { $pdo->rollBack(); api_response(['ok'=>false,'message'=>'Этот тур сейчас недоступен.'], 409); }
        $old = (int)($_SESSION['cart'][$id] ?? 0);
        if ($user) {
            $stmt = $pdo->prepare('SELECT quantity FROM cart_items WHERE user_id=? AND product_id=?');
            $stmt->execute([$user['id'],$id]); $old = (int)$stmt->fetchColumn();
        }
        $new = $route === 'cart/add' ? $old + $qty : $qty;
        if ($new > min(65535,(int)$product['stock'])) {
            $pdo->rollBack(); api_response(['ok'=>false,'message'=>'Недостаточно мест. В наличии: '.$product['stock'].', запрошено: '.$new.'.'], 409);
        }
        if ($user) $pdo->prepare('INSERT INTO cart_items (user_id, product_id, quantity) VALUES (?,?,?) ON DUPLICATE KEY UPDATE quantity=VALUES(quantity)')->execute([$user['id'],$id,$new]);
        $pdo->commit(); $_SESSION['cart'][$id] = $new;
        api_response(['ok'=>true,'message'=>$route==='cart/add'?'Тур добавлен в корзину.':'Количество обновлено.','count'=>cart_count()]);
    }

    if ($route === 'cart/remove' && $method === 'POST') {
        $id = (int)($data['product_id'] ?? 0);
        if ($user = current_user()) {
            $pdo = db(); $pdo->beginTransaction();
            $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$user['id']]);
            $pdo->prepare('DELETE FROM cart_items WHERE user_id=? AND product_id=?')->execute([$user['id'],$id]);
            $pdo->commit();
        }
        unset($_SESSION['cart'][$id]);
        api_response(['ok'=>true,'message'=>'Позиция удалена.','count'=>cart_count()]);
    }

    // Server state is authoritative. Never restore stale localStorage over an empty cart.
    if ($route === 'cart/sync' && $method === 'POST') {
        api_response(['ok'=>true,'items'=>cart_items(),'count'=>cart_count()]);
    }

    if ($route === 'cart/checkout' && $method === 'POST') {
        $user = api_require_auth(); $pdo = db(); $pdo->beginTransaction();
        $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE')->execute([$user['id']]);
        $stmt = $pdo->prepare('SELECT product_id, quantity FROM cart_items WHERE user_id=? ORDER BY product_id');
        $stmt->execute([$user['id']]); $cart = $stmt->fetchAll();
        if (!$cart) { $pdo->rollBack(); api_response(['ok'=>false,'message'=>'Корзина пуста.'], 422); }
        $items = []; $total = 0;
        $lock = $pdo->prepare('SELECT id,name,price,stock,available FROM products WHERE id=? FOR UPDATE');
        foreach ($cart as $row) {
            $lock->execute([$row['product_id']]); $item = $lock->fetch();
            if (!$item || !$item['available'] || (int)$row['quantity'] > (int)$item['stock']) {
                $pdo->rollBack(); api_response(['ok'=>false,'message'=>'Недостаточно мест для тура «'.($item['name'] ?? 'Недоступный тур').'». Доступно: '.($item['stock'] ?? 0).'. Измените корзину.'], 409);
            }
            $item['quantity'] = (int)$row['quantity']; $items[] = $item;
            $total += (int)round((float)$item['price']*100)*$item['quantity'];
        }
        $pdo->prepare('INSERT INTO orders (user_id,total_amount) VALUES (?,?)')->execute([$user['id'],$total/100]);
        $orderId = (int)$pdo->lastInsertId();
        $insert = $pdo->prepare('INSERT INTO order_items (order_id,product_id,product_name,quantity,unit_price) VALUES (?,?,?,?,?)');
        $decrement = $pdo->prepare('UPDATE products SET stock=stock-? WHERE id=? AND stock>=?');
        foreach ($items as $item) {
            $decrement->execute([$item['quantity'],$item['id'],$item['quantity']]);
            if ($decrement->rowCount() !== 1) throw new RuntimeException('Stock changed');
            $insert->execute([$orderId,$item['id'],$item['name'],$item['quantity'],$item['price']]);
        }
        $pdo->prepare('DELETE FROM cart_items WHERE user_id=?')->execute([$user['id']]);
        $pdo->prepare('INSERT INTO user_actions (user_id,action,page) VALUES (?,?,?)')->execute([$user['id'],'Оформление заказа №'.$orderId,'/cart.php']);
        $pdo->commit(); $_SESSION['cart'] = [];
        api_response(['ok'=>true,'message'=>'Заказ оформлен. Свободные места списаны. Номер: #'.$orderId,'redirect'=>'/profile.php']);
    }

    if ($route === 'subscribe' && $method === 'POST') {
        $email = strtolower(api_string($data, 'email', 190));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) api_response(['ok'=>false,'message'=>'Укажите корректный email.'], 422);
        $stmt = db()->prepare('INSERT INTO newsletter_subscriptions (email) VALUES (?) ON DUPLICATE KEY UPDATE email = VALUES(email)');
        $stmt->execute([$email]);
        api_response(['ok'=>true,'message'=>'Вы подписались на новости Nexcent Travel.']);
    }

    api_response(['ok'=>false,'message'=>'API-маршрут не найден.'], 404);
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) $pdo->rollBack();
    error_log((string)$exception);
    api_response(['ok'=>false,'message'=>'Не удалось выполнить запрос. Проверьте данные и попробуйте ещё раз.'], 500);
}
