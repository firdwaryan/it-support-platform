<?php

return [
    'does_not_exist' => 'Label status tidak ada.',
    'deleted_label' => 'Label Status yang dihapus',
    'assoc_assets' => 'Saat ini label status tersebut terhubung dengan 1 aset dan tidak dapat dihapus. Silakan perbarui aset Anda sehingga tidak terhubung dan kemudian coba kembali. ',
    'create' => [
        'error' => 'Label status gagal dibuat, silakan coba lagi.',
        'success' => 'Berhasil membuat label status.',
    ],
    'update' => [
        'error' => 'Gagal perbarui label status, silakan coba kembali',
        'success' => 'Berhasil perbarui label status.',
    ],
    'delete' => [
        'confirm' => 'Anda yakin untuk menghapus model label status ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan label status ini. Silakan coba kembali.',
        'success' => 'Berhasil menghapus label status.',
        'bulk_success' => 'Label Status berhasil dihapus.|:count label status berhasil dihapus.',
        'partial_success' => 'Label Status berhasil dihapus. Lihat rincian di bawah.|:count label status berhasil dihapus. Lihat rincian di bawah.',
    ],
    'help' => [
        'undeployable' => 'Aset ini tidak dapat diberikan kepada siapapun.',
        'deployable' => 'Aset ini dapat dipakai. Setelah ditetapkan, simbol status akan berubah menjadi <i class="fas fa-circle text-blue"></i> <strong>Dipakai</strong>.',
        'archived' => 'Aset ini tidak dapat diperiksa, dan hanya akan muncul di tampilan Arsip. Ini berguna untuk menyimpan informasi tentang aset untuk tujuan anggaran / sejarah namun menjauhkan mereka dari daftar aset sehari-hari.',
        'pending' => 'Aset ini belum bisa diberikan kepada siapapun, sering digunakan untuk barang yang sedang diperbaiki, namun diperkirakan akan kembali beredar.',
    ],
    'not_found' => 'Label Status tidak ditemukan.',
];
