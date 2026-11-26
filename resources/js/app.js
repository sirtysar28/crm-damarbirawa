import Chart from 'chart.js/auto';

/* ============================================================
   DAMARBIRAWA CRM — Frontend engine
   Spinner loaders, captcha, OTP, count-up, charts, venn
   ============================================================ */

/* ------------------------------------------------------------
   1) TOASTS
   ------------------------------------------------------------ */
function toast(message, type = 'success') {
    let container = document.getElementById('toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'toast-container';
        document.body.appendChild(container);
    }
    const colors = {
        success: 'text-emerald-400',
        error: 'text-rose-400',
        info: 'text-brand-300',
    };
    const el = document.createElement('div');
    el.className = 'toast';
    el.innerHTML = `
        <svg class="w-5 h-5 flex-none ${colors[type] ?? colors.info}" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            ${type === 'error'
                ? '<path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>'
                : '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75 11.25 15 15 9M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/>'}
        </svg>
        <span class="text-slate-200">${message}</span>`;
    container.appendChild(el);
    setTimeout(() => {
        el.style.transition = 'opacity .4s ease, transform .4s ease';
        el.style.opacity = '0';
        el.style.transform = 'translateX(24px)';
        setTimeout(() => el.remove(), 420);
    }, 3800);
}
window.toast = toast;

/* ------------------------------------------------------------
   2) SPINNER LOADERS 🌀
   ------------------------------------------------------------ */

/* (a) Global page loader — tampil saat navigasi antar halaman */
const PageLoader = {
    show() {
        document.getElementById('page-loader')?.classList.add('show');
    },
    hide() {
        document.getElementById('page-loader')?.classList.remove('show');
    },
};

// Sembunyikan loader saat halaman selesai dimuat
window.addEventListener('load', () => PageLoader.hide());
document.addEventListener('DOMContentLoaded', () => PageLoader.hide());

// Tampilkan loader saat klik link internal (bukan #, target=_blank, atau tombol)
document.addEventListener('click', (e) => {
    const a = e.target.closest('a');
    if (!a) return;
    const href = a.getAttribute('href') ?? '';
    if (a.target === '_blank' || a.hasAttribute('download') || href.startsWith('#') ||
        href.startsWith('http') || href.startsWith('mailto') || href.startsWith('tel') ||
        a.dataset.noLoader !== undefined) return;
    PageLoader.show();
    // Safety: hide again if page is cached (bfcache)
    setTimeout(() => PageLoader.hide(), 6000);
});
window.addEventListener('pageshow', (e) => { if (e.persisted) PageLoader.hide(); });

/* (b) Button loading state — semua form submit otomatis menampilkan spinner */
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.noLoader !== undefined) return;

    const submitter = e.submitter ?? form.querySelector('button[type="submit"], button:not([type])');
    const btn = submitter instanceof HTMLButtonElement ? submitter : null;

    if (btn && !btn.classList.contains('btn-loading')) {
        btn.classList.add('btn-loading');
        btn.setAttribute('aria-busy', 'true');
    } else if (!btn) {
        // Form tanpa tombol (mis. enter key) → pakai global loader
        PageLoader.show();
    }
});
// Reset state tombol saat kembali (validasi gagal / bfcache)
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-loading').forEach((b) => b.classList.remove('btn-loading'));
});

/* (c) AJAX loader — intercept fetch, tampilkan overlay untuk request POST/PUT/DELETE */
let ajaxCount = 0;
const origFetch = window.fetch;
window.fetch = function (...args) {
    const method = (args[1]?.method ?? 'GET').toUpperCase();
    const isAjax = typeof args[0] === 'string' && args[0].includes('/captcha') ? false : method !== 'GET';
    if (isAjax) {
        ajaxCount++;
        PageLoader.show();
    }
    return origFetch.apply(this, args).finally(() => {
        if (isAjax) {
            ajaxCount = Math.max(0, ajaxCount - 1);
            if (ajaxCount === 0) setTimeout(() => PageLoader.hide(), 250);
        }
    });
};
window.PageLoader = PageLoader;

