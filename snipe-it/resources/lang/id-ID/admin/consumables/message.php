<?php

return [
    'invalid_category_type' => 'Kategori harus merupakan kategori barang habis pakai.',
    'does_not_exist' => 'Barang Habis Pakai tidak terdaftar.',
    'create' => [
        'error' => 'Barang Habis Pakai tidak berhasil dibuat, silakan mencoba lagi.',
        'success' => 'Barang Habis Pakai telah berhasil dibuat.',
    ],
    'update' => [
        'error' => 'Barang Habis Pakai tidak berhasil diperbarui, silakan mencoba lagi',
        'success' => 'Barang Habis Pakai telah berhasil diperbarui.',
    ],
    'delete' => [
        'confirm' => 'Apakah Anda yakin untuk menghapus Barang Habis Pakai ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan Barang Habis Pakai ini. Silakan coba kembali.',
        'success' => 'Barang Habis Pakai telah berhasil dihapus.',
        'bulk_success' => 'Barang habis pakai berhasil dihapus.|:count barang habis pakai berhasil dihapus.',
        'partial_success' => ':count barang habis pakai berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.|:count barang habis pakai berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.',
    ],
    'checkout' => [
        'error' => 'Barang habis pakai gagal diserahkan. Silakan coba lagi.',
        'success' => 'Barang habis pakai berhasil diserahkan.',
        'user_does_not_exist' => 'Pengguna tidak terdaftar. Silakan coba kembali.',
        'unavailable' => 'Tidak cukup barang habis pakai untuk checkout ini. Harap periksa jumlah yang tersisa. ',
    ],
    'consumed' => [
        'success' => 'Distribusi berhasil ditandai sebagai terpakai.',
        'bulk_success' => ':count distribusi ditandai sebagai terpakai.|:count distribusi ditandai sebagai terpakai.',
        'already' => 'Distribusi tersebut sudah ditandai terpakai sebelumnya.',
        'error' => 'Gagal menandai distribusi sebagai terpakai, silakan coba lagi.',
        'no_rows_selected' => 'Tidak ada distribusi valid yang dipilih.',
    ],
    'checkin' => [
        'error' => 'Barang habis pakai gagal dikembalikan. Silakan coba lagi.',
        'success' => 'Barang habis pakai berhasil dikembalikan.',
        'user_does_not_exist' => 'Pengguna tidak terdaftar. Silakan coba kembali.',
    ],
    'restore' => [
        'error' => 'Barang habis pakai gagal dipulihkan, silakan coba lagi.',
        'success' => 'Barang habis pakai berhasil dipulihkan.',
    ],
    'bulk' => [
        'no_consumables_selected' => 'Tidak ada barang habis pakai yang dipilih.',
        'no_action_selected' => 'Silakan pilih tindakan dari daftar.',
        'no_fields_updated' => 'Tidak ada kolom yang berubah, jadi tidak ada yang diperbarui.',
        'skipped_unauthorized' => ':count barang habis pakai dilewati karena Anda tidak memiliki izin mengubahnya.',
        'update' => [
            'success' => ':count barang habis pakai berhasil diperbarui.|:count barang habis pakai berhasil diperbarui.',
            'none_updated' => 'Barang habis pakai terpilih gagal diperbarui. Lihat rincian kesalahan di bawah.|Tidak ada barang habis pakai terpilih yang dapat diperbarui.',
        ],
        'restore' => [
            'success' => ':count barang habis pakai berhasil dipulihkan.|:count barang habis pakai berhasil dipulihkan.',
        ],
    ],
    'not_found' => 'Barang habis pakai tidak ditemukan.',
];
