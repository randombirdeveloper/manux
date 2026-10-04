export function positionCard(cardEl, anchorEl) {
    if (!cardEl || !anchorEl) return;
    const rect = anchorEl.getBoundingClientRect();
    const margin = 12;
    const cardWidth = cardEl.offsetWidth || 320;
    const cardHeight = cardEl.offsetHeight || 300;
    const left = Math.max(margin, Math.min(rect.left, window.innerWidth - cardWidth - margin));
    const below = rect.bottom + 8;
    const top = below + cardHeight <= window.innerHeight - margin ? below : Math.max(margin, Math.min(rect.top - cardHeight - 8, window.innerHeight - cardHeight - margin));
    const leftPx = `${Math.round(left)}px`;
    const topPx = `${Math.round(top)}px`;
    cardEl.style.left = leftPx;
    cardEl.style.top = topPx;
    window.CspStyleRegistry?.apply(cardEl, { left: leftPx, top: topPx });
}

export function handleTabTrapFocus(e, dialog) {
    if (e.key === 'Tab' && dialog?.open && dialog.getAttribute('aria-modal') === 'true') {
        const targets = [...dialog.querySelectorAll('button:not(:disabled), a[href], [tabindex="0"]')].filter(el => el.getClientRects().length > 0);
        const first = targets[0];
        const last = targets[targets.length - 1];
        if (e.shiftKey && (document.activeElement === first || document.activeElement === dialog)) {
            e.preventDefault();
            last?.focus();
        } else if (!e.shiftKey && document.activeElement === last) {
            e.preventDefault();
            first?.focus();
        }
    }
}
