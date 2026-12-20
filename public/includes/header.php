<?php
$activePage = $activePage ?? '';
$user = current_user();
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="ru">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
  <meta name="theme-color" content="#f5f7fa">
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="/styles/fonts.css">
  <link rel="stylesheet" href="/styles/global.css">
  <link rel="stylesheet" href="/styles/style.css">
  <link rel="stylesheet" href="/styles/app.css?v=3">
  <title><?= e($pageTitle ?? 'Nexcent Travel — путешествия') ?></title>
</head>
<body>
  <header class="header">
    <div class="container header__inner">
      <a class="logo" href="/index.php" aria-label="Nexcent Travel — главная">
        <img class="logo__full" src="/assets/images/nexcent-logo.png" alt="Nexcent Travel">
      </a>
      <button class="burger" type="button" aria-label="Открыть меню" aria-expanded="false" aria-controls="main-nav">
        <span class="burger__line"></span><span class="burger__line"></span><span class="burger__line"></span>
      </button>
      <nav class="nav" id="main-nav" aria-label="Главная навигация">
        <ul class="nav__list">
          <li class="nav__item"><a class="nav__link <?= $activePage === 'home' ? 'nav__link_active' : '' ?>" href="/index.php" <?= $activePage === 'home' ? 'aria-current="page"' : '' ?>>Главная</a></li>
          <li class="nav__item"><a class="nav__link <?= $activePage === 'tours' ? 'nav__link_active' : '' ?>" href="/tours.php" <?= $activePage === 'tours' ? 'aria-current="page"' : '' ?>>Туры</a></li>
          <li class="nav__item"><a class="nav__link <?= $activePage === 'about' ? 'nav__link_active' : '' ?>" href="/about.php" <?= $activePage === 'about' ? 'aria-current="page"' : '' ?>>О компании</a></li>
          <li class="nav__item"><a class="nav__link <?= $activePage === 'contacts' ? 'nav__link_active' : '' ?>" href="/contacts.php" <?= $activePage === 'contacts' ? 'aria-current="page"' : '' ?>>Контакты</a></li>
        </ul>
      </nav>
      <div class="header__tools">
        <a class="header__cart" href="/cart.php" aria-label="Корзина">Корзина <span class="cart-count" data-cart-count><?= cart_count() ?></span></a>
        <?php if ($user): ?>
          <a class="button button_theme_primary button_size_s header__cta" href="/profile.php">Кабинет</a>
        <?php else: ?>
          <a class="button button_theme_primary button_size_s header__cta" href="/login.php">Войти</a>
        <?php endif; ?>
      </div>
    </div>
  </header>
  <?php if ($flash): ?>
    <div class="container"><div class="alert alert_<?= e($flash['type']) ?>" role="status"><?= e($flash['message']) ?></div></div>
  <?php endif; ?>
