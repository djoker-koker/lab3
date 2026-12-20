<?php
require_once dirname(__DIR__) . '/app/bootstrap.php';
if (is_logged_in()) redirect('/profile.php');
header('Cache-Control: no-store');
$register = ($_GET['mode'] ?? '') === 'register';
unset($_SESSION['registered_email']);
$pageTitle = ($register ? 'Регистрация' : 'Вход') . ' — Nexcent Travel';
include __DIR__ . '/includes/header.php';
?>
<main class="main"><section class="section section_surface_silver"><div class="container auth-layout">
<?php if ($register): ?>
      <form class="form-card" id="register-form" action="/api/register" method="post" data-api-form="register" data-status-target="reg-status">
        <h3 class="form-card__title">Регистрация</h3>
        <div class="form-field"><label class="form-field__label" for="reg-username">Имя пользователя <span class="req-star">*</span></label><input class="form-field__input" id="reg-username" name="username" type="text" minlength="2" maxlength="120" autocomplete="name" required></div>
        <div class="form-field"><label class="form-field__label" for="reg-email">Email <span class="req-star">*</span></label><input class="form-field__input" id="reg-email" name="email" type="email" maxlength="190" autocomplete="email" required></div>
        <div class="form-field"><label class="form-field__label" for="reg-password">Пароль <span class="req-star">*</span></label><input class="form-field__input" id="reg-password" name="password" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="form-field"><label class="form-field__label" for="reg-password-confirm">Подтверждение пароля <span class="req-star">*</span></label><input class="form-field__input" id="reg-password-confirm" name="password_confirm" type="password" minlength="8" autocomplete="new-password" required></div>
        <div class="form-field form-field_checkbox"><input class="form-field__checkbox" id="reg-terms" name="terms" type="checkbox" value="1" required><label class="form-field__checkbox-label" for="reg-terms">Согласен(на) с <a href="/privacy.php" target="_blank">политикой конфиденциальности</a> <span class="req-star">*</span></label></div>
        <button class="button button_theme_primary form-card__submit" type="submit">Зарегистрироваться</button><p class="form-card__status" id="reg-status" role="status" aria-live="polite"></p>
      <p class="form-hint">Уже есть аккаунт? <a class="text-link" href="/login.php">Войти</a></p>
      </form>
<?php else: ?>
      <form class="form-card" id="login-form" action="/api/login" method="post" data-api-form="login" data-status-target="login-status">
        <h3 class="form-card__title">Авторизация</h3>
        <div class="form-field"><label class="form-field__label" for="login-email">Email <span class="req-star">*</span></label><input class="form-field__input" id="login-email" name="email" type="email" autocomplete="username" required></div>
        <div class="form-field"><label class="form-field__label" for="login-password">Пароль <span class="req-star">*</span></label><input class="form-field__input" id="login-password" name="password" type="password" autocomplete="current-password" required></div>
        <button class="button button_theme_primary form-card__submit" type="submit">Войти</button><p class="form-card__status" id="login-status" role="status" aria-live="polite"></p>
        <p class="form-hint">После входа откроется личный кабинет с профилем, историей и заявками.</p>
      <p class="form-hint">Нет аккаунта? <a class="text-link" href="/login.php?mode=register">Зарегистрироваться</a></p>
      </form>
<?php endif; ?>
</div></section></main>
<?php include __DIR__ . '/includes/footer.php'; ?>
