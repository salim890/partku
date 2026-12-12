/**
 * PartKu Interactive UI Systems:
 * - Toast Feedback Stack
 * - Skeleton Shimmer Media Loader
 * - Command Palette (Ctrl+K / Cmd+K)
 * - Side Drawer (Live Mini Cart & Quick Detail)
 * - Bottom Sheet (Mobile Menu / Quick Filter / Promo)
 * - Anchored Popover (Account / Info Popovers)
 */

const csrfToken = () =>
    document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

const STATIC_COMMANDS = [
    { title: 'Beranda PartKu', subtitle: 'Halaman utama & promo terbaru', icon: 'bi-house-door-fill', url: '/' },
    { title: 'Katalog Sparepart', subtitle: 'Jelajahi seluruh suku cadang Honda', icon: 'bi-grid-fill', url: '/katalog' },
    { title: 'Diagram Part Interaktif', subtitle: 'Cari kode part per komponen motor', icon: 'bi-diagram-3-fill', url: '/diagram' },
    { title: 'Konsultasi Mekanik Gratis', subtitle: 'Diagnosa keluhan motor & live chat', icon: 'bi-chat-dots-fill', url: '/konsultasi' },
    { title: 'Lacak Pesanan', subtitle: 'Cek status pembayaran & nomor resi', icon: 'bi-truck', url: '/lacak-pesanan' },
    { title: 'Keranjang Belanja', subtitle: 'Lihat ringkasan item & checkout', icon: 'bi-cart3', url: '/keranjang' },
    { title: 'FAQ / Pusat Bantuan', subtitle: 'Pertanyaan seputar keaslian & pengiriman', icon: 'bi-question-circle-fill', url: '/faq' },
    { title: 'Kebijakan Privasi & Syarat', subtitle: 'Perlindungan data & garansi transaksi', icon: 'bi-shield-check', url: '/kebijakan-privasi' },
    { title: 'Kontak Resmi PartKu', subtitle: 'WhatsApp, email, & jam operasional', icon: 'bi-telephone-fill', url: '/kontak' },
];

/* ==========================================================================
   TOAST NOTIFICATION SYSTEM
   ========================================================================== */
export const PartKuToast = {
    show(message, type = 'success', duration = 4200) {
        const stack = document.getElementById('partkuToastStack');
        if (!stack || !message) return;

        const iconMap = {
            success: 'bi-check-circle-fill text-success',
            error: 'bi-exclamation-triangle-fill text-danger',
            info: 'bi-info-circle-fill text-primary',
        };

        const toast = document.createElement('div');
        toast.className = 'partku-toast glass-panel';
        toast.innerHTML = `
            <i class="bi ${iconMap[type] || iconMap.info} fs-5 mt-1"></i>
            <div class="flex-grow-1 small fw-semibold text-dark">${escapeHtml(message)}</div>
            <button type="button" class="btn-close btn-close-sm ms-2" aria-label="Tutup"></button>
        `;

        const closeBtn = toast.querySelector('.btn-close');
        const removeToast = () => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-8px)';
            setTimeout(() => toast.remove(), 220);
        };
        closeBtn.addEventListener('click', removeToast);

        stack.appendChild(toast);
        setTimeout(removeToast, duration);
    },
};

/* ==========================================================================
   SKELETON SHIMMER IMAGE LOADER
   ========================================================================== */
export function initSkeletonMedia() {
    document.querySelectorAll('.media-shimmer-wrap').forEach((wrap) => {
        const img = wrap.querySelector('img.shimmer-img');
        if (!img) {
            wrap.classList.add('is-loaded');
            return;
        }
        const markLoaded = () => wrap.classList.add('is-loaded');
        if (img.complete && img.naturalWidth > 0) {
            markLoaded();
        } else {
            img.addEventListener('load', markLoaded, { once: true });
            img.addEventListener('error', markLoaded, { once: true });
        }
    });
}

/* ==========================================================================
   OVERLAY MANAGER (BACKDROP, LENIS LOCK, ESCAPE)
   ========================================================================== */
function setBackdropState(open) {
    const backdrop = document.getElementById('partkuGlobalBackdrop');
    if (!backdrop) return;
    backdrop.classList.toggle('is-open', open);
    if (window.PartKuLenis) {
        open ? window.PartKuLenis.stop() : window.PartKuLenis.start();
    }
}

export function closeAllOverlays() {
    document.querySelectorAll('.partku-cmdk-dialog.is-open, .partku-side-drawer.is-open, .partku-bottom-sheet.is-open')
        .forEach((el) => el.classList.remove('is-open'));
    document.querySelectorAll('.partku-popover.is-open')
        .forEach((el) => el.classList.remove('is-open'));
    setBackdropState(false);
}

/* ==========================================================================
   COMMAND PALETTE (CTRL+K / CMD+K)
   ========================================================================== */
