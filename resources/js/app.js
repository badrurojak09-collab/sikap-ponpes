import './charts';

document.addEventListener('DOMContentLoaded', () => {
    const tombol = document.querySelector('[data-drawer-toggle]');
    if (tombol) {
        tombol.addEventListener('click', () => document.body.classList.toggle('drawer-terbuka'));
    }

    const overlay = document.querySelector('[data-drawer-tutup]');
    if (overlay) {
        overlay.addEventListener('click', () => document.body.classList.remove('drawer-terbuka'));
    }

    document.querySelectorAll('[data-konfirmasi]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const pesan = form.getAttribute('data-konfirmasi') || 'Yakin lanjutkan?';
            if (!window.confirm(pesan)) {
                event.preventDefault();
            }
        });
    });

    // Tutup notifikasi setelah 6 detik.
    document.querySelectorAll('[data-notif]').forEach((el) => {
        window.setTimeout(() => {
            el.style.transition = 'opacity .4s ease';
            el.style.opacity = '0';
            window.setTimeout(() => el.remove(), 450);
        }, 6000);
    });
});
