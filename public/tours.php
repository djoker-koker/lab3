<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
$activePage = 'tours';
$pageTitle = 'Каталог туров — Nexcent Travel';
$categories = db()->query('SELECT id, name, alias, description FROM categories ORDER BY id')->fetchAll();
$selectedCategory = trim((string)($_GET['category'] ?? ''));
$searchQuery = trim((string)($_GET['q'] ?? ''));
$allProducts = [];
if ($searchQuery !== '') {
    $like = '%' . $searchQuery . '%';
    $stmt = db()->prepare('SELECT p.*, c.name AS category_name, c.alias AS category_alias FROM products p JOIN categories c ON c.id=p.category_id WHERE p.available=1 AND (p.name LIKE ? OR p.short_description LIKE ? OR p.description LIKE ?) ORDER BY p.name');
    $stmt->execute([$like,$like,$like]);
    $allProducts = $stmt->fetchAll();
} elseif ($selectedCategory !== '') {
    $stmt = db()->prepare('SELECT p.*, c.name AS category_name, c.alias AS category_alias FROM products p JOIN categories c ON c.id=p.category_id WHERE p.available=1 AND c.alias=? ORDER BY p.id');
    $stmt->execute([$selectedCategory]);
    $allProducts = $stmt->fetchAll();
}
include __DIR__ . '/includes/header.php';
?>
<main class="main">
  <section class="section section_surface_silver"><div class="container"><p class="eyebrow">КАТАЛОГ NEXCENT TRAVEL</p><h1 class="section__title">Туры и маршруты</h1><p class="section__subtitle">Выберите направление, найдите подходящий маршрут и добавьте его в корзину.</p></div></section>
  <section class="section"><div class="container">
    <form class="search-form" id="tour-search-form" action="/tours.php" method="get" data-search-form>
      <label class="visually-hidden" for="tour-search">Поиск туров</label>
      <input class="form-field__input" id="tour-search" name="q" type="search" value="<?= e($searchQuery) ?>" placeholder="Например, горы, море или городской тур" minlength="2">
      <button class="button button_theme_primary" type="submit">Найти тур</button>
      <?php if ($selectedCategory || $searchQuery): ?><a class="button button_theme_secondary" href="/tours.php">Сбросить</a><?php endif; ?>
    </form>
    <div id="search-results" class="search-results" aria-live="polite"></div>
    <?php if ($searchQuery !== ''): ?>
      <div class="section__head"><h2 class="section__title">Результаты поиска</h2><p class="section__subtitle">По запросу «<?= e($searchQuery) ?>» найдено: <?= count($allProducts) ?>.</p></div>
      <?php if ($allProducts): ?><div class="catalog-grid"><?php foreach ($allProducts as $product) product_card($product); ?></div><?php else: ?><div class="empty-state">Ничего не найдено. Попробуйте изменить запрос.</div><?php endif; ?>
    <?php elseif ($selectedCategory !== ''): ?>
      <div class="section__head"><h2 class="section__title"><?= e($allProducts[0]['category_name'] ?? 'Категория') ?></h2><p class="section__subtitle">Доступные маршруты в выбранном направлении.</p></div>
      <?php if ($allProducts): ?><div class="catalog-grid"><?php foreach ($allProducts as $product) product_card($product); ?></div><?php else: ?><div class="empty-state">В этой категории пока нет доступных туров.</div><?php endif; ?>
    <?php else: ?>
      <?php foreach ($categories as $category):
        $stmt = db()->prepare('SELECT p.*, c.name AS category_name FROM products p JOIN categories c ON c.id=p.category_id WHERE p.category_id=? AND p.available=1 ORDER BY p.id');
        $stmt->execute([(int)$category['id']]);
        $products = $stmt->fetchAll(); ?>
        <section class="catalog-section" aria-labelledby="category-<?= (int)$category['id'] ?>">
          <div class="section__head"><h2 class="section__title" id="category-<?= (int)$category['id'] ?>"><?= e($category['name']) ?></h2><p class="section__subtitle"><?= e($category['description']) ?></p></div>
          <div class="catalog-grid"><?php foreach ($products as $product) product_card($product); ?></div>
        </section>
      <?php endforeach; ?>
    <?php endif; ?>
  </div></section>
  <section class="section section_surface_silver"><div class="container"><h2 class="section__title">Как забронировать путешествие</h2><ol class="ordered-list"><li>Выберите тур и добавьте его в корзину.</li><li>Войдите или зарегистрируйтесь, чтобы сохранить заявку.</li><li>Нажмите «Оформить заявку» — заказ появится в личном кабинете.</li><li>Наш менеджер свяжется с вами для уточнения деталей.</li></ol></div></section>
</main>
<?php include __DIR__ . '/includes/footer.php'; ?>
