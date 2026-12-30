<?php

declare(strict_types=1);

return [
    'title' => 'Pengaturan',
    'description' => 'Profil dan akun Anda',
    'save' => 'Simpan',
    'password_updated' => 'Kata sandi diperbarui.',
    'profile_updated' => 'Profil diperbarui.',
    'refusals' => [
        'account_in_use' => 'Studio masih memerlukan akun Anda, misalnya untuk booking atau kredit Anda. Minta studio untuk menghapusnya.',
    ],
    'profile' => [
        'title' => 'Profil',
        'description' => 'Ubah nama dan email Anda',
        'email_not_confirmed' => 'Anda belum mengonfirmasi email Anda.',
    ],
    'language' => [
        'title' => 'Bahasa',
        'description' => 'Bahasa halaman dan email',
    ],
    'delete_account' => [
        'title' => 'Hapus akun',
        'description' => 'Hapus akun Anda dan datanya',
        'warning' => 'Peringatan',
        'warning_text' => 'Tindakan ini tidak bisa dibatalkan.',
        'question' => 'Hapus akun Anda?',
        'question_text' => 'Akun Anda dan datanya dihapus secara permanen. Ketik kata sandi Anda untuk mengonfirmasi.',
        'cancel' => 'Batal',
    ],
    'security' => [
        'title' => 'Keamanan',
        'password' => 'Ubah kata sandi',
        'password_description' => 'Pakai kata sandi panjang yang tidak Anda pakai di situs lain',
        'current_password' => 'Kata sandi sekarang',
    ],
    'appearance' => [
        'title' => 'Tampilan',
        'description' => 'Warna halaman di perangkat ini',
        'light' => 'Terang',
        'dark' => 'Gelap',
        'system' => 'Sistem',
    ],
    'two_factor' => [
        'description' => 'Langkah kedua saat Anda masuk, untuk melindungi akun Anda',
        'explanation_off' => 'Jika aktif, Anda memasukkan kode dari aplikasi autentikator di ponsel setiap kali masuk.',
        'explanation_on' => 'Sudah aktif. Anda memasukkan kode dari aplikasi autentikator di ponsel setiap kali masuk.',
        'enable' => 'Aktifkan',
        'disable' => 'Nonaktifkan',
        'continue_setup' => 'Lanjutkan pengaturan',
        'setup_title' => 'Aktifkan verifikasi dua langkah',
        'setup_description' => 'Pindai kode QR dengan aplikasi autentikator Anda, atau masukkan kunci pengaturan.',
        'enabled_title' => 'Verifikasi dua langkah aktif',
        'enabled_description' => 'Pindai kode QR dengan aplikasi autentikator Anda, atau masukkan kunci pengaturan.',
        'or_key' => 'atau masukkan kunci ini',
        'setup_key' => 'Kunci pengaturan',
        'copy_key' => 'Salin kunci pengaturan',
        'back' => 'Kembali',
        'confirm' => 'Konfirmasi',
        'qr_code_failed' => 'Kode QR gagal dimuat.',
        'setup_key_failed' => 'Kunci pengaturan gagal dimuat.',
    ],
    'recovery_codes' => [
        'title' => 'Kode cadangan',
        'description' => 'Dengan kode cadangan, Anda bisa masuk tanpa ponsel. Simpan kode di tempat yang aman.',
        'show' => 'Tampilkan kode',
        'hide' => 'Sembunyikan kode',
        'renew' => 'Buat kode baru',
        'explanation' => 'Setiap kode bisa dipakai satu kali. Jika perlu kode lagi, buat kode baru. Kode lama tidak berlaku lagi.',
        'failed' => 'Kode cadangan gagal dimuat.',
    ],
];