/* Helper: tombol dengan spinner manual */
window.withSpinner = async (btn, fn) => {
    if (btn.classList.contains('btn-loading')) return;
    btn.classList.add('btn-loading');
    try { return await fn(); }
    finally { btn.classList.remove('btn-loading'); }
};

/* ------------------------------------------------------------
   3) CAPTCHA — refresh tanpa reload (dengan spinner di tombol)
   ------------------------------------------------------------ */
document.addEventListener('click', async (e) => {
    const btn = e.target.closest('#refresh-captcha');
    if (!btn) return;
    e.preventDefault();
    await withSpinner(btn, async () => {
        try {
            const res = await fetch(btn.dataset.url, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            if (res.ok) {
                const { image } = await res.json();
                const img = document.getElementById('captcha-image');
                img.style.opacity = '0.2';
                setTimeout(() => { img.src = image; img.style.opacity = '1'; }, 160);
                const input = document.getElementById('captcha-input');
                input.value = '';
                input.focus();
            }
        } catch { toast('Gagal memuat captcha ulang.', 'error'); }
    });
});

/* ------------------------------------------------------------
   4) OTP — auto-advance, paste, countdown, resend
   ------------------------------------------------------------ */
function initOtp() {
    const boxes = [...document.querySelectorAll('.otp-box')];
    if (!boxes.length) return;

    boxes.forEach((box, i) => {
        box.addEventListener('input', () => {
            box.value = box.value.replace(/\D/g, '').slice(0, 1);
            box.classList.toggle('filled', box.value !== '');
            if (box.value && i < boxes.length - 1) boxes[i + 1].focus();
            if (boxes.every((b) => b.value !== '')) document.getElementById('otp-form')?.requestSubmit();
        });
        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && i > 0) boxes[i - 1].focus();
        });
        box.addEventListener('paste', (e) => {
            e.preventDefault();
            const digits = (e.clipboardData.getData('text').match(/\d/g) ?? []).slice(0, 6);
            digits.forEach((d, j) => { if (boxes[j]) { boxes[j].value = d; boxes[j].classList.add('filled'); } });
            if (digits.length === 6) document.getElementById('otp-form')?.requestSubmit();
            else boxes[Math.min(digits.length, 5)]?.focus();
        });
    });

    // Gabungkan digit dari semua kotak ke hidden input sebelum submit
    const form = document.getElementById('otp-form');
    form?.addEventListener('submit', () => {
        document.getElementById('otp-hidden').value = boxes.map((b) => b.value).join('');
    });

    // Shake saat error
    if (document.querySelector('.otp-box.shake-auto')) {
        boxes.forEach((b) => b.classList.add('shake'));
        setTimeout(() => boxes.forEach((b) => b.classList.remove('shake')), 600);
    }

    // Countdown timer
    const countdownEl = document.getElementById('otp-countdown');
    const resendBtn = document.getElementById('otp-resend');
    if (countdownEl) {
        let seconds = parseInt(countdownEl.dataset.seconds ?? '60', 10);
        const tick = setInterval(() => {
            seconds--;
            const m = String(Math.floor(seconds / 60)).padStart(2, '0');
            const s = String(seconds % 60).padStart(2, '0');
            countdownEl.textContent = `${m}:${s}`;
            if (seconds <= 0) {
                clearInterval(tick);
                if (resendBtn) {
                    resendBtn.disabled = false;
                    resendBtn.classList.remove('opacity-50', 'pointer-events-none');
                }
            }
        }, 1000);
    }

    // Resend dengan spinner
    resendBtn?.addEventListener('click', () => withSpinner(resendBtn, () => resendBtn.closest('form')?.requestSubmit()));
}

/* ------------------------------------------------------------
   5) COUNT-UP — angka statistik beranimasi
   ------------------------------------------------------------ */
