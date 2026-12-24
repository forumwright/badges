{{-- The card for badges beside names. Pages without one get nothing here. A finger doesn't point: a tap just follows the link. --}}
@if (app(\Forumwright\Badges\Beside::class)->used)
    <style>
        .badges-beside { position: relative; } .badges-beside::after { content: ''; position: absolute; inset: -6px -4px; } /* easier to hit */
        #badges-card { position: fixed; inset: auto; margin: 0; padding: 13px 16px; inline-size: max-content; max-inline-size: min(312px, 100vw - 24px); border: 0; border-radius: 16px; overflow: visible; text-align: start; font-size: 14px; line-height: 1.35;
            color: #fff; background: linear-gradient(120deg, color-mix(in srgb, var(--b) 34%, #0a0e1a), #10152a); box-shadow: 0 20px 40px -14px rgb(0 0 0 / .65); } /* look: a dark card in the badge's color, as the moment */
        #badges-card > div { display: flex; gap: 13px; align-items: center; } #badges-card > div + div { margin-block-start: 10px; }
        #badges-card img { flex: none; } #badges-card p { margin: 0; min-inline-size: 0; overflow-wrap: anywhere; } #badges-card :is(b, span, small) { display: block; }
        #badges-card b { font-size: 15.5px; line-height: 1.3; } #badges-card span { color: #d5dcf2; font-size: 13.5px; } #badges-card small { margin-block-start: 3px; color: #a9b5d8; font-size: 13px; } /* look: on the dark card */
    </style>
    <div id="badges-card" popover="manual" role="tooltip"></div>
    <script type="module">
        const card = document.getElementById('badges-card'), kept = new Map();
        let at = null, timer;
        const link = e => e.target.closest?.('a[data-badges]');
        const hide = () => { clearTimeout(timer); at?.removeAttribute('aria-describedby'); at = null; if (card.matches(':popover-open')) card.hidePopover(); };
        const show = async a => {
            if (at === a) return;
            hide(); at = a;
            const id = a.dataset.badges;
            try {
                if (!kept.has(id)) { const r = await fetch(@json(url('/badges/card')) + '/' + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } }); if (!r.ok) return; kept.set(id, await r.text()); }
            } catch { return; }
            if (at !== a || !a.isConnected) return;
            card.innerHTML = kept.get(id); // made by our own server, every name and sentence escaped
            card.style.setProperty('--b', card.firstElementChild.style.getPropertyValue('--b'));
            card.showPopover(); a.setAttribute('aria-describedby', 'badges-card');
            const r = a.getBoundingClientRect(), w = card.offsetWidth, h = card.offsetHeight;
            card.style.left = Math.max(12, Math.min(innerWidth - w - 12, r.left + r.width / 2 - Math.min(w / 2, 60))) + 'px';
            card.style.top = (r.top - h - 11 > 8 ? r.top - h - 11 : r.bottom + 11) + 'px';
        };
        const soon = (what, ms) => { clearTimeout(timer); timer = setTimeout(what, ms); };
        document.addEventListener('pointerover', e => { if (e.pointerType !== 'mouse') return; const a = link(e); if (a) a === at ? clearTimeout(timer) : soon(() => show(a), 120); else if (card.contains(e.target)) clearTimeout(timer); else if (at) soon(hide, 160); else clearTimeout(timer); });
        document.addEventListener('focusin', e => { const a = link(e); if (a?.matches(':focus-visible')) show(a); else if (at) hide(); });
        document.addEventListener('focusout', e => { if (link(e) && at) hide(); });
        document.addEventListener('keydown', e => { if (e.key === 'Escape' && at) hide(); });
        addEventListener('scroll', hide, { passive: true, capture: true });
    </script>
@endif
