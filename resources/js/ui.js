/**
 * Interaksi "liquid glass". Murni peningkatan: situs tetap berfungsi penuh tanpa berkas ini.
 * Aman untuk CSP: hanya mengubah CSSOM (style.setProperty) dan class, tidak menulis atribut style/skrip inline.
 */
const root = document.documentElement;
root.classList.add('js');

const media = (q) => (typeof window.matchMedia === 'function' ? window.matchMedia(q).matches : false);
const reduceMotionQuery = typeof window.matchMedia === 'function'
    ? window.matchMedia('(prefers-reduced-motion: reduce)')
    : null;
let reduceMotion = reduceMotionQuery?.matches ?? false;
const finePointer = media('(hover: hover) and (pointer: fine)');
const $$ = (sel, ctx = document) => Array.from(ctx.querySelectorAll(sel));
const countFrames = new Map();

const formatCount = (el, value) => {
    const type = el.dataset.format ?? 'int';
    const decimals = Number(el.dataset.decimals ?? 0);
    const formatted = new Intl.NumberFormat('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    }).format(value);

    return type === 'rupiah' ? `Rp${formatted}` : formatted;
};

reduceMotionQuery?.addEventListener('change', (event) => {
    reduceMotion = event.matches;
    if (!reduceMotion) return;

    $$('.card-link').forEach((el) => {
        el.style.removeProperty('--rx');
        el.style.removeProperty('--ry');
    });
    $$('.btn').forEach((el) => {
        el.style.removeProperty('--tx');
        el.style.removeProperty('--ty');
    });
    $$('.btn, .card-link, .glass').forEach((el) => {
        el.style.removeProperty('--mx');
        el.style.removeProperty('--my');
    });
    $$('.ripple').forEach((el) => el.remove());

    countFrames.forEach((frame, el) => {
        cancelAnimationFrame(frame);
        const target = Number(el.dataset.count);
        if (Number.isFinite(target)) el.textContent = formatCount(el, target);
    });
    countFrames.clear();
});

/* ---------- 1. Kilau, miring 3D, dan tarikan magnet mengikuti pointer ---------- */
if (finePointer) {
    let frame = 0;
    let last = null;
    let tilted = null;
    let pulled = null;

    const reset = (el, props) => el && props.forEach((p) => el.style.removeProperty(p));

    const update = () => {
        frame = 0;
        const e = last;
        if (!e) return;
        const target = e.target instanceof Element ? e.target : null;
        const lit = target?.closest('.btn, .card-link, .glass');
        const card = target?.closest('.card-link');
        const btn = target?.closest('.btn:not([disabled])');

        if (lit && !reduceMotion) {
            const r = lit.getBoundingClientRect();
            lit.style.setProperty('--mx', `${e.clientX - r.left}px`);
            lit.style.setProperty('--my', `${e.clientY - r.top}px`);
        }

        if (tilted && tilted !== card) { reset(tilted, ['--rx', '--ry']); tilted = null; }
        if (card && !reduceMotion) {
            const r = card.getBoundingClientRect();
            const nx = (e.clientX - r.left) / r.width - 0.5;
            const ny = (e.clientY - r.top) / r.height - 0.5;
            card.style.setProperty('--rx', `${(-ny * 7).toFixed(2)}deg`);
            card.style.setProperty('--ry', `${(nx * 9).toFixed(2)}deg`);
            tilted = card;
        }

        if (pulled && pulled !== btn) { reset(pulled, ['--tx', '--ty']); pulled = null; }
        if (btn && !reduceMotion) {
            const r = btn.getBoundingClientRect();
            btn.style.setProperty('--tx', `${((e.clientX - r.left - r.width / 2) * 0.12).toFixed(2)}px`);
            btn.style.setProperty('--ty', `${((e.clientY - r.top - r.height / 2) * 0.18).toFixed(2)}px`);
            pulled = btn;
        }
    };

    document.addEventListener('pointermove', (e) => {
        if (e.pointerType === 'touch') return;
        if (e.target instanceof Element && (e.target.closest('.btn, .card-link, .glass') || tilted || pulled)) {
            last = e;
            if (!frame) frame = requestAnimationFrame(update);
        }
    }, { passive: true });

    root.addEventListener('mouseleave', () => {
        reset(tilted, ['--rx', '--ry']);
        reset(pulled, ['--tx', '--ty']);
        tilted = pulled = null;
    });
}

/* ---------- 2. Riak saat tombol ditekan ---------- */
document.addEventListener('pointerdown', (e) => {
    if (reduceMotion) return;
    const btn = e.target instanceof Element ? e.target.closest('.btn') : null;
    if (!btn || btn.hasAttribute('disabled')) return;

    const r = btn.getBoundingClientRect();
    const ripple = document.createElement('span');
    ripple.className = 'ripple';
    ripple.setAttribute('aria-hidden', 'true');
    ripple.style.setProperty('--rx', `${e.clientX - r.left}px`);
    ripple.style.setProperty('--ry', `${e.clientY - r.top}px`);
    ripple.style.setProperty('--rs', `${Math.max(r.width, r.height) * 2.4}px`);
    btn.appendChild(ripple);
    ripple.addEventListener('animationend', () => ripple.remove(), { once: true });
    setTimeout(() => ripple.remove(), 1200);
}, { passive: true });

/* ---------- 3. Muncul saat digulir ---------- */
(() => {
    const items = $$('[data-reveal]');
    if (!items.length || reduceMotion || typeof IntersectionObserver === 'undefined') return;

    // Beri jeda bertahap antar elemen bersaudara.
    const groups = new Map();
    items.forEach((el) => {
        const n = groups.get(el.parentElement) ?? 0;
        el.style.setProperty('--i', String(Math.min(n, 8)));
        groups.set(el.parentElement, n + 1);
    });

    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            entry.target.classList.remove('is-pending');
            io.unobserve(entry.target);
        });
    }, { rootMargin: '0px 0px -8% 0px', threshold: 0.08 });

    // Hanya elemen yang belum terlihat yang disembunyikan, sehingga tidak ada kedipan saat halaman dibuka.
    items.forEach((el) => {
        if (el.getBoundingClientRect().top > window.innerHeight * 0.92) {
            el.classList.add('is-pending');
            io.observe(el);
        }
    });
})();