function countUp(el, target, { duration = 1400, prefix = '', suffix = '', decimals = 0 } = {}) {
    const start = performance.now();
    const format = (v) => prefix + Number(v.toFixed(decimals)).toLocaleString('id-ID', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
    const step = (now) => {
        const p = Math.min((now - start) / duration, 1);
        const eased = 1 - Math.pow(1 - p, 3); // easeOutCubic
        el.textContent = format(target * eased);
        if (p < 1) requestAnimationFrame(step);
    };
    requestAnimationFrame(step);
}

function initCountUps() {
    const els = document.querySelectorAll('[data-countup]');
    if (!els.length) return;
    const observer = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (!entry.isIntersecting) return;
            const el = entry.target;
            observer.unobserve(el);
            countUp(el, parseFloat(el.dataset.countup), {
                prefix: el.dataset.prefix ?? '',
                suffix: el.dataset.suffix ?? '',
                decimals: parseInt(el.dataset.decimals ?? '0', 10),
            });
        });
    }, { threshold: 0.4 });
    els.forEach((el) => observer.observe(el));
}

/* ------------------------------------------------------------
   6) BAR CHART (Chart.js) — revenue vs expense
   ------------------------------------------------------------ */
function initBarChart() {
    const canvas = document.getElementById('revenue-chart');
    if (!canvas) return;
    const data = JSON.parse(canvas.dataset.chart);
    const overlay = document.getElementById('chart-loading');

    new Chart(canvas, {
        type: 'bar',
        data: {
            labels: data.labels,
            datasets: [
                {
                    label: 'Pendapatan',
                    data: data.revenue,
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 320);
                        g.addColorStop(0, 'rgba(91, 112, 246, 0.95)');
                        g.addColorStop(1, 'rgba(91, 112, 246, 0.25)');
                        return g;
                    },
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 26,
                },
                {
                    label: 'Pengeluaran',
                    data: data.expense,
                    backgroundColor: (ctx) => {
                        const g = ctx.chart.ctx.createLinearGradient(0, 0, 0, 320);
                        g.addColorStop(0, 'rgba(34, 211, 238, 0.9)');
                        g.addColorStop(1, 'rgba(34, 211, 238, 0.2)');
                        return g;
                    },
                    borderRadius: 8,
                    borderSkipped: false,
                    maxBarThickness: 26,
                },
            ],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: {
                duration: 1300,
                easing: 'easeOutQuart',
                delay: (ctx) => ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * 55 : 0,
            },
            plugins: {
                legend: { labels: { color: '#64748b', usePointStyle: true, pointStyle: 'circle', boxWidth: 7, padding: 18, font: { family: 'Inter' } } },
                tooltip: {
                    backgroundColor: '#111a33',
                    borderColor: 'rgba(255,255,255,0.1)',
                    borderWidth: 1,
                    titleFont: { family: 'Sora' },
                    bodyFont: { family: 'Inter' },
                    padding: 12,
                    callbacks: {
                        label: (ctx) => ` ${ctx.dataset.label}: Rp ${Number(ctx.parsed.y).toLocaleString('id-ID')}`,
                    },
                },
            },
            scales: {
                x: { grid: { display: false }, ticks: { color: '#64748b', font: { family: 'Inter', size: 11 } } },
                y: {
                    grid: { color: 'rgba(15,23,42,0.06)' },
                    ticks: {
                        color: '#64748b', font: { family: 'Inter', size: 11 },
                        callback: (v) => v >= 1_000_000_000 ? (v / 1_000_000_000) + ' M' : v >= 1_000_000 ? (v / 1_000_000) + ' jt' : v >= 1000 ? (v / 1000) + ' rb' : v,
                    },
                },
            },
        },
    });

    // Lepas overlay loading setelah animasi chart selesai
    setTimeout(() => overlay?.classList.add('done'), 1600);
}

/* ------------------------------------------------------------
   7) VENN DIAGRAM — animasi staggered
   ------------------------------------------------------------ */
function initVenn() {
    const svg = document.getElementById('venn-diagram');
    if (!svg) return;
    setTimeout(() => svg.classList.add('venn-ready'), 300);
}

/* ------------------------------------------------------------
   8) DELETE CONFIRM MODAL
   ------------------------------------------------------------ */