function initCommandPalette() {
    const dialog = document.getElementById('partkuCmdkDialog');
    const input = document.getElementById('partkuCmdkInput');
    const resultsBox = document.getElementById('partkuCmdkResults');
    if (!dialog || !input || !resultsBox) return;

    let cachedProducts = null;
    let activeIndex = -1;
    let searchTimer = null;

    const renderShimmer = () => {
        resultsBox.innerHTML = Array.from({ length: 4 })
            .map(
                () => `
            <div class="d-flex align-items-center gap-3 p-2 mb-2">
                <div class="skeleton-box rounded-3" style="width:42px;height:42px;"></div>
                <div class="flex-grow-1">
                    <div class="skeleton-box skeleton-line mb-2" style="width:65%;"></div>
                    <div class="skeleton-box skeleton-line" style="width:38%;height:9px;"></div>
                </div>
            </div>`
            )
            .join('');
    };

    const renderResults = (query = '', products = []) => {
        const q = query.trim().toLowerCase();
        const navMatches = STATIC_COMMANDS.filter(
            (item) =>
                !q ||
                item.title.toLowerCase().includes(q) ||
                item.subtitle.toLowerCase().includes(q)
        ).slice(0, q ? 4 : 5);

        const prodMatches = products.slice(0, 6);
        let html = '';

        if (prodMatches.length > 0) {
            html += `<div class="px-2 py-1 small fw-bold text-muted font-mono-tech">SPAREPART HONDA</div>`;
            html += prodMatches
                .map(
                    (p) => `
                <a href="${escapeHtml(p.url)}" class="cmdk-item">
                    <div class="d-flex align-items-center gap-3 overflow-hidden">
                        <img src="${escapeHtml(p.image_url)}" alt="${escapeHtml(p.name)}" class="rounded-3 border bg-white p-1" style="width:42px;height:42px;object-fit:contain;flex-shrink:0;">
                        <div class="overflow-hidden">
                            <div class="fw-bold text-truncate">${escapeHtml(p.name)}</div>
                            <div class="small text-muted font-mono-tech text-truncate">${escapeHtml(p.part_number)} • ${escapeHtml(p.category)}</div>
                        </div>
                    </div>
                    <div class="text-end flex-shrink-0">
                        <div class="fw-bold text-danger small">${escapeHtml(p.formatted_price)}</div>
                        <span class="badge bg-light text-dark border" style="font-size:0.65rem;">Stok ${Number(p.total_stock ?? p.stock)}</span>
                    </div>
                </a>`
                )
                .join('');
        }

        if (navMatches.length > 0) {
            html += `<div class="px-2 pt-2 pb-1 small fw-bold text-muted font-mono-tech">NAVIGASI CEPAT</div>`;
            html += navMatches
                .map(
                    (item) => `
                <a href="${escapeHtml(item.url)}" class="cmdk-item">
                    <div class="d-flex align-items-center gap-3">
                        <span class="m3-icon-badge"><i class="bi ${item.icon}"></i></span>
                        <div>
                            <div class="fw-bold">${escapeHtml(item.title)}</div>
                            <div class="small text-muted">${escapeHtml(item.subtitle)}</div>
                        </div>
                    </div>
                    <i class="bi bi-arrow-return-left text-muted"></i>
                </a>`
                )
                .join('');
        }

        if (!html) {
            html = `
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-search fs-2 d-block mb-2 opacity-50"></i>
                    <div class="fw-bold">Tidak ada hasil untuk "${escapeHtml(query)}"</div>
                    <a href="/katalog?search=${encodeURIComponent(query)}" class="btn btn-sm btn-danger rounded-pill mt-3 px-4">Cari di Katalog</a>
                </div>`;
        }

        resultsBox.innerHTML = html;
        activeIndex = -1;
    };

    const loadProducts = async (query = '') => {
        if (!query.trim() && cachedProducts) {
            renderResults('', cachedProducts);
            return;
        }
        renderShimmer();
        try {
            const url = query.trim()
                ? `/api/v1/products?q=${encodeURIComponent(query.trim())}&limit=8`
                : `/api/v1/products?limit=6`;
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const json = await res.json();
            const products = json.data || [];
            if (!query.trim()) cachedProducts = products;
            renderResults(query, products);
        } catch {
            renderResults(query, []);
        }
    };

    window.openCommandPalette = () => {
        closeAllOverlays();
        dialog.classList.add('is-open');
        setBackdropState(true);
        setTimeout(() => input.focus(), 60);
        loadProducts(input.value);
    };

    window.closeCommandPalette = () => {
        dialog.classList.remove('is-open');
        setBackdropState(false);
    };

    input.addEventListener('input', () => {
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => loadProducts(input.value), 180);
    });

    input.addEventListener('keydown', (e) => {
        const items = Array.from(resultsBox.querySelectorAll('.cmdk-item'));
        if (!items.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIndex = (activeIndex + 1) % items.length;
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIndex = (activeIndex - 1 + items.length) % items.length;
        } else if (e.key === 'Enter' && activeIndex >= 0 && items[activeIndex]) {
            e.preventDefault();
            window.location.href = items[activeIndex].getAttribute('href');
            return;
        }
        items.forEach((it, idx) => it.classList.toggle('is-selected', idx === activeIndex));
        if (activeIndex >= 0 && items[activeIndex]) {
            items[activeIndex].scrollIntoView({ block: 'nearest' });
        }
    });

    document.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            if (dialog.classList.contains('is-open')) {
                window.closeCommandPalette();
            } else {
                window.openCommandPalette();
            }
        } else if (e.key === 'Escape') {
            closeAllOverlays();
        }
    });
}