/* ---------- 4. Angka menghitung naik ---------- */
(() => {
    const els = $$('[data-count]');
    if (!els.length || reduceMotion || typeof IntersectionObserver === 'undefined') return;

    const run = (el) => {
        const target = Number(el.dataset.count);
        if (!Number.isFinite(target) || target === 0) return;
        const start = performance.now();
        const dur = 1000;

        const step = (now) => {
            const t = Math.min(1, (now - start) / dur);
            const eased = 1 - Math.pow(1 - t, 4);
            el.textContent = formatCount(el, target * eased);
            if (t < 1) {
                countFrames.set(el, requestAnimationFrame(step));
            } else {
                el.textContent = formatCount(el, target);
                countFrames.delete(el);
            }
        };
        countFrames.set(el, requestAnimationFrame(step));
    };

    const io = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            run(entry.target);
            io.unobserve(entry.target);
        });
    }, { threshold: 0.4 });
    els.forEach((el) => io.observe(el));
})();

/* ---------- 5. Header menebal saat digulir ---------- */
(() => {
    const header = document.querySelector('.site-header');
    if (!header) return;
    const apply = () => header.classList.toggle('is-scrolled', window.scrollY > 8);
    apply();
    window.addEventListener('scroll', apply, { passive: true });
})();

/* ---------- 6. Navigasi dengan penanda cair ---------- */
$$('[data-liquid-nav]').forEach((nav) => {
    const chips = $$(':scope > .chip', nav);
    if (!chips.length) return;

    const pill = document.createElement('span');
    pill.className = 'liquid-pill';
    pill.dataset.ready = 'false';
    pill.setAttribute('aria-hidden', 'true');
    nav.prepend(pill);

    const move = (chip) => {
        if (!chip) { pill.style.setProperty('--pw', '0px'); return; }
        pill.style.setProperty('--px', `${chip.offsetLeft}px`);
        pill.style.setProperty('--py', `${chip.offsetTop}px`);
        pill.style.setProperty('--pw', `${chip.offsetWidth}px`);
        pill.style.setProperty('--ph', `${chip.offsetHeight}px`);
    };
    const active = () => chips.find((c) => c.getAttribute('aria-current') === 'true') ?? null;

    move(active());
    requestAnimationFrame(() => { pill.dataset.ready = 'true'; });
    active()?.scrollIntoView?.({ inline: 'center', block: 'nearest', behavior: 'auto' });

    if (finePointer) {
        chips.forEach((c) => c.addEventListener('pointerenter', () => move(c)));
        nav.addEventListener('pointerleave', () => move(active()));
    }
    chips.forEach((c) => c.addEventListener('focus', () => move(c)));
    nav.addEventListener('focusout', () => move(active()));
    window.addEventListener('resize', () => move(active()), { passive: true });
});

