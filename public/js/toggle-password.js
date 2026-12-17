document.querySelectorAll('.input-password').forEach(function (wadah) {
    var input  = wadah.querySelector('input');
    var tombol = wadah.querySelector('.toggle-password');

    if (!input || !tombol) { return; }

    var ikon = tombol.querySelector('i');

    tombol.addEventListener('click', function () {
        var tampil = input.type === 'password';

        input.type = tampil ? 'text' : 'password';
        ikon.className = tampil ? 'fa-solid fa-eye-slash' : 'fa-solid fa-eye';
        tombol.setAttribute('aria-label', tampil ? 'Sembunyikan password' : 'Tampilkan password');
        input.focus();
    });
});