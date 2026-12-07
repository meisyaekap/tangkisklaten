// Pratinjau PDF pada arsip: file baru dimuat saat dropdown dibuka (hemat kuota),
// dan hanya di layar lebar. Di HP tersedia tombol "Buka pratinjau PDF".
(function () {
    const lebar = window.matchMedia('(min-width: 701px)');

    function muat(d) {
        const bingkai = d.querySelector('iframe[data-src]');
        if (bingkai && d.open && lebar.matches) {
            bingkai.src = bingkai.dataset.src;
            bingkai.removeAttribute('data-src');
        }
    }

    document.querySelectorAll('details.arsip').forEach((d) => {
        d.addEventListener('toggle', () => muat(d));
        muat(d);
    });
})();