/* ---------- 7. Toast ---------- */
$$('[data-toast]').forEach((toast) => {
    const close = () => {
        if (toast.classList.contains('is-leaving')) return;
        toast.classList.add('is-leaving');
        setTimeout(() => toast.remove(), reduceMotion ? 0 : 420);
    };
    toast.querySelector('[data-toast-close]')?.addEventListener('click', close);
    toast.addEventListener('keydown', (e) => { if (e.key === 'Escape') close(); });

    if (toast.dataset.toast === 'auto') {
        let timer = setTimeout(close, 6500);
        const hold = () => clearTimeout(timer);
        const resume = () => { timer = setTimeout(close, 2500); };
        toast.addEventListener('pointerenter', hold);
        toast.addEventListener('pointerleave', resume);
        toast.addEventListener('focusin', hold);
        toast.addEventListener('focusout', resume);
    }
});

/* ---------- 8. Lihat/sembunyikan password ---------- */
$$('input[type="password"]').forEach((input) => {
    if (input.closest('.pw-wrap')) return;

    const wrap = document.createElement('div');
    wrap.className = 'pw-wrap';
    if (input.classList.contains('mt-1')) { input.classList.remove('mt-1'); wrap.classList.add('mt-1'); }
    input.replaceWith(wrap);
    wrap.appendChild(input);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle';
    btn.textContent = 'Lihat';
    btn.setAttribute('aria-pressed', 'false');
    btn.setAttribute('aria-label', 'Tampilkan password');
    btn.addEventListener('click', () => {
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Sembunyi' : 'Lihat';
        btn.setAttribute('aria-pressed', String(show));
        btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    });
    wrap.appendChild(btn);
});

/* ---------- 9. Cegah kirim ganda dan beri umpan balik ---------- */
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (!(form instanceof HTMLFormElement) || e.defaultPrevented || form.hasAttribute('data-no-lock')) return;

    const submitter = e.submitter instanceof HTMLElement ? e.submitter : form.querySelector('button[type="submit"], button:not([type])');
    if (!submitter || submitter.classList.contains('is-loading')) return;

    submitter.classList.add('is-loading');
    submitter.setAttribute('aria-busy', 'true');
    const spinner = document.createElement('span');
    spinner.className = 'btn-spinner';
    spinner.setAttribute('aria-hidden', 'true');
    submitter.prepend(spinner);

    const release = () => {
        submitter.classList.remove('is-loading');
        submitter.removeAttribute('aria-busy');
        spinner.remove();
    };
    setTimeout(release, 10000); // cadangan bila server lambat
    window.addEventListener('pageshow', (ev) => { if (ev.persisted) release(); }, { once: true });
});