/* ==========================================================================
   SIDE DRAWER (INCLUDING LIVE CART DRAWER)
   ========================================================================== */
export function updateCartBadges(count) {
    document.querySelectorAll('.js-cart-badge').forEach((badge) => {
        badge.textContent = count;
        badge.classList.toggle('d-none', Number(count) <= 0);
    });
}

async function refreshCartDrawer() {
    const body = document.getElementById('cartDrawerBody');
    const totalEl = document.getElementById('cartDrawerTotal');
    const checkoutBtn = document.getElementById('cartDrawerCheckoutBtn');
    if (!body) return;

    body.innerHTML = Array.from({ length: 3 })
        .map(
            () => `
        <div class="d-flex gap-3 p-3 rounded-4 border bg-white mb-2">
            <div class="skeleton-box rounded-3" style="width:60px;height:60px;"></div>
            <div class="flex-grow-1">
                <div class="skeleton-box skeleton-line mb-2" style="width:75%;"></div>
                <div class="skeleton-box skeleton-line" style="width:45%;"></div>
            </div>
        </div>`
        )
        .join('');

    try {
        const res = await fetch('/keranjang/ringkasan', { headers: { Accept: 'application/json' } });
        const data = await res.json();
        updateCartBadges(data.count || 0);
        if (totalEl) totalEl.textContent = data.formatted_total || 'Rp 0';
        if (checkoutBtn) checkoutBtn.classList.toggle('disabled', !data.items || data.items.length === 0);

        if (!data.items || data.items.length === 0) {
            body.innerHTML = `
                <div class="text-center py-5 my-auto">
                    <i class="bi bi-cart-x text-muted opacity-50" style="font-size:3.5rem;"></i>
                    <h6 class="fw-bold mt-3">Keranjang Belanja Kosong</h6>
                    <p class="small text-muted mb-3">Temukan suku cadang Honda original untuk motormu.</p>
                    <a href="/katalog" class="btn btn-danger btn-sm rounded-pill px-4 fw-bold">Jelajahi Katalog</a>
                </div>`;
            return;
        }

        body.innerHTML = data.items
            .map(
                (item) => `
            <div class="m3-surface-card p-3 mb-2 d-flex gap-3 align-items-center">
                <img src="${escapeHtml(item.image_url)}" alt="${escapeHtml(item.name)}" class="rounded-3 border bg-white p-1" style="width:62px;height:62px;object-fit:contain;flex-shrink:0;">
                <div class="flex-grow-1 overflow-hidden">
                    <a href="${escapeHtml(item.detail_url)}" class="fw-bold text-dark text-decoration-none d-block text-truncate small">${escapeHtml(item.name)}</a>
                    ${item.variant_name ? `<span class="badge bg-light text-dark border mb-1">${escapeHtml(item.variant_name)}</span>` : ''}
                    <div class="text-danger fw-bold small">${escapeHtml(item.formatted_price)}</div>
                    <div class="d-flex align-items-center gap-2 mt-2">
                        <button type="button" class="btn btn-light border btn-sm px-2 py-0 js-drawer-qty" data-url="${escapeHtml(item.update_url)}" data-qty="${item.qty - 1}">-</button>
                        <span class="small fw-bold px-1">${item.qty}</span>
                        <button type="button" class="btn btn-light border btn-sm px-2 py-0 js-drawer-qty" data-url="${escapeHtml(item.update_url)}" data-qty="${item.qty + 1}">+</button>
                        <button type="button" class="btn btn-link text-danger btn-sm ms-auto p-0 js-drawer-remove" data-url="${escapeHtml(item.remove_url)}" title="Hapus"><i class="bi bi-trash"></i></button>
                    </div>
                </div>
            </div>`
            )
            .join('');

        body.querySelectorAll('.js-drawer-qty').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const resUpdate = await fetch(btn.dataset.url, {
                    method: 'PUT',
                    headers: {
                        'Content-Type': 'application/json',
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: JSON.stringify({ qty: Number(btn.dataset.qty) }),
                });
                const json = await resUpdate.json();
                if (json.status === 'success') {
                    PartKuToast.show(json.message, 'success');
                    refreshCartDrawer();
                } else {
                    PartKuToast.show(json.message || 'Gagal memperbarui keranjang.', 'error');
                }
            });
        });

        body.querySelectorAll('.js-drawer-remove').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const resDel = await fetch(btn.dataset.url, {
                    method: 'DELETE',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                });
                const json = await resDel.json();
                if (json.status === 'success') {
                    PartKuToast.show(json.message, 'info');
                    refreshCartDrawer();
                }
            });
        });
    } catch {
        body.innerHTML = `<div class="alert alert-danger small">Gagal memuat data keranjang.</div>`;
    }
}

