import './bootstrap';

// ─── Alpine.js (CDN fallback jika belum install) ──────────────
if (typeof Alpine === 'undefined') {
    const script = document.createElement('script');
    script.src = 'https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js';
    script.defer = true;
    document.head.appendChild(script);
}

// ─── Auto-dismiss alerts ──────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
    // Konfirmasi delete
    document.querySelectorAll('[data-confirm]').forEach(btn => {
        btn.addEventListener('click', (e) => {
            if (!confirm(btn.dataset.confirm || 'Yakin?')) e.preventDefault();
        });
    });

    // Format rupiah pada input harga (opsional)
    document.querySelectorAll('input[data-rupiah]').forEach(input => {
        input.addEventListener('blur', () => {
            const val = parseFloat(input.value.replace(/\D/g, ''));
            if (!isNaN(val)) input.value = val;
        });
    });
});
