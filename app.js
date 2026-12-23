let products = [
    { id: 1, name: 'Butter Croissant', category: 'Pastries', price: 65, badge: 'Best Seller', image: 'https://images.unsplash.com/photo-1555507036-ab1f4038808a?w=600&q=80' },
    { id: 2, name: 'Sourdough Loaf', category: 'Bread', price: 110, badge: 'Fresh Daily', image: 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&q=80&auto=format&fit=crop' },
    { id: 3, name: 'Strawberry Cake', category: 'Cakes', price: 320, badge: 'Sweet Favorite', image: 'https://images.unsplash.com/photo-1464305795204-6f5bbfc7fb81?w=600&q=80' },
    { id: 4, name: 'Cinnamon Roll', category: 'Pastries', price: 80, badge: 'Cozy Classic', image: 'https://images.unsplash.com/photo-1509365465985-25d11c17e812?w=600&q=80' },
    { id: 5, name: 'Chocolate Cake', category: 'Cakes', price: 350, badge: 'Chocolate Lover', image: 'https://images.unsplash.com/photo-1578985545062-69928b1d9587?w=600&q=80' },
    { id: 6, name: 'Rustic Baguette', category: 'Bread', price: 55, badge: 'Oven Fresh', image: 'https://images.unsplash.com/photo-1549931319-a545dcf3bc73?w=600&q=80' },
    { id: 7, name: 'Blueberry Muffin', category: 'Pastries', price: 70, badge: 'Morning Pick', image: 'https://images.unsplash.com/photo-1607958996333-41aef7caefaa?w=600&q=80' },
    { id: 8, name: 'Vanilla Cupcake', category: 'Cakes', price: 65, badge: 'Little Joy', image: 'https://images.unsplash.com/photo-1488477181946-6428a0291777?w=600&q=80' }
];
const storageKey = 'our-bakery-cart-v1';
let cart = {};
try {
    const saved = JSON.parse(localStorage.getItem(storageKey));
    if (saved && typeof saved === 'object' && !Array.isArray(saved)) {
        for (const [key, value] of Object.entries(saved)) {
            if (products.some(p => String(p.id) === key) && Number.isInteger(value) && value > 0 && value < 1000)
                cart[key] = value;
        }
    }
} catch (e) { cart = {}; }
const $ = s => document.querySelector(s);
const format = n => `${n.toLocaleString('en-EG')} EGP`;
function persist() { localStorage.setItem(storageKey, JSON.stringify(cart)); renderCart(); }
function renderProducts(filter = 'all') {
    const el = $('#products');
    if (!el) return;
    el.innerHTML = products.filter(p => filter === 'all' || p.category === filter).map(p => `<article class="product"><div class="product-photo"><img src="${p.image}" alt="${p.name}" loading="lazy"><span class="product-badge">${p.badge}</span></div><div class="product-bottom"><div><h3>${p.name}</h3><span class="product-price">${format(p.price)}</span></div><button class="add-btn" data-add="${p.id}" aria-label="Add ${p.name} to cart">+</button></div></article>`).join('');
}
let toastTimer;
function toast(msg) { const el = $('#toast'); if (!el) return; el.textContent = msg; el.classList.add('show'); clearTimeout(toastTimer); toastTimer = setTimeout(() => el.classList.remove('show'), 2500); }
function renderCart() {
    const entries = Object.entries(cart).map(([id, qty]) => ({ product: products.find(p => p.id === Number(id)), qty })).filter(x => x.product);
    if ($('#cart-count')) $('#cart-count').textContent = entries.reduce((a, x) => a + x.qty, 0);
    if ($('#subtotal')) $('#subtotal').textContent = format(entries.reduce((a, x) => a + x.qty * x.product.price, 0));
    if ($('#cart-items')) $('#cart-items').innerHTML = entries.length ? entries.map(({ product: p, qty }) => `<div class="cart-item"><img src="${p.image}" alt=""><div><h3>${p.name}</h3><p>${format(p.price)}</p><div class="qty"><button data-change="${p.id}" data-delta="-1" aria-label="Decrease ${p.name}">−</button><span>${qty}</span><button data-change="${p.id}" data-delta="1" aria-label="Increase ${p.name}">+</button></div></div><button class="remove" data-remove="${p.id}">Remove</button></div>`).join('') : '<div class="empty-cart"><b>Your bag is empty ♡</b>Add something sweet from our menu!</div>';
}
function openCart() { if (document.body.dataset.page === 'cart') return; location.href = 'cart.html'; }
function closeCart() { $('#cart-panel').classList.remove('open'); $('#cart-panel').setAttribute('aria-hidden', 'true'); $('#overlay').hidden = true; document.body.style.overflow = ''; $('#open-cart').focus(); }

$('#products')?.addEventListener('click', async e => {
    const b = e.target.closest('[data-add]');
    if (!b) return;

    try {
        const res = await fetch('api/session.php');
        const session = await res.json();
        if (!session.logged_in) {
            toast('Please log in first to add items to your bag.');
            setTimeout(() => location.href = 'login.php', 1200);
            return;
        }
    } catch {
        toast('Could not verify login status.');
        return;
    }

    const id = b.dataset.add;
    cart[id] = Math.min((cart[id] || 0) + 1, 99);
    persist();
    toast('Added to your bag ♡');
});

$('#cart-items')?.addEventListener('click', e => {
    const change = e.target.closest('[data-change]');
    const remove = e.target.closest('[data-remove]');
    if (change) { const id = change.dataset.change; cart[id] = (cart[id] || 0) + Number(change.dataset.delta); if (cart[id] <= 0) delete cart[id]; persist(); }
    if (remove) { delete cart[remove.dataset.remove]; persist(); }
});
$('#clear-cart')?.addEventListener('click', () => { cart = {}; persist(); });
$('#close-cart')?.addEventListener('click', closeCart);
$('#overlay')?.addEventListener('click', closeCart);
document.addEventListener('keydown', e => { if (e.key === 'Escape' && $('#overlay') && !$('#overlay').hidden) closeCart(); });
document.querySelectorAll('.filter').forEach(b => b.addEventListener('click', () => { document.querySelectorAll('.filter').forEach(x => x.classList.remove('active')); b.classList.add('active'); renderProducts(b.dataset.filter); }));
$('.mobile-menu')?.addEventListener('click', () => { const expanded = $('.mobile-menu').getAttribute('aria-expanded') === 'true'; $('.mobile-menu').setAttribute('aria-expanded', String(!expanded)); $('#nav').classList.toggle('show', !expanded); });
document.querySelectorAll('nav a').forEach(a => a.addEventListener('click', () => { $('#nav').classList.remove('show'); $('.mobile-menu')?.setAttribute('aria-expanded', 'false'); }));

const dateInput = $('[name="date"]');
if (dateInput) {
    const earliestDate = new Date(Date.now() + 48 * 3600 * 1000);
    dateInput.min = `${earliestDate.getFullYear()}-${String(earliestDate.getMonth() + 1).padStart(2, '0')}-${String(earliestDate.getDate()).padStart(2, '0')}`;
}
$('#cake-form')?.addEventListener('submit', async (e) => {
    e.preventDefault();
    const form = e.currentTarget, feedback = $('#cake-feedback');
    if (!form.reportValidity()) return;
    const data = Object.fromEntries(new FormData(form).entries());
    const dateValue = new Date(`${data.date}T23:59:59`);
    if (dateValue.getTime() < Date.now() + 48 * 3600 * 1000) {
        feedback.style.color = '#a43d2c';
        feedback.textContent = 'Please choose a date at least 48 hours from now.';
        return;
    }
    try {
        const response = await fetch('api/save-cake-request.php', {
            method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(data)
        });
        if (response.status === 401) { location.href = 'login.php'; return; }
        const result = await response.json();
        feedback.style.color = result.success ? '#456c3d' : '#a43d2c';
        feedback.textContent = result.message;
        if (result.success) {
            form.reset();
            location.href = 'cart.html';
        }
    } catch (error) {
        feedback.style.color = '#a43d2c';
        feedback.textContent = 'Could not contact the server. Make sure Apache and MySQL are running.';
    }
});

document.querySelectorAll('nav a').forEach(a => {
    if (a.getAttribute('href') === (document.body.dataset.page === 'home' ? 'index.html' : document.body.dataset.page + '.html'))
        a.setAttribute('aria-current', 'page');
});
if (document.body.dataset.page === 'cart') {
    $('#cart-panel').setAttribute('aria-hidden', 'false');
    $('#cart-panel').classList.add('open');
}

const checkoutButton = $('#checkout-button');
const checkoutForm = $('#checkout-form');
if (checkoutButton && checkoutForm) {
    checkoutButton.addEventListener('click', () => {
        if (!Object.keys(cart).length && !window.approvedCakes) { toast('Your bag is empty. Add a product or approved cake first.'); return; }
        checkoutForm.hidden = !checkoutForm.hidden;
        if (!checkoutForm.hidden) checkoutForm.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    });
    const methodSelect = checkoutForm.elements.delivery_method;
    const addressLabel = $('#delivery-address-label');
    methodSelect.addEventListener('change', () => {
        const needsAddress = methodSelect.value === 'Delivery';
        addressLabel.hidden = !needsAddress;
        checkoutForm.elements.delivery_address.required = needsAddress;
    });
    checkoutForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        const feedback = $('#checkout-feedback');
        const submitButton = $('#place-order-button');
        if (!checkoutForm.reportValidity()) return;
        submitButton.disabled = true; feedback.textContent = 'Saving your order...'; feedback.style.color = '#786c63';
        const customer = Object.fromEntries(new FormData(checkoutForm).entries());
        const order = { ...customer, items: Object.entries(cart).map(([product_id, quantity]) => ({ product_id: Number(product_id), quantity })) };
        try {
            const response = await fetch('api/save-order.php', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(order) });
            if (response.status === 401) { location.href = 'login.php'; return; }
            const result = await response.json();
            if (!response.ok || !result.success) throw new Error(result.message || 'The order could not be saved.');
            cart = {}; localStorage.removeItem(storageKey); renderCart(); checkoutForm.reset(); checkoutForm.hidden = true;
            location.href = result.payment_method === 'Card' ? `pay.php?order=${result.order_id}` : 'orders.php';
        } catch (error) {
            feedback.style.color = '#a43d2c';
            feedback.textContent = error.message || 'Could not contact the server. Make sure Apache and MySQL are running.';
        } finally { submitButton.disabled = false; }
    });
}

renderProducts();
renderCart();

fetch('api/products.php')
    .then(async response => {
        const responseText = await response.text();
        let data;
        try { data = JSON.parse(responseText); } catch { throw new Error(`Invalid JSON (HTTP ${response.status}).`); }
        if (!response.ok) throw new Error(data.message || `Products request failed (HTTP ${response.status}).`);
        return data;
    })
    .then(data => {
        if (!Array.isArray(data)) return;
        products = data.map(p => ({ ...p, id: Number(p.id), price: Number(p.price) }));
        renderProducts();
        renderCart();
    })
    .catch(error => { console.error('Products could not load:', error); });

fetch('api/products-xml.php')
    .then(response => { if (!response.ok) throw new Error('XML request failed'); return response.text(); })
    .then(xmlText => {
        const xml = new DOMParser().parseFromString(xmlText, 'application/xml');
        if (xml.querySelector('parsererror')) throw new Error('Invalid XML');
        const categories = [...xml.querySelectorAll('category')].map(node => node.textContent);
        document.querySelectorAll('.filter[data-filter]').forEach(button => {
            if (button.dataset.filter !== 'all' && !categories.includes(button.dataset.filter)) button.hidden = true;
        });
    })
    .catch(() => {});
