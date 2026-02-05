(() => {
  const toggle = document.querySelector('[data-nav-toggle]');
  const nav = document.querySelector('[data-nav]');
  if (toggle && nav) {
    const setOpen = (open) => {
      nav.classList.toggle('is-open', open);
      toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
    };

    toggle.addEventListener('click', (e) => {
      e.preventDefault();
      setOpen(!nav.classList.contains('is-open'));
    });

    document.addEventListener('click', (e) => {
      if (!nav.classList.contains('is-open')) return;
      const target = e.target;
      if (target === toggle) return;
      if (nav.contains(target)) return;
      setOpen(false);
    });
  }
})();

(() => {
  const topbar = document.querySelector('.topbar');
  if (!topbar) return;

  const apply = () => {
    topbar.classList.toggle('topbar--scrolled', (window.scrollY || 0) > 6);
  };

  apply();
  window.addEventListener('scroll', apply, { passive: true });
})();

(() => {
  // Pricing billing toggle (visual only)
  const billingRoot = document.querySelector('[data-billing-toggle]');
  if (!billingRoot) return;

  const buttons = Array.from(billingRoot.querySelectorAll('[data-billing]'));
  const planCards = Array.from(document.querySelectorAll('[data-price-monthly-cents]'));
  const formatBRL = (cents) => {
    const value = cents / 100;
    try {
      return new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' }).format(value);
    } catch {
      return 'R$ ' + value.toFixed(2).replace('.', ',');
    }
  };

  const apply = (mode) => {
    buttons.forEach((b) => b.classList.toggle('is-active', b.getAttribute('data-billing') === mode));
    planCards.forEach((card) => {
      const monthlyCents = Number(card.getAttribute('data-price-monthly-cents') || '0');
      const amountEl = card.querySelector('[data-price-amount]');
      const periodEl = card.querySelector('[data-price-period]');
      if (!amountEl || !periodEl) return;

      if (!monthlyCents) {
        amountEl.textContent = 'Grátis';
        periodEl.textContent = '';
        return;
      }

      if (mode === 'yearly') {
        amountEl.textContent = formatBRL(monthlyCents * 12);
        periodEl.textContent = '/ano';
      } else {
        amountEl.textContent = formatBRL(monthlyCents);
        periodEl.textContent = '/mês';
      }
    });

    try { localStorage.setItem('musy_billing', mode); } catch {}
  };

  buttons.forEach((btn) => {
    btn.addEventListener('click', () => {
      apply(btn.getAttribute('data-billing') || 'monthly');
    });
  });

  let initial = 'monthly';
  try {
    const saved = localStorage.getItem('musy_billing');
    if (saved === 'yearly' || saved === 'monthly') initial = saved;
  } catch {}
  apply(initial);
})();

(() => {
  const hero = document.querySelector('[data-hero-slider]');
  if (!hero) return;

  const raw = hero.getAttribute('data-images') || '';
  const images = raw.split('|').map((s) => s.trim()).filter(Boolean);
  if (!images.length) return;

  let index = 0;
  let timer = null;

  const preload = (src) => new Promise((resolve) => {
    const img = new Image();
    img.onload = () => resolve(true);
    img.onerror = () => resolve(false);
    img.src = src;
  });

  const setBg = async (src) => {
    const ok = await preload(src);
    if (!ok) return;
    hero.style.setProperty('--hero-bg', `url("${src}")`);
    hero.classList.add('is-ready');
  };

  const next = async () => {
    index = (index + 1) % images.length;
    await setBg(images[index]);
  };

  // initial
  setBg(images[index]);
  timer = window.setInterval(next, 5500);

  // stop when tab hidden
  document.addEventListener('visibilitychange', () => {
    if (document.hidden) {
      if (timer) window.clearInterval(timer);
      timer = null;
    } else if (!timer) {
      timer = window.setInterval(next, 5500);
    }
  });
})();
