<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
require_once dirname(__DIR__) . '/app/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string)($_POST['action'] ?? '');
    try {
        if ($action === 'save_product') {
            $id = (int)($_POST['id'] ?? 0);
            $name = trim((string)($_POST['name'] ?? ''));
            $alias = trim((string)($_POST['alias'] ?? ''));
            $short = trim((string)($_POST['short_description'] ?? ''));
            $description = trim((string)($_POST['description'] ?? ''));
            $price = (float)($_POST['price'] ?? 0);
            $categoryId = (int)($_POST['category_id'] ?? 0);
            $image = trim((string)($_POST['image'] ?? ''));
            $available = isset($_POST['available']) ? 1 : 0;
            $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>0,'max_range'=>65535]]);
            if ($stock === false) throw new RuntimeException('Количество мест должно быть целым числом от 0 до 65535.');
            if ($name === '' || $alias === '' || $short === '' || $description === '' || $price <= 0 || $categoryId <= 0) {
                throw new RuntimeException('Заполните обязательные поля товара.');
            }
            if ($image === '') $image = 'assets/images/tour-city-1.jpg';
            if ($id > 0) {
                $stmt = db()->prepare('UPDATE products SET name=?, alias=?, short_description=?, description=?, price=?, category_id=?, image=?, available=?, stock=?, meta_title=?, meta_description=?, meta_keywords=? WHERE id=?');
                $stmt->execute([$name,$alias,$short,$description,$price,$categoryId,$image,$available,$stock,trim((string)($_POST['meta_title'] ?? $name)),trim((string)($_POST['meta_description'] ?? $short)),trim((string)($_POST['meta_keywords'] ?? 'тур, путешествие')),$id]);
                db()->prepare('DELETE FROM product_images WHERE product_id=?')->execute([$id]);
                db()->prepare('INSERT INTO product_images (product_id, image, title) VALUES (?, ?, ?)')->execute([$id,$image,$name]);
                log_action('Редактирование товара #' . $id, '/admin.php');
                set_flash('success', 'Товар обновлён.');
            } else {
                $stmt = db()->prepare('INSERT INTO products (manufacturer_id, category_id, name, alias, short_description, description, price, image, available, stock, meta_title, meta_description, meta_keywords) VALUES (1,?,?,?,?,?,?,?,?,?,?,?,?)');
                $stmt->execute([$categoryId,$name,$alias,$short,$description,$price,$image,$available,$stock,trim((string)($_POST['meta_title'] ?? $name)),trim((string)($_POST['meta_description'] ?? $short)),trim((string)($_POST['meta_keywords'] ?? 'тур, путешествие'))]);
                $newId = (int)db()->lastInsertId();
                db()->prepare('INSERT INTO product_images (product_id, image, title) VALUES (?, ?, ?)')->execute([$newId,$image,$name]);
                db()->prepare('INSERT INTO product_properties (product_id, property_name, property_value) VALUES (?, ?, ?)')->execute([$newId,'Организатор','Nexcent Travel']);
                log_action('Добавление товара #' . $newId, '/admin.php');
                set_flash('success', 'Новый тур добавлен в каталог.');
            }
        } elseif ($action === 'delete_product') {
            $id = (int)($_POST['id'] ?? 0);
            db()->prepare('DELETE FROM products WHERE id=?')->execute([$id]);
            log_action('Удаление товара #' . $id, '/admin.php');
            set_flash('success', 'Товар удалён.');
        } elseif ($action === 'delete_review' || $action === 'delete_feedback') {
            $id = (int)($_POST['id'] ?? 0);
            $table = $action === 'delete_review' ? 'product_reviews' : 'feedback';
            db()->prepare("DELETE FROM $table WHERE id=?")->execute([$id]);
            log_action('Удаление отзыва / обращения #' . $id, '/admin.php');
            set_flash('success','Запись удалена.');
        } elseif ($action === 'feedback_status') {
            $id = (int)($_POST['id'] ?? 0);
            $status = (string)($_POST['status'] ?? 'new');
            if (!in_array($status, ['new','in_progress','resolved'], true)) throw new RuntimeException('Некорректный статус обращения.');
            db()->prepare('UPDATE feedback SET status=? WHERE id=?')->execute([$status,$id]);
            log_action('Модерация обращения #' . $id, '/admin.php');
            set_flash('success', 'Статус обращения обновлён.');
        } elseif ($action === 'user_role') {
            $id = (int)($_POST['id'] ?? 0);
            $role = (string)($_POST['role'] ?? 'user');
            if (!in_array($role, ['user','admin'], true)) throw new RuntimeException('Некорректная роль пользователя.');
            if ($id === (int)current_user()['id'] && $role !== 'admin') throw new RuntimeException('Нельзя снять роль администратора с текущего аккаунта.');
            db()->prepare('UPDATE users SET role=? WHERE id=?')->execute([$role,$id]);
            log_action('Изменение роли пользователя #' . $id, '/admin.php');
            set_flash('success', 'Роль пользователя обновлена.');
        }
    } catch (Throwable $exception) {
        set_flash('error', $exception instanceof PDOException ? 'Не удалось сохранить данные. Проверьте уникальность адреса и псевдонима товара.' : $exception->getMessage());
    }
    redirect(!empty($_POST['return_profile']) ? '/profile.php' : '/admin.php');
}

