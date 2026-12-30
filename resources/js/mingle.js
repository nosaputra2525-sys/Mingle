// Tombol salin kode. Clipboard API hanya jalan di HTTPS/localhost, jadi ada cadangan untuk http://IP-LAN (mode HP).
document.addEventListener('click', async (event) => {
    const btn = event.target.closest('[data-copy]');
    if (!btn) return;

    const text = btn.dataset.copy;
    const original = btn.textContent;
    let ok = false;

    try {
        await navigator.clipboard.writeText(text);
        ok = true;
    } catch {
        const area = document.createElement('textarea');
        area.value = text;
        area.setAttribute('readonly', '');
        area.className = 'sr-only';
        document.body.appendChild(area);
        area.select();
        try { ok = document.execCommand('copy'); } catch { ok = false; }
        area.remove();
    }

    btn.textContent = ok ? 'Tersalin' : 'Salin manual';
    setTimeout(() => { btn.textContent = original; }, 1500);
});