function initDrawersAndSheets() {
    window.openSideDrawer = (id = 'cartSideDrawer') => {
        closeAllOverlays();
        const drawer = document.getElementById(id);
        if (!drawer) return;
        drawer.classList.add('is-open');
        setBackdropState(true);
        if (id === 'cartSideDrawer') refreshCartDrawer();
    };

    window.closeSideDrawer = (id) => {
        const drawer = id ? document.getElementById(id) : document.querySelector('.partku-side-drawer.is-open');
        if (drawer) drawer.classList.remove('is-open');
        setBackdropState(false);
    };

    window.openBottomSheet = (id) => {
        closeAllOverlays();
        const sheet = document.getElementById(id);
        if (!sheet) return;
        sheet.classList.add('is-open');
        setBackdropState(true);
    };

    window.closeBottomSheet = (id) => {
        const sheet = id ? document.getElementById(id) : document.querySelector('.partku-bottom-sheet.is-open');
        if (sheet) sheet.classList.remove('is-open');
        setBackdropState(false);
    };

    const backdrop = document.getElementById('partkuGlobalBackdrop');
    if (backdrop) {
        backdrop.addEventListener('click', closeAllOverlays);
    }

    // Intercept AJAX add-to-cart forms when marked with .js-ajax-cart
    document.querySelectorAll('form.js-ajax-cart').forEach((form) => {
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const submitBtn = form.querySelector('button[type="submit"]');
            if (submitBtn) submitBtn.disabled = true;

            try {
                const formData = new FormData(form);
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-CSRF-TOKEN': csrfToken(),
                    },
                    body: formData,
                });
                const json = await res.json();
                if (res.ok && json.status === 'success') {
                    if (json.summary) updateCartBadges(json.summary.count);
                    PartKuToast.show(json.message, 'success');
                    window.openSideDrawer('cartSideDrawer');
                } else {
                    PartKuToast.show(json.message || 'Stok tidak mencukupi.', 'error');
                }
            } catch {
                form.submit();
            } finally {
                if (submitBtn) submitBtn.disabled = false;
            }
        });
    });
}

/* ==========================================================================
   ANCHORED POPOVER
   ========================================================================== */
function initAnchoredPopovers() {
    window.toggleAnchoredPopover = (triggerEl, popoverId) => {
        const popover = document.getElementById(popoverId);
        if (!popover || !triggerEl) return;

        const isAlreadyOpen = popover.classList.contains('is-open');
        document.querySelectorAll('.partku-popover.is-open').forEach((p) => p.classList.remove('is-open'));
        if (isAlreadyOpen) return;

        const rect = triggerEl.getBoundingClientRect();
        popover.style.visibility = 'hidden';
        popover.classList.add('is-open');

        const popRect = popover.getBoundingClientRect();
        let top = rect.bottom + 10;
        let left = rect.right - popRect.width;

        if (left < 12) left = 12;
        if (left + popRect.width > window.innerWidth - 12) {
            left = window.innerWidth - popRect.width - 12;
        }
        if (top + popRect.height > window.innerHeight - 16) {
            top = Math.max(12, rect.top - popRect.height - 10);
        }

        popover.style.top = `${top}px`;
        popover.style.left = `${left}px`;
        popover.style.visibility = '';
    };

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.partku-popover') && !e.target.closest('[data-popover-trigger]')) {
            document.querySelectorAll('.partku-popover.is-open').forEach((p) => p.classList.remove('is-open'));
        }
    });
}

function escapeHtml(value) {
    const div = document.createElement('div');
    div.textContent = String(value ?? '');
    return div.innerHTML;
}

export function initPopupsAndUI() {
    window.PartKuToast = PartKuToast;
    initSkeletonMedia();
    initCommandPalette();
    initDrawersAndSheets();
    initAnchoredPopovers();

    // Navbar scroll compact state
    const nav = document.getElementById('partkuFloatingNav');
    if (nav) {
        const onScroll = () => nav.classList.toggle('is-scrolled', window.scrollY > 24);
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }
}