$sort = (string)($_GET['sort'] ?? 'created_at');
$direction = strtoupper((string)($_GET['direction'] ?? 'DESC')) === 'ASC' ? 'ASC' : 'DESC';
$sortColumn = ['name'=>'p.name','price'=>'p.price','stock'=>'p.stock','created_at'=>'p.created_at'][$sort] ?? 'p.created_at';
$products = db()->query("SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id ORDER BY $sortColumn $direction")->fetchAll();
$categories = db()->query('SELECT id, name FROM categories ORDER BY id')->fetchAll();
$users = db()->query('SELECT id, name, email, role, created_at, last_login FROM users ORDER BY created_at DESC LIMIT 100')->fetchAll();
$feedback = db()->query('SELECT f.*, u.name AS account_name FROM feedback f LEFT JOIN users u ON u.id=f.user_id ORDER BY f.created_at DESC')->fetchAll();
$reviews = db()->query('SELECT r.*,p.name AS product_name,u.name AS author,u.email FROM product_reviews r JOIN products p ON p.id=r.product_id JOIN users u ON u.id=r.user_id ORDER BY r.created_at DESC,r.id DESC')->fetchAll();
$orders = db()->query('SELECT o.id, o.status, o.total_amount, o.created_at, u.name, u.email FROM orders o JOIN users u ON u.id=o.user_id ORDER BY o.created_at DESC LIMIT 50')->fetchAll();
$editProduct = null;
if (!empty($_GET['edit'])) {
    $edit = db()->prepare('SELECT * FROM products WHERE id=?'); $edit->execute([(int)$_GET['edit']]); $editProduct = $edit->fetch() ?: null;
}
$pageTitle = 'Панель администратора — Nexcent Travel';
include __DIR__ . '/includes/header.php';
?>
<main class="main">
  <section class="section section_surface_silver"><div class="container"><p class="eyebrow">УПРАВЛЕНИЕ САЙТОМ</p><h1 class="section__title">Панель администратора</h1><p class="section__subtitle">Каталог, пользователи, обращения и заказы.</p></div></section>
  <section class="section"><div class="container admin-section">
    <div class="section__head"><h2 class="section__title"><?= $editProduct ? 'Редактировать тур' : 'Добавить новый тур' ?></h2></div>
    <form class="form-card admin-product-form" method="post" action="/admin.php"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="save_product"><input type="hidden" name="id" value="<?= (int)($editProduct['id'] ?? 0) ?>">
      <div class="admin-form-grid">
        <div class="form-field"><label class="form-field__label" for="p-name">Название</label><input class="form-field__input" id="p-name" name="name" required value="<?= e($editProduct['name'] ?? '') ?>"></div>
        <div class="form-field"><label class="form-field__label" for="p-alias">Alias (уникальный)</label><input class="form-field__input" id="p-alias" name="alias" required value="<?= e($editProduct['alias'] ?? '') ?>" placeholder="new-tour-alias"></div>
        <div class="form-field"><label class="form-field__label" for="p-category">Категория</label><select class="form-field__select" id="p-category" name="category_id" required><?php foreach ($categories as $category): ?><option value="<?= (int)$category['id'] ?>" <?= (int)($editProduct['category_id'] ?? 0)===(int)$category['id']?'selected':'' ?>><?= e($category['name']) ?></option><?php endforeach; ?></select></div>
        <div class="form-field"><label class="form-field__label" for="p-price">Цена, ₽</label><input class="form-field__input" id="p-price" name="price" type="number" min="1" step="0.01" required value="<?= e($editProduct['price'] ?? '') ?>"></div>
        <div class="form-field"><label class="form-field__label" for="p-stock">Свободные места</label><input class="form-field__input" id="p-stock" name="stock" type="number" min="0" max="65535" step="1" required value="<?= (int)($editProduct['stock'] ?? 5) ?>"></div>
        <div class="form-field admin-form-grid__wide"><label class="form-field__label" for="p-short">Краткое описание</label><input class="form-field__input" id="p-short" name="short_description" maxlength="500" required value="<?= e($editProduct['short_description'] ?? '') ?>"></div>
        <div class="form-field admin-form-grid__wide"><label class="form-field__label" for="p-description">Полное описание</label><textarea class="form-field__textarea" id="p-description" name="description" rows="4" required><?= e($editProduct['description'] ?? '') ?></textarea></div>
        <div class="form-field admin-form-grid__wide"><label class="form-field__label" for="p-image">Путь к изображению (относительно public)</label><input class="form-field__input" id="p-image" name="image" value="<?= e($editProduct['image'] ?? 'assets/images/tour-city-1.jpg') ?>" required></div>
        <div class="form-field"><label class="form-field__label" for="p-meta-title">Meta title</label><input class="form-field__input" id="p-meta-title" name="meta_title" value="<?= e($editProduct['meta_title'] ?? '') ?>"></div>
        <div class="form-field"><label class="form-field__label" for="p-meta-keywords">Meta keywords</label><input class="form-field__input" id="p-meta-keywords" name="meta_keywords" value="<?= e($editProduct['meta_keywords'] ?? '') ?>"></div>
        <div class="form-field admin-form-grid__wide"><label class="form-field__label" for="p-meta-desc">Meta description</label><input class="form-field__input" id="p-meta-desc" name="meta_description" value="<?= e($editProduct['meta_description'] ?? '') ?>"></div>
        <label class="form-field form-field_checkbox"><input class="form-field__checkbox" type="checkbox" name="available" value="1" <?= !isset($editProduct['available']) || (int)$editProduct['available']===1?'checked':'' ?>><span class="form-field__checkbox-label">Тур доступен для бронирования</span></label>
      </div>
      <div class="admin-form-actions"><button class="button button_theme_primary" type="submit"><?= $editProduct ? 'Сохранить изменения' : 'Добавить тур' ?></button><?php if ($editProduct): ?><a class="button button_theme_secondary" href="/admin.php">Отмена</a><?php endif; ?></div>
    </form>
  </div></section>

  <section class="section section_surface_silver"><div class="container admin-section"><div class="section__head section__head_between"><div><h2 class="section__title">Каталог (<?= count($products) ?>)</h2><p class="section__subtitle">Сортировка по названию, цене или дате добавления.</p></div><div class="sort-links"><a href="?sort=name&direction=ASC">Название ↑</a><a href="?sort=price&direction=ASC">Цена ↑</a><a href="?sort=price&direction=DESC">Цена ↓</a><a href="?sort=created_at&direction=DESC">Новые</a></div></div>
    <div class="table-wrap"><table class="schedule-table admin-table"><thead><tr><th>ID</th><th>Тур</th><th>Категория</th><th>Цена</th><th>Доступен</th><th><a href="/admin.php?sort=stock&amp;direction=ASC">Свободные места</a></th><th>Действия</th></tr></thead><tbody><?php foreach ($products as $product): ?><tr><td><?= (int)$product['id'] ?></td><td><strong><?= e($product['name']) ?></strong><small class="table-subtitle"><?= e($product['alias']) ?></small></td><td><?= e($product['category_name']) ?></td><td><?= money($product['price']) ?></td><td><?= (int)$product['available'] ? 'Да' : 'Нет' ?></td><td><?= (int)$product['stock'] ?></td><td class="table-actions"><a href="/admin.php?edit=<?= (int)$product['id'] ?>">Изменить</a><form method="post" action="/admin.php" onsubmit="return confirm('Удалить этот тур?')"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_product"><input type="hidden" name="id" value="<?= (int)$product['id'] ?>"><button type="submit" class="link-danger">Удалить</button></form></td></tr><?php endforeach; ?></tbody></table></div>
  </div></section>

  <section class="section"><div class="container admin-section"><h2 class="section__title">Пользователи (<?= count($users) ?>)</h2><div class="table-wrap"><table class="schedule-table admin-table"><thead><tr><th>ID</th><th>Имя</th><th>Email</th><th>Регистрация</th><th>Последний вход</th><th>Роль</th></tr></thead><tbody><?php foreach ($users as $account): ?><tr><td><?= (int)$account['id'] ?></td><td><?= e($account['name']) ?></td><td><?= e($account['email']) ?></td><td><?= e(date('d.m.Y', strtotime($account['created_at']))) ?></td><td><?= $account['last_login'] ? e(date('d.m.Y H:i', strtotime($account['last_login']))) : '—' ?></td><td><form method="post" action="/admin.php" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="user_role"><input type="hidden" name="id" value="<?= (int)$account['id'] ?>"><select name="role" aria-label="Роль пользователя"><option value="user" <?= $account['role']==='user'?'selected':'' ?>>Пользователь</option><option value="admin" <?= $account['role']==='admin'?'selected':'' ?>>Администратор</option></select><button class="button button_theme_secondary button_size_s" type="submit">Сохранить</button></form></td></tr><?php endforeach; ?></tbody></table></div></div></section>

  <section class="section section_surface_silver"><div class="container admin-section"><h2 class="section__title">Обращения и отзывы (<?= count($feedback) ?>)</h2><?php if ($feedback): ?><div class="admin-feedback-list"><?php foreach ($feedback as $item): ?><article class="history-card"><div class="history-card__top"><div><strong><?= e($item['subject']) ?></strong><small class="table-subtitle"><?= e($item['name']) ?> · <?= e($item['email']) ?><?= $item['account_name'] ? ' · аккаунт: '.e($item['account_name']) : ' · гость' ?></small></div><span class="status-pill status-pill_<?= e($item['status']) ?>"><?= e(['new'=>'Новое','in_progress'=>'В работе','resolved'=>'Решено'][$item['status']] ?? $item['status']) ?></span></div><p><?= nl2br(e($item['message'])) ?></p><small><?= e(date('d.m.Y H:i', strtotime($item['created_at']))) ?><?= $item['rating'] ? ' · Оценка: '.(int)$item['rating'].'/5' : '' ?></small><form method="post" action="/admin.php" class="inline-form"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="feedback_status"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><select name="status"><option value="new" <?= $item['status']==='new'?'selected':'' ?>>Новое</option><option value="in_progress" <?= $item['status']==='in_progress'?'selected':'' ?>>В работе</option><option value="resolved" <?= $item['status']==='resolved'?'selected':'' ?>>Решено</option></select><button class="button button_theme_secondary button_size_s" type="submit">Обновить статус</button></form><form method="post" action="/admin.php" onsubmit="return confirm('Удалить обращение?')"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_feedback"><input type="hidden" name="id" value="<?= (int)$item['id'] ?>"><button class="link-danger" type="submit">Удалить</button></form></article><?php endforeach; ?></div><?php else: ?><p class="form-hint">Пока нет обращений.</p><?php endif; ?></div></section>

  <section class="section"><div class="container admin-section"><h2 class="section__title">Отзывы о турах (<?= count($reviews) ?>)</h2><?php if (!$reviews): ?><p>Пока отзывов нет.</p><?php else: ?><div class="admin-feedback-list"><?php foreach ($reviews as $review): ?><article class="history-card"><div class="history-card__top"><a class="text-link" href="/tour.php?id=<?= (int)$review['product_id'] ?>#reviews"><?= e($review['product_name']) ?></a><strong><?= (int)$review['rating'] ?>/5 ★</strong></div><small><?= e($review['author']) ?> · <?= e($review['email']) ?></small><p><?= nl2br(e($review['message'])) ?></p><small><?= e(date('d.m.Y H:i',strtotime($review['created_at']))) ?></small><form method="post" action="/admin.php" onsubmit="return confirm('Удалить отзыв?')"><input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="action" value="delete_review"><input type="hidden" name="id" value="<?= (int)$review['id'] ?>"><button class="link-danger" type="submit">Удалить отзыв</button></form></article><?php endforeach; ?></div><?php endif; ?></div></section>
  <section class="section"><div class="container admin-section"><h2 class="section__title">Последние заказы (<?= count($orders) ?>)</h2><?php if ($orders): ?><div class="table-wrap"><table class="schedule-table admin-table"><thead><tr><th>Заказ</th><th>Клиент</th><th>Дата</th><th>Сумма</th><th>Статус</th></tr></thead><tbody><?php foreach ($orders as $order): ?><tr><td>#<?= (int)$order['id'] ?></td><td><?= e($order['name']) ?><small class="table-subtitle"><?= e($order['email']) ?></small></td><td><?= e(date('d.m.Y H:i', strtotime($order['created_at']))) ?></td><td><?= money($order['total_amount']) ?></td><td><?= e($order['status']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php else: ?><p class="form-hint">Оформленных заказов пока нет.</p><?php endif; ?></div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
