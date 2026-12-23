fetch('api/cakes.php').then(r => r.json()).then(list => {
    const ready = list.filter(c => c.status === 'approved');
    const pending = list.filter(c => c.status === 'pending');
    window.approvedCakes = ready.length;
    const total = ready.reduce((sum, c) => sum + Number(c.price), 0);
    let box = document.querySelector('#cake-items');
    const anchor = document.querySelector('#cart-items');
    if (!box && anchor) { box = document.createElement('div'); anchor.before(box); }
    if (!box) return;
    box.innerHTML = list.map(c => `<p><b>Custom cake #${c.id}</b> (${c.occasion}, ${c.flavor}): <b>${c.status}</b>${c.price ? `, ${c.price} EGP` : ''}</p>`).join('')
        + (total ? `<p><b>Approved cakes: +${total} EGP included at checkout</b></p>` : '')
        + (pending.length ? `<p style="color:#a43d2c">Note: ${pending.length} pending cake(s) cannot be billed until admin approval.</p>` : '');
});
