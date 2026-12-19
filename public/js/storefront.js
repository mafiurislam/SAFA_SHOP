document.addEventListener('DOMContentLoaded', () => {
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    // Mega menu toggle
    const megaTrigger = document.getElementById('pmMegaTrigger');
    const megaDropdown = document.getElementById('pmMegaDropdown');
    if (megaTrigger && megaDropdown) {
        megaTrigger.addEventListener('click', (e) => {
            e.stopPropagation();
            megaDropdown.classList.toggle('open');
        });
        document.addEventListener('click', (e) => {
            if (!megaDropdown.contains(e.target) && !megaTrigger.contains(e.target)) {
                megaDropdown.classList.remove('open');
            }
        });
        document.querySelectorAll('.pm-mega-cat-item').forEach((item) => {
            item.addEventListener('mouseenter', () => {
                const targetId = item.getAttribute('data-target');
                document.querySelectorAll('.pm-mega-cat-item').forEach((el) => el.classList.remove('active'));
                document.querySelectorAll('.pm-mega-pane').forEach((pane) => pane.classList.remove('active'));
                item.classList.add('active');
                document.getElementById(targetId)?.classList.add('active');
            });
        });
    }

    // Mobile drawer
    const drawer = document.getElementById('pmMobileDrawer');
    const backdrop = document.getElementById('pmDrawerBackdrop');
    document.querySelectorAll('[data-open-drawer]').forEach((btn) => {
        btn.addEventListener('click', () => {
            drawer?.classList.add('open');
            backdrop?.classList.add('open');
        });
    });
    document.querySelectorAll('[data-close-drawer]').forEach((btn) => {
        btn.addEventListener('click', () => {
            drawer?.classList.remove('open');
            backdrop?.classList.remove('open');
        });
    });

    // Live search suggestions
    document.querySelectorAll('[data-search-input]').forEach((input) => {
        const box = input.closest('.pm-search-wrap')?.querySelector('.pm-search-suggestions');
        let timer = null;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            const q = input.value.trim();
            if (!box || q.length < 1) {
                box?.classList.remove('show');
                return;
            }
            timer = setTimeout(async () => {
                try {
                    const res = await fetch('/api/search-suggestions?q=' + encodeURIComponent(q));
                    const items = await res.json();
                    if (!items.length) {
                        box.innerHTML = '<div class="p-3 text-muted small">No matching products found.</div>';
                    } else {
                        box.innerHTML = items.map((it) => `
                            <a href="${it.url}" class="pm-search-item">
                                <img src="${it.thumbnail}" alt="">
                                <div class="flex-grow-1 min-w-0">
                                    <div class="fw-semibold text-truncate" style="font-size:13.5px;">${it.name}</div>
                                    <div style="font-size:12.5px;">
                                        <span class="text-danger fw-bold">₹${it.price}</span>
                                        <span class="text-muted text-decoration-line-through ms-1">₹${it.mrp}</span>
                                    </div>
                                </div>
                            </a>
                        `).join('');
                    }
                    box.classList.add('show');
                } catch (e) {}
            }, 220);
        });
        document.addEventListener('click', (e) => {
            if (box && !input.closest('.pm-search-wrap')?.contains(e.target)) {
                box.classList.remove('show');
            }
        });
    });

    // Variant selector change on Product Cards
    document.addEventListener('change', (e) => {
        const sel = e.target.closest('.pm-variant-select');
        if (!sel) return;
        const opt = sel.options[sel.selectedIndex];
        const card = sel.closest('.pm-prod-card');
        if (!card || !opt) return;

        const vid = opt.value;
        const mrp = opt.dataset.mrp;
        const price = opt.dataset.price;
        const disc = parseInt(opt.dataset.discount || '0', 10);

        const mrpEl = card.querySelector('.pm-price-mrp');
        const sellEl = card.querySelector('.pm-price-sell');
        const badgeEl = card.querySelector('.pm-offer-badge');
        if (mrpEl) mrpEl.textContent = '₹' + mrp;
        if (sellEl) sellEl.textContent = '₹' + price;
        if (badgeEl && badgeEl.getAttribute('data-hide-badge') !== '1') {
            if (disc > 0) {
                badgeEl.textContent = disc + '% OFF';
                badgeEl.style.display = 'inline-block';
            } else {
                badgeEl.style.display = 'none';
            }
        }
        card.querySelectorAll('[data-cart-control]').forEach((wrap) => {
            wrap.setAttribute('data-variant-id', vid);
        });
        refreshCardControl(vid);
    });

    // Global Cart State synced from server
    window.PM_CART = window.PM_INITIAL_CART || { variant_quantities: {}, item_count: 0, total_amount: 0 };

    function formatInrClient(num) {
        const n = parseFloat(num || 0);
        if (Math.abs(n - Math.round(n)) < 0.001) return String(Math.round(n));
        return n.toFixed(2).replace(/\.?0+$/, '');
    }

    function syncCartUI(cart) {
        window.PM_CART = cart;
        document.querySelectorAll('[data-cart-count]').forEach((el) => {
            el.textContent = cart.item_count || 0;
        });
        const stickyBar = document.getElementById('pmStickyCartBar');
        const stickyText = document.getElementById('pmStickyCartText');
        const floatingActions = document.getElementById('pmFloatingActions');
        if (stickyBar && stickyText) {
            if ((cart.item_count || 0) > 0) {
                stickyText.textContent = `${cart.item_count} item(s) | Rs.${formatInrClient(cart.total_amount)}`;
                stickyBar.classList.add('show');
                floatingActions?.classList.add('has-sticky-cart');
            } else {
                stickyBar.classList.remove('show');
                floatingActions?.classList.remove('has-sticky-cart');
            }
        }
        document.querySelectorAll('[data-cart-control]').forEach((wrap) => {
            const vid = wrap.getAttribute('data-variant-id');
            refreshCardControl(vid, wrap);
        });
    }

    function refreshCardControl(vid, singleWrap = null) {
        const qty = (window.PM_CART.variant_quantities || {})[vid] || 0;
        const targets = singleWrap ? [singleWrap] : document.querySelectorAll(`[data-cart-control][data-variant-id="${vid}"]`);
        targets.forEach((wrap) => {
            const label = wrap.getAttribute('data-add-label') || 'Add to Cart';
            if (qty > 0) {
                wrap.innerHTML = `
                    <div class="pm-qty-stepper">
                        <button type="button" data-cart-dec="${vid}" aria-label="Decrease">−</button>
                        <span>${qty}</span>
                        <button type="button" data-cart-inc="${vid}" aria-label="Increase">+</button>
                    </div>
                `;
            } else {
                wrap.innerHTML = `<button type="button" class="pm-add-btn" data-cart-add="${vid}">${label}</button>`;
            }
        });
    }

    async function cartPost(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            },
            body: JSON.stringify(payload),
        });
        if (!res.ok) return null;
        return await res.json();
    }

    document.addEventListener('click', async (e) => {
        const addBtn = e.target.closest('[data-cart-add]');
        if (addBtn) {
            const vid = addBtn.getAttribute('data-cart-add');
            const data = await cartPost('/cart/add', { variant_id: vid, quantity: 1 });
            if (data?.cart) syncCartUI(data.cart);
            return;
        }
        const incBtn = e.target.closest('[data-cart-inc]');
        if (incBtn) {
            const vid = incBtn.getAttribute('data-cart-inc');
            const cur = (window.PM_CART.variant_quantities || {})[vid] || 0;
            const data = await cartPost('/cart/update', { variant_id: vid, quantity: cur + 1 });
            if (data?.cart) {
                syncCartUI(data.cart);
                if (window.onCartPageUpdated) window.onCartPageUpdated(data.cart);
            }
            return;
        }
        const decBtn = e.target.closest('[data-cart-dec]');
        if (decBtn) {
            const vid = decBtn.getAttribute('data-cart-dec');
            const cur = (window.PM_CART.variant_quantities || {})[vid] || 0;
            const data = await cartPost('/cart/update', { variant_id: vid, quantity: Math.max(0, cur - 1) });
            if (data?.cart) {
                syncCartUI(data.cart);
                if (window.onCartPageUpdated) window.onCartPageUpdated(data.cart);
            }
            return;
        }
        const remBtn = e.target.closest('[data-cart-remove]');
        if (remBtn) {
            const vid = remBtn.getAttribute('data-cart-remove');
            const data = await cartPost('/cart/remove', { variant_id: vid });
            if (data?.cart) {
                syncCartUI(data.cart);
                if (window.onCartPageUpdated) window.onCartPageUpdated(data.cart);
            }
        }
    });

    // Horizontal Carousel Arrows
    document.querySelectorAll('[data-carousel-prev]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-carousel-prev'));
            if (target) target.scrollBy({ left: -target.clientWidth * 0.75, behavior: 'smooth' });
        });
    });
    document.querySelectorAll('[data-carousel-next]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-carousel-next'));
            if (target) target.scrollBy({ left: target.clientWidth * 0.75, behavior: 'smooth' });
        });
    });

    // Tabbed Product Sections
    document.querySelectorAll('[data-tab-group]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const group = btn.getAttribute('data-tab-group');
            const paneId = btn.getAttribute('data-tab-target');
            document.querySelectorAll(`[data-tab-group="${group}"]`).forEach((b) => b.classList.remove('active'));
            document.querySelectorAll(`[data-tab-pane="${group}"]`).forEach((p) => p.classList.add('d-none'));
            btn.classList.add('active');
            document.getElementById(paneId)?.classList.remove('d-none');
        });
    });

    // Curated "Show more" toggle
    const showMoreBtn = document.getElementById('pmCuratedShowMore');
    if (showMoreBtn) {
        showMoreBtn.addEventListener('click', () => {
            document.querySelectorAll('.pm-curated-extra').forEach((el) => el.classList.toggle('d-none'));
            const lbl = showMoreBtn.querySelector('.pm-showmore-label');
            const icon = showMoreBtn.querySelector('.material-symbols-outlined');
            if (lbl && icon) {
                const expanded = lbl.textContent.trim() === 'Show less';
                lbl.textContent = expanded ? 'Show more' : 'Show less';
                icon.textContent = expanded ? 'arrow_downward' : 'arrow_upward';
            }
        });
    }

    // Scroll to Top
    document.getElementById('pmScrollTopBtn')?.addEventListener('click', () => {
        window.scrollTo({ top: 0, behavior: 'smooth' });
    });

    // Location modal selection
    document.querySelectorAll('[data-select-area]').forEach((btn) => {
        btn.addEventListener('click', async () => {
            const area = btn.getAttribute('data-area-name');
            const pin = btn.getAttribute('data-area-pin');
            const type = document.querySelector('input[name="pmDeliveryType"]:checked')?.value || 'delivery';
            const res = await cartPost('/location/set', { area_name: area, pincode: pin, delivery_type: type });
            if (res?.ok) {
                document.querySelectorAll('[data-location-label]').forEach((el) => {
                    el.textContent = res.location;
                });
                const modalEl = document.getElementById('pmLocationModal');
                if (modalEl && window.bootstrap) {
                    bootstrap.Modal.getInstance(modalEl)?.hide();
                }
            }
        });
    });

    document.getElementById('pmCustomLocForm')?.addEventListener('submit', async (e) => {
        e.preventDefault();
        const area = document.getElementById('pmCustomAreaInput')?.value.trim() || 'CHENNAI';
        const pin = document.getElementById('pmCustomPinInput')?.value.trim() || '600027';
        const type = document.querySelector('input[name="pmDeliveryType"]:checked')?.value || 'delivery';
        const res = await cartPost('/location/set', { area_name: area, pincode: pin, delivery_type: type });
        if (res?.ok) {
            document.querySelectorAll('[data-location-label]').forEach((el) => {
                el.textContent = res.location;
            });
            const modalEl = document.getElementById('pmLocationModal');
            if (modalEl && window.bootstrap) {
                bootstrap.Modal.getInstance(modalEl)?.hide();
            }
        }
    });
});
