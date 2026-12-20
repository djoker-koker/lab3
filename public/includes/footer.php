  <footer class="footer">
    <div class="container footer__grid">
      <div class="footer__brand">
        <a class="logo logo_theme_dark" href="/index.php">
          <img class="logo__footer-icon" src="/assets/images/nexcent-footer-icon.png" alt="" aria-hidden="true">
          <span class="logo__text">Nexcent Travel</span>
        </a>
        <p class="footer__copy">© <?= date('Y') ?> Nexcent Travel.<br>Путешествия с заботой о деталях.</p>
        <address class="footer__address">
          <span>г. Москва, ул. Тверская, д. 12</span><br>
          <a class="footer__link" href="tel:+74950000000">+7 (495) 000-00-00</a><br>
          <a class="footer__link" href="mailto:hello@nexcent.local">hello@nexcent.local</a>
        </address>
        <ul class="footer__socials">
          <li><a class="footer__social-link" href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="Instagram"><img src="/assets/images/social-instagram.png" alt="" aria-hidden="true"></a></li>
          <li><a class="footer__social-link" href="https://dribbble.com" target="_blank" rel="noopener noreferrer" aria-label="Dribbble"><img src="/assets/images/social-dribbble.png" alt="" aria-hidden="true"></a></li>
          <li><a class="footer__social-link" href="https://x.com" target="_blank" rel="noopener noreferrer" aria-label="X"><img src="/assets/images/social-twitter.png" alt="" aria-hidden="true"></a></li>
          <li><a class="footer__social-link" href="https://youtube.com" target="_blank" rel="noopener noreferrer" aria-label="YouTube"><img src="/assets/images/social-youtube.png" alt="" aria-hidden="true"></a></li>
        </ul>
      </div>
      <div class="footer__col">
        <h2 class="footer__heading">Компания</h2>
        <ul class="footer__list">
          <li><a class="footer__link" href="/index.php">Главная</a></li>
          <li><a class="footer__link" href="/tours.php">Каталог туров</a></li>
          <li><a class="footer__link" href="/about.php">О нас</a></li>
          <li><a class="footer__link" href="/contacts.php">Контакты</a></li>
        </ul>
      </div>
      <div class="footer__col">
        <h2 class="footer__heading">Помощь</h2>
        <ul class="footer__list">
          <li><a class="footer__link" href="/contacts.php#feedback-form">Обратная связь</a></li>
          <li><a class="footer__link" href="/privacy.php" target="_blank" rel="noopener">Политика конфиденциальности</a></li>
          <li><a class="footer__link" href="/privacy.php?download=1">Скачать политику</a></li>
          <?php if (is_admin()): ?><li><a class="footer__link" href="/admin.php">Администрирование</a></li><?php endif; ?>
        </ul>
      </div>
      <div class="footer__col">
        <h2 class="footer__heading">Новости и предложения</h2>
        <form class="newsletter" action="/api/subscribe" method="post" data-api-form="subscribe" data-status-target="subscribe-status">
          <label class="visually-hidden" for="footer-email">Ваш email</label>
          <div class="newsletter__box">
            <input class="newsletter__input" id="footer-email" name="email" type="email" autocomplete="email" placeholder="Ваш email" required>
            <button class="newsletter__submit" type="submit" aria-label="Подписаться"><img src="/assets/images/icon-send.svg" alt="" aria-hidden="true"></button>
          </div>
          <p class="newsletter__status" id="subscribe-status" role="status" aria-live="polite"></p>
        </form>
      </div>
    </div>
  </footer>
  <script src="/scripts/main.js?v=3" defer></script>
</body>
</html>
