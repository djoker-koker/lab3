document.addEventListener('DOMContentLoaded', () => {
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content || '';
  const cartStorageKey = 'nexcentTravelCart';

  const burger = document.querySelector('.burger');
  const navList = document.querySelector('.nav__list');
  const closeMenu = () => {
    if (!burger || !navList) return;
    navList.classList.remove('nav__list_open');
    burger.setAttribute('aria-expanded', 'false');
    burger.setAttribute('aria-label', 'Открыть меню');
  };
  if (burger && navList) {
    burger.addEventListener('click', () => {
      const open = burger.getAttribute('aria-expanded') === 'true';
      if (open) closeMenu();
      else {
        navList.classList.add('nav__list_open');
        burger.setAttribute('aria-expanded', 'true');
        burger.setAttribute('aria-label', 'Закрыть меню');
      }
    });
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && navList.classList.contains('nav__list_open')) {
        closeMenu();
        burger.focus();
      }
    });
    document.addEventListener('click', (event) => {
      if (navList.classList.contains('nav__list_open') && !navList.contains(event.target) && !burger.contains(event.target)) closeMenu();
    });
  }

  const api = async (route, data = null, method = 'POST') => {
    const options = { method, headers: { 'X-CSRF-Token': csrf } };
    if (data !== null) {
      if (method === 'PUT' || method === 'PATCH') {
        options.headers['Content-Type'] = 'application/x-www-form-urlencoded;charset=UTF-8';
        options.body = new URLSearchParams(data instanceof FormData ? Object.fromEntries(data.entries()) : data).toString();
      } else if (data instanceof FormData) {
        options.body = data;
      } else {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(data);
      }
    }
    const response = await fetch(`/api/${route}`, options);
    let result;
    try { result = await response.json(); } catch (_) { result = { ok: false, message: 'Сервер вернул некорректный ответ.' }; }
    if (!response.ok && result.ok !== false) result.ok = false;
    return result;
  };

  const setStatus = (element, message, isError = false) => {
    if (!element) return;
    element.textContent = message || '';
    element.classList.toggle('is-error', Boolean(isError));
  };

  // Универсальная отправка форм в PHP API.
  document.querySelectorAll('[data-api-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      if (!form.reportValidity()) return;
      const route = form.dataset.apiForm;
      const method = form.dataset.method || 'POST';
      const status = document.getElementById(form.dataset.statusTarget || '');
      const submit = form.querySelector('[type="submit"]');
      if (submit) submit.disabled = true;
      setStatus(status, 'Отправляем…');
      try {
        const result = await api(route, new FormData(form), method);
        setStatus(status, result.message || (result.ok ? 'Готово.' : 'Не удалось выполнить действие.'), !result.ok);
        if (result.ok && result.redirect) {
          window.setTimeout(() => { window.location.href = result.redirect; }, 500);
        } else if (result.ok && route === 'subscribe') {
          form.reset();
        } else if (result.ok && route === 'feedback') {
          form.reset();
        } else if (result.ok && route === 'profile/password') {
          form.reset();
        }
      } catch (_) {
        setStatus(status, 'Не удалось связаться с сервером. Проверьте, запущен ли Docker.', true);
      } finally {
        if (submit) submit.disabled = false;
      }
    });
  });

  // Клиентская проверка совпадения паролей при регистрации.
  const regPassword = document.getElementById('reg-password');
  const regConfirm = document.getElementById('reg-password-confirm');
  if (regPassword && regConfirm) {
    const check = () => regConfirm.setCustomValidity(regConfirm.value && regPassword.value !== regConfirm.value ? 'Пароли не совпадают' : '');
    regPassword.addEventListener('input', check);
    regConfirm.addEventListener('input', check);
  }
  const newPassword = document.getElementById('new-password');
  const newPasswordConfirm = document.getElementById('new-password-confirm');
  if (newPassword && newPasswordConfirm) {
    const check = () => newPasswordConfirm.setCustomValidity(newPasswordConfirm.value && newPassword.value !== newPasswordConfirm.value ? 'Пароли не совпадают' : '');
    newPassword.addEventListener('input', check);
    newPasswordConfirm.addEventListener('input', check);
  }

  // Слайдер главной страницы: три слайда, ручное и автоматическое переключение.
  const slides = [...document.querySelectorAll('[data-slide]')];
  const dots = [...document.querySelectorAll('[data-slider-dots] [data-slide-dot], [data-slider-dots] .hero__dot')];
  const slideImage = document.querySelector('[data-slide-image]');
  const slideImages = ['assets/images/tour-city-1.jpg', 'assets/images/tour-mountain-1.jpg', 'assets/images/tour-coast-1.jpg'];
  let slideIndex = 0;
  const showSlide = (index) => {
    if (!slides.length) return;
    slideIndex = (index + slides.length) % slides.length;
    slides.forEach((slide, i) => { slide.hidden = i !== slideIndex; slide.classList.toggle('hero-slide_active', i === slideIndex); });
    dots.forEach((dot, i) => dot.classList.toggle('hero__dot_active', i === slideIndex));
    if (slideImage) {
      slideImage.src = `/${slideImages[slideIndex]}`; slideImage.style.opacity = '1';
    }
  };
  if (slides.length > 1) {
    document.querySelector('[data-slide-prev]')?.addEventListener('click', () => showSlide(slideIndex - 1));
    document.querySelector('[data-slide-next]')?.addEventListener('click', () => showSlide(slideIndex + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => showSlide(i)));
    window.setInterval(() => showSlide(slideIndex + 1), 6000);
  }

  const readStoredCart = () => {
    try { return JSON.parse(localStorage.getItem(cartStorageKey) || '[]'); } catch (_) { return []; }
  };
  const writeStoredCart = (items) => {
    try { localStorage.setItem(cartStorageKey, JSON.stringify(items)); } catch (_) {}
  };
  const refreshCartStorage = async () => {
    try {
      const response = await fetch('/api/cart', { credentials: 'same-origin' });
      const result = await response.json();
      if (result.ok) {
        const items = result.items.map(item => ({ product_id: Number(item.product_id), quantity: Number(item.quantity) }));
        writeStoredCart(items);
        document.querySelectorAll('[data-cart-count]').forEach(el => { el.textContent = result.items.reduce((sum, item) => sum + Number(item.quantity), 0); });
        return items;
      }
    } catch (_) {}
    return [];
  };

  // localStorage — быстрый клиентский слой корзины; серверная сессия/БД — постоянное хранение.
  refreshCartStorage();

  document.querySelectorAll('[data-add-cart]').forEach((button) => {
    button.addEventListener('click', async () => {
      const productId = Number(button.dataset.addCart);
      const status = document.querySelector(`[data-product-status="${productId}"]`);
      button.disabled = true;
      try {
        const result = await api('cart/add', { product_id: productId, quantity: Number(document.querySelector('[data-add-quantity]')?.value || 1) });
        setStatus(status, result.message || 'Добавлено.', !result.ok);
        if (result.ok) await refreshCartStorage();
      } catch (_) { setStatus(status, 'Ошибка соединения с сервером.', true); }
      finally { button.disabled = false; }
    });
  });

  document.querySelectorAll('[data-set-cart]').forEach(button => button.addEventListener('click', async () => {
    const id = Number(button.dataset.setCart);
    const input = document.querySelector(`[data-cart-quantity="${id}"]`);
    const status = document.querySelector(`[data-cart-status="${id}"]`);
    if (!input.reportValidity()) return;
    button.disabled = true;
    try { const result = await api('cart/set', {product_id:id,quantity:Number(input.value)}); setStatus(status,result.message,!result.ok); if (result.ok) { await refreshCartStorage(); location.reload(); } }
    catch (_) { setStatus(status,'Ошибка соединения.',true); } finally { button.disabled = false; }
  }));

  document.querySelectorAll('[data-remove-cart]').forEach((button) => {
    button.addEventListener('click', async () => {
      const result = await api('cart/remove', { product_id: Number(button.dataset.removeCart) });
      if (result.ok) {
        await refreshCartStorage();
        window.location.reload();
      }
    });
  });

  document.querySelector('[data-checkout]')?.addEventListener('click', async (event) => {
    const button = event.currentTarget;
    const status = document.querySelector('[data-checkout-status]');
    button.disabled = true;
    try {
      const result = await api('cart/checkout', {});
      setStatus(status, result.message, !result.ok);
      if (result.ok) {
        writeStoredCart([]);
        window.setTimeout(() => { window.location.href = result.redirect || '/profile.php'; }, 900);
      }
    } catch (_) { setStatus(status, 'Не удалось оформить заявку. Повторите попытку.', true); }
    finally { button.disabled = false; }
  });

  // Поиск без перезагрузки страницы; сервер выполняет SQL-поиск через подготовленный запрос.
  const searchForm = document.querySelector('[data-search-form]');
  if (searchForm) {
    searchForm.addEventListener('submit', async (event) => {
      const input = searchForm.querySelector('[name="q"]');
      if (!input || input.value.trim().length < 2) return;
      event.preventDefault();
      const container = document.getElementById('search-results');
      container.innerHTML = '<p class="form-hint">Ищем туры…</p>';
      try {
        const response = await fetch(`/api/search?q=${encodeURIComponent(input.value.trim())}`);
        const result = await response.json();
        if (!result.items?.length) { container.innerHTML = '<div class="empty-state">Ничего не найдено. Попробуйте другой запрос.</div>'; return; }
        const cards = result.items.map(item => `<article class="tour-card"><a href="/tour.php?id=${Number(item.id)}"><img class="tour-card__image" src="/${escapeHtml(item.image)}" alt="${escapeHtml(item.name)}"></a><p class="tour-card__category">${escapeHtml(item.category_name)}</p><h3 class="tour-card__title"><a href="/tour.php?id=${Number(item.id)}">${escapeHtml(item.name)}</a></h3><p class="tour-card__text">${escapeHtml(item.short_description)}</p><p class="tour-card__price">${Number(item.price).toLocaleString('ru-RU')} ₽ <span>/ чел.</span></p><p class="stock-info">Свободных мест: <strong>${Number(item.stock)}</strong></p><div class="tour-card__actions"><a class="button button_theme_secondary" href="/tour.php?id=${Number(item.id)}">Подробнее</a><button class="button button_theme_primary" type="button" data-add-cart="${Number(item.id)}">В корзину</button></div><p class="inline-status" data-product-status="${Number(item.id)}"></p></article>`).join('');
        container.innerHTML = `<h2 class="section__title">Результаты поиска: ${result.items.length}</h2><div class="search-results__grid">${cards}</div>`;
        container.querySelectorAll('[data-add-cart]').forEach(button => button.addEventListener('click', async () => {
          const productId = Number(button.dataset.addCart);
          const added = await api('cart/add', { product_id: productId, quantity: 1 });
          setStatus(container.querySelector(`[data-product-status="${productId}"]`), added.message, !added.ok);
          if (added.ok) await refreshCartStorage();
        }));
      } catch (_) { container.innerHTML = '<p class="form-hint is-error">Не удалось выполнить поиск. Попробуйте ещё раз.</p>'; }
    });
  }

  function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, char => ({ '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#039;' }[char]));
  }
});
