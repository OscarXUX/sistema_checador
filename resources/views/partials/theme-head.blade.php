<meta name="color-scheme" content="light dark">
<script nonce="{{ Vite::cspNonce() }}">
(() => {
    const meta = document.querySelector('meta[name="color-scheme"]');
    let stored = null;
    try {
        const raw = localStorage.getItem('color-scheme');
        if (raw === 'light' || raw === 'dark') {
            stored = raw;
        }
    } catch {
        // Sin acceso a almacenamiento local: usar preferencia del sistema
    }
    if (meta) {
        meta.content = stored ?? 'light dark';
    }
    const resolved = stored ?? (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.dataset.bsTheme = resolved;
})();
</script>