document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-confirm-delete]');
    if (!btn) return;
    e.preventDefault();
    if (confirm(btn.dataset.confirmDelete)) {
        btn.closest('form')?.submit();
        PageLoader.show();
    }
});

/* ------------------------------------------------------------
   9) INVOICE ITEM ROWS — dynamic add/remove + live total
   ------------------------------------------------------------ */
function initInvoiceItems() {
    const container = document.getElementById('items-container');
    if (!container) return;

    const renumber = () => container.querySelectorAll('.item-row .row-num').forEach((n, i) => (n.textContent = i + 1));

    container.addEventListener('click', (e) => {
        if (e.target.closest('.remove-item')) {
            const rows = container.querySelectorAll('.item-row');
            if (rows.length > 1) e.target.closest('.item-row').remove();
            renumber();
            computeTotals();
        }
    });

    const computeTotals = () => {
        let subtotal = 0;
        container.querySelectorAll('.item-row').forEach((row) => {
            const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
            const price = parseFloat(row.querySelector('.item-price').value) || 0;
            subtotal += qty * price;
        });
        const taxPercent = parseFloat(document.getElementById('tax_percent')?.value) || 0;
        const discount = parseFloat(document.getElementById('discount')?.value) || 0;
        const taxAmount = (subtotal - discount) * taxPercent / 100;

        const fmt = (v) => 'Rp ' + v.toLocaleString('id-ID', { maximumFractionDigits: 0 });
        const el = (id) => document.getElementById(id);
        if (el('sum-subtotal')) {
            el('sum-subtotal').textContent = fmt(subtotal);
            el('sum-tax').textContent = fmt(taxAmount);
            el('sum-total').textContent = fmt(subtotal - discount + taxAmount);
        }
    };

    container.addEventListener('input', computeTotals);
    ['tax_percent', 'discount'].forEach((id) => document.getElementById(id)?.addEventListener('input', computeTotals));

    document.getElementById('add-item')?.addEventListener('click', () => {
        const template = document.getElementById('item-template');
        const clone = template.content.cloneNode(true);
        container.appendChild(clone);
        renumber();
        computeTotals();
    });

    renumber();
    computeTotals();
}

/* ------------------------------------------------------------
   10) PASSWORD PEEK 👁️ — tombol intip otomatis di semua input password
   ------------------------------------------------------------ */
const EYE_SVG = `<svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z"/></svg>`;
const EYE_OFF_SVG = `<svg fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243"/></svg>`;

function initPasswordPeek(root = document) {
    root.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.dataset.peekReady || input.closest('.password-peek-wrap')) return;
        input.dataset.peekReady = '1';

        const wrapper = document.createElement('div');
        wrapper.className = 'password-peek-wrap relative';
        input.parentNode.insertBefore(wrapper, input);
        wrapper.appendChild(input);
        input.classList.add('!pr-11');

        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'password-peek';
        btn.setAttribute('aria-label', 'Tampilkan password');
        btn.title = 'Intip password';
        btn.innerHTML = EYE_SVG;
        wrapper.appendChild(btn);

        btn.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.classList.toggle('active', show);
            btn.innerHTML = show ? EYE_OFF_SVG : EYE_SVG;
            btn.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
            btn.title = show ? 'Sembunyikan password' : 'Intip password';
            // pertahankan posisi kursor
            const pos = input.selectionStart;
            input.focus();
            try { input.setSelectionRange(pos, pos); } catch {}
        });
    });
}

/* ------------------------------------------------------------
   INIT
   ------------------------------------------------------------ */
document.addEventListener('DOMContentLoaded', () => {
    initPasswordPeek();
    initOtp();
    initCountUps();
    initBarChart();
    initVenn();
    initInvoiceItems();

    // First paint initial page load loader (index.html-level handled by layout)
    const initial = document.getElementById('initial-loader');
    if (initial) {
        initial.classList.add('show');
        requestAnimationFrame(() => requestAnimationFrame(() => initial.classList.remove('show')));
    }
});
