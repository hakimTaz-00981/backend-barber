import './bootstrap';

// ─── Confirm delete via data-confirm attr ─────────────────────
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (!confirm(btn.dataset.confirm || 'Yakin?')) e.preventDefault();
        });
    });
});
