<?php

declare(strict_types=1);

return [
    'button_help' => 'Jika tombol tidak berfungsi, buka alamat ini di browser Anda:',
    'new_password' => [
        'subject' => 'Buat kata sandi baru',
        'text' => 'Anda meminta kata sandi baru. Dengan tombol ini Anda bisa membuatnya. Tautan berlaku selama :minutes menit.',
        'button' => 'Buat kata sandi baru',
        'note' => 'Jika Anda tidak memintanya, abaikan email ini. Kata sandi Anda tidak berubah.',
    ],
    'email_check' => [
        'subject' => 'Konfirmasi email Anda',
        'text' => 'Konfirmasi bahwa email ini milik Anda. Tautan berlaku selama :minutes menit.',
        'button' => 'Konfirmasi email',
        'note' => 'Jika Anda tidak membuat akun, abaikan email ini.',
    ],
    'invitation' => [
        'subject' => 'Undangan ke tim studio',
        'text' => 'Studio mengundang Anda untuk bekerja di aplikasinya. Dengan tombol ini Anda membuat kata sandi sendiri. Tautan berlaku selama :days hari.',
        'button' => 'Terima undangan',
        'note' => 'Jika Anda tidak mengenal studio ini, abaikan email ini.',
    ],
    'member_invitation' => [
        'subject' => 'Akun Anda di studio kami',
        'text' => 'Studio membuat akun untuk Anda. Dengan tombol ini Anda membuat kata sandi, lalu Anda bisa melihat jadwal dan booking kelas. Tautan berlaku selama :days hari.',
        'button' => 'Buat kata sandi',
        'note' => 'Jika Anda tidak mengenal studio ini, abaikan email ini.',
    ],
    'invoice' => [
        'subject' => 'Invoice :number',
        'text' => 'Ini invoice :number dari studio, dengan total :total. Harga sudah termasuk pajak.',
        'button' => 'Buka invoice',
        'note' => 'Anda bisa mencetak invoice dari halaman itu.',
    ],
    'payment_received' => [
        'subject' => 'Pembayaran diterima untuk invoice :number',
        'text' => 'Studio menerima pembayaran Anda sebesar :total. Kredit Anda sudah aktif.',
        'button' => 'Lihat pembayaran',
        'note' => 'Jika Anda tidak membeli apa pun, hubungi studio.',
    ],
    'booked' => [
        'subject' => 'Booking berhasil: :class, :day',
        'text' => 'Anda punya tempat :spot di :class: :day, pukul :time, di :location. :cancel',
        'button' => 'Lihat booking saya',
        'note' => 'Jika Anda tidak meminta booking ini, hubungi studio.',
    ],
    'cancelled_in_time' => [
        'subject' => 'Booking dibatalkan: :class, :day',
        'text' => 'Booking Anda untuk tempat :spot di :class, :day, pukul :time, di :location sudah dibatalkan. Pembatalan ini tepat waktu, jadi kredit Anda kembali.',
        'button' => 'Lihat booking saya',
        'note' => 'Jika Anda tidak meminta pembatalan ini, hubungi studio.',
    ],
    'cancelled_late' => [
        'subject' => 'Booking dibatalkan: :class, :day',
        'text' => 'Booking Anda untuk tempat :spot di :class, :day, pukul :time, di :location sudah dibatalkan. Pembatalan ini melewati batas waktu, jadi kredit Anda hangus.',
        'button' => 'Lihat booking saya',
        'note' => 'Jika Anda tidak meminta pembatalan ini, hubungi studio.',
    ],
    'reminder' => [
        'subject' => 'Pengingat: :class, :day, :time',
        'text' => 'Jangan lupa sesi Anda: :class, :day, pukul :time, di :location. Tempat Anda :spot. :cancel',
        'button' => 'Lihat booking saya',
        'note' => 'Jika Anda tidak bisa datang, batalkan booking ini supaya tempatnya bisa dipakai member lain.',
    ],
];
