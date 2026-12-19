// The demo landing's live parts. Everything here is extra: with JS off the page shows the example message,
// the three tour panels stacked and the FAQ as plain <details>.
const motion = matchMedia('(prefers-reduced-motion: no-preference)').matches;

// Start demo: the pressed button shows it is working and cannot be sent twice.
document.querySelectorAll('form[action$="/demo/start"]').forEach((f) => f.addEventListener('submit', (e) => {
    const b = e.submitter;
    setTimeout(() => { b.disabled = true; b.setAttribute('aria-busy', 'true'); b.insertAdjacentHTML('afterbegin', '<span class="spinner" aria-hidden="true"></span>'); });
}));

// Try an order: steppers change quantities, the server writes the WhatsApp message (the app's own builder).
const tryEl = document.querySelector('[data-try]');
if (tryEl) {
    const items = [...tryEl.querySelectorAll('.try__item')];
    const text = tryEl.querySelector('[data-text]');
    const total = tryEl.querySelector('[data-total]');
    const bubble = tryEl.querySelector('[data-bubble]');
    const qty = new Map(items.map((li) => [li.dataset.id, 1]));
    let seq = 0;
    let timer;

    const paint = (li) => {
        const n = qty.get(li.dataset.id);
        li.querySelector('[data-qty]').textContent = n;
        li.querySelector('[data-step="-1"]').disabled = n === 0;
        li.querySelector('[data-step="1"]').disabled = n >= 99;
        li.classList.toggle('is-off', n === 0);
    };
    // the total counts from the old figure to the new one; the server's own text lands at the end
    const tween = (to) => {
        const num = (s) => Number(s.replace(/[^\d]/g, ''));
        const from = num(total.textContent);
        const target = num(to);
        if (!motion || !from || !target || from === target) { total.textContent = to; return; }
        const start = performance.now();
        const step = (now) => {
            const k = Math.min(1, (now - start) / 420);
            const v = Math.round(from + (target - from) * (1 - (1 - k) ** 3));
            total.textContent = k < 1 ? to.replace(/\d[\d,.]*/, v.toLocaleString('en-US')) : to;
            if (k < 1) requestAnimationFrame(step);
        };
        requestAnimationFrame(step);
    };
    const refresh = async () => {
        const lines = [...qty].filter(([, n]) => n > 0).map(([id, n]) => ({ id: Number(id), qty: n }));
        if (!lines.length) { text.textContent = tryEl.dataset.empty; total.textContent = '—'; return; }
        const mine = ++seq;
        bubble.setAttribute('aria-busy', 'true');
        try {
            const r = await fetch(tryEl.dataset.previewUrl, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content },
                body: JSON.stringify({ lines }),
            });
            if (!r.ok) throw new Error(r.status);
            const d = await r.json();
            if (mine !== seq) return;
            text.textContent = d.message;
            tween(d.total_text);
        } catch {
            if (mine === seq) text.textContent = tryEl.dataset.error;
        } finally {
            if (mine === seq) bubble.removeAttribute('aria-busy');
        }
    };
    // the product's picture flies into the message (transform and opacity only)
    const fly = (li) => {
        if (!motion) return;
        const img = li.querySelector('img');
        const a = img.getBoundingClientRect();
        const b = bubble.getBoundingClientRect();
        const ghost = img.cloneNode();
        ghost.className = 'try__ghost';
        Object.assign(ghost.style, { left: a.left + 'px', top: a.top + 'px', width: a.width + 'px', height: a.height + 'px' });
        document.body.append(ghost);
        const dx = b.left + b.width / 2 - (a.left + a.width / 2);
        const dy = b.top + 24 - (a.top + a.height / 2);
        ghost.animate([{ transform: 'none', opacity: 1 }, { transform: `translate(${dx}px, ${dy}px) scale(0.3)`, opacity: 0 }], { duration: 420, easing: 'cubic-bezier(0.16, 1, 0.3, 1)' }).finished.then(() => ghost.remove());
        bubble.animate([{ transform: 'scale(1)' }, { transform: 'scale(1.015)' }, { transform: 'scale(1)' }], { duration: 220, delay: 300 });
    };

    items.forEach((li) => {
        li.querySelector('[data-stepper]').hidden = false;
        paint(li);
        li.addEventListener('click', (e) => {
            const b = e.target.closest('[data-step]');
            if (!b || b.disabled) return;
            const d = Number(b.dataset.step);
            qty.set(li.dataset.id, Math.max(0, Math.min(99, qty.get(li.dataset.id) + d)));
            paint(li);
            if (d > 0) fly(li);
            clearTimeout(timer);
            timer = setTimeout(refresh, 200);
        });
    });
}

// Shop · Order · Manage: ARIA tabs (arrow keys, Home, End). Panels other than the chosen one are hidden only here.
document.querySelectorAll('[data-tabs]').forEach((root) => {
    const list = root.querySelector('[role="tablist"]');
    const tabs = [...list.querySelectorAll('[role="tab"]')];
    const panels = tabs.map((t) => document.getElementById(t.getAttribute('aria-controls')));
    list.hidden = false;
    root.classList.add('is-tabbed');
    const select = (i, focus = true) => {
        tabs.forEach((t, n) => {
            t.setAttribute('aria-selected', String(n === i));
            t.tabIndex = n === i ? 0 : -1;
            panels[n].hidden = n !== i;
        });
        if (focus) tabs[i].focus();
    };
    tabs.forEach((t, i) => {
        t.addEventListener('click', () => select(i));
        t.addEventListener('keydown', (e) => {
            const n = { ArrowRight: i + 1, ArrowLeft: i - 1, Home: 0, End: tabs.length - 1 }[e.key];
            if (n === undefined) return;
            e.preventDefault();
            select((n + tabs.length) % tabs.length);
        });
    });
    select(0, false);
});
