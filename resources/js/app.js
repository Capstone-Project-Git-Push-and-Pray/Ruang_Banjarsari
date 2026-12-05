

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/*
 * Konfirmasi bertema SILAFA untuk formulir bertanda data-konfirmasi.
 * Pengiriman ditahan, popup <x-dialog-konfirmasi> ditampilkan, lalu formulir
 * dikirim ulang setelah pengguna menyetujui. Tanpa popup, kembali ke confirm() browser.
 */
document.addEventListener('submit', (event) => {
    const form = event.target;

    if (! (form instanceof HTMLFormElement) || ! form.dataset.konfirmasi) {
        return;
    }

    if (form.dataset.terkonfirmasi === '1') {
        delete form.dataset.terkonfirmasi;

        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();

    const submitter = event.submitter;
    const lanjut = () => {
        form.dataset.terkonfirmasi = '1';
        form.requestSubmit(submitter && form.contains(submitter) ? submitter : undefined);
    };

    if (! window.dialogKonfirmasiSiap) {
        if (window.confirm(form.dataset.konfirmasi)) {
            lanjut();
        }

        return;
    }

    const bahaya = form.dataset.konfirmasiJenis === 'bahaya';

    window.dispatchEvent(new CustomEvent('konfirmasi-buka', {
        detail: {
            judul: form.dataset.konfirmasiJudul || 'Konfirmasi Tindakan',
            pesan: form.dataset.konfirmasi,
            tombol: form.dataset.konfirmasiTombol || (bahaya ? 'Lanjutkan' : 'Setuju'),
            bahaya,
            ikon: form.dataset.konfirmasiIkon || (bahaya ? 'hapus' : 'setujui'),
            lanjut,
        },
    }));
}, true);

/*
 * Pertahankan posisi gulir setelah formulir bertanda data-pertahankan-gulir dikirim
 * (misalnya komentar), agar halaman tidak melompat kembali ke atas setelah dimuat ulang.
 */
const KUNCI_POSISI_GULIR = 'silafa:posisi-gulir';

document.addEventListener('submit', (event) => {
    if (event.defaultPrevented || ! event.target.matches('form[data-pertahankan-gulir]')) {
        return;
    }

    sessionStorage.setItem(KUNCI_POSISI_GULIR, JSON.stringify({
        halaman: location.pathname + location.search,
        y: window.scrollY,
    }));
});

const pulihkanPosisiGulir = (hapus) => {
    const tersimpan = JSON.parse(sessionStorage.getItem(KUNCI_POSISI_GULIR) || 'null');

    if (! tersimpan || tersimpan.halaman !== location.pathname + location.search) {
        return;
    }

    window.scrollTo({ top: tersimpan.y, behavior: 'instant' });

    if (hapus) {
        sessionStorage.removeItem(KUNCI_POSISI_GULIR);
    }
};

pulihkanPosisiGulir(false);
window.addEventListener('load', () => pulihkanPosisiGulir(true));

/**
 * Angka ringkas bergaya Indonesia (1,3 rb, 25,3 jt, 1,2 M) untuk jumlah dukungan dan komentar,
 * sama dengan komponen Blade <x-angka-ringkas>.
 */
const pemformatAngkaRingkas = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
window.formatAngkaRingkas = (angka) => pemformatAngkaRingkas.format(Number(angka) || 0);

/*
 * Peringatan validasi bertema SILAFA untuk seluruh formulir.
 * Gelembung bawaan browser ("Please fill out this field") diganti teks merah di bawah kolom,
 * sama seperti pada formulir registrasi. Peringatan hilang begitu isian sudah sesuai.
 */
const labelKolom = (field) => {
    const label = (field.id && document.querySelector(`label[for='${CSS.escape(field.id)}']`)) || field.closest('label');
    const teks = label?.innerText ?? field.getAttribute('aria-label') ?? 'Kolom ini';

    return teks.replace('*', '').replace(/\(Opsional\)/i, '').split('\n')[0].trim() || 'Kolom ini';
};

const pesanValidasi = (field) => {
    const v = field.validity;
    const label = labelKolom(field);

    if (field.dataset.pesanWajib && v.valueMissing) { return field.dataset.pesanWajib; }
    if (field.type === 'checkbox' && v.valueMissing) { return `${label} wajib dicentang.`; }
    if (field.tagName === 'SELECT' && v.valueMissing) { return `Pilih ${label.toLowerCase()} terlebih dahulu.`; }
    if (v.valueMissing) { return `${label} wajib diisi.`; }
    if (v.typeMismatch && field.type === 'email') { return 'Format alamat email tidak valid. Contoh: nama@email.com'; }
    if (v.tooShort) { return `${label} minimal ${field.minLength} karakter (saat ini ${field.value.length}).`; }
    if (v.tooLong) { return `${label} maksimal ${field.maxLength} karakter.`; }
    if (v.rangeUnderflow) { return `${label} minimal ${field.min}.`; }
    if (v.rangeOverflow) { return `${label} maksimal ${field.max}.`; }
    if (v.patternMismatch) { return field.dataset.pesanPola ?? `Format ${label} tidak sesuai.`; }

    return field.validationMessage;
};

const tampilkanPeringatanKolom = (field, pesan) => {
    const wadah = field.type === 'checkbox' ? (field.closest('label') ?? field) : (field.closest('.relative') ?? field);
    let galat = wadah.parentElement?.querySelector(`[data-galat-untuk='${CSS.escape(field.name)}']`);

    if (! galat) {
        galat = document.createElement('p');
        galat.dataset.galatUntuk = field.name;
        galat.setAttribute('role', 'alert');
        galat.className = 'flex items-center gap-1.5 mt-1.5 text-xs font-medium text-rose-600';
        galat.innerHTML = '<svg class="w-3.5 h-3.5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg><span></span>';
        wadah.insertAdjacentElement('afterend', galat);
    }

    galat.querySelector('span').textContent = pesan;
    field.setAttribute('aria-invalid', 'true');
    field.classList.add('border-rose-400', 'ring-1', 'ring-rose-200');
};

const hapusPeringatanKolom = (field) => {
    if (field.getAttribute('aria-invalid') !== 'true' || ! field.name) {
        return;
    }

    if (! field.checkValidity()) {
        tampilkanPeringatanKolom(field, pesanValidasi(field));

        return;
    }

    field.form?.querySelector(`[data-galat-untuk='${CSS.escape(field.name)}']`)?.remove();
    field.removeAttribute('aria-invalid');
    field.classList.remove('border-rose-400', 'ring-1', 'ring-rose-200');
};

// Fase capture: dijalankan untuk setiap kolom yang gagal validasi saat formulir dikirim
document.addEventListener('invalid', (event) => {
    const field = event.target;

    if (! (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement || field instanceof HTMLSelectElement)) {
        return;
    }

    event.preventDefault();
    tampilkanPeringatanKolom(field, pesanValidasi(field));

    // Fokuskan kolom pertama yang salah dalam satu kali pengiriman
    const form = field.form;
    if (form && ! form.dataset.fokusGalat) {
        form.dataset.fokusGalat = '1';
        field.focus();
        setTimeout(() => delete form.dataset.fokusGalat, 0);
    }
}, true);

['input', 'change'].forEach((jenis) => document.addEventListener(jenis, (event) => {
    const field = event.target;

    if (field instanceof HTMLInputElement || field instanceof HTMLTextAreaElement || field instanceof HTMLSelectElement) {
        hapusPeringatanKolom(field);
    }
}, true));
