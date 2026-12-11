<?php

return [
    'does_not_exist' => 'Aksesoris [:id] tidak ada.',
    'not_found' => 'Aksesoris tersebut tidak ditemukan.',
    'assoc_users' => 'Aksesoris ini saat ini masih digunakan oleh :count pengguna. Kembalikan terlebih dahulu sebelum menghapus.',
    'create' => [
        'error' => 'Aksesoris gagal dibuat, mohon ulangi kembali.',
        'success' => 'Aksesoris berhasil dibuat.',
    ],
    'update' => [
        'error' => 'Aksesoris gagal diperbarui, mohon ulangi kembali',
        'success' => 'Aksesoris berhasil diperbarui.',
    ],
    'delete' => [
        'confirm' => 'Apakah Anda yakin menghapus aksesoris ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan aksesoris ini. Silakan coba kembali.',
        'success' => 'Aksesoris berhasil terhapus.',
        'bulk_success' => 'Aksesoris berhasil dihapus.|:count aksesoris berhasil dihapus.',
        'partial_success' => ':count aksesoris berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.|:count aksesoris berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.',
    ],
    'checkout' => [
        'error' => 'Aksesoris gagal diserahkan. Silakan coba lagi.',
        'success' => 'Aksesoris berhasil diserahkan.',
        'unavailable' => 'Aksesoris tidak tersedia untuk dipinjam atau diambil. Periksa jumlah yang tersedia',
        'user_does_not_exist' => 'Terdapat kesalahan pada pengguna ini. Silakan coba kembali.',
        'checkout_qty' => [
            'lte' => 'Saat ini hanya ada satu aksesoris jenis ini yang tersedia, dan Anda mencoba meminjam atau mengambil :checkout_qty. Harap sesuaikan jumlah pinjaman-pengambilan atau total stok aksesoris ini dan coba lagi.|Terdapat :number_currently_remaining total aksesoris yang tersedia, dan Anda mencoba meminjam atau mengambil :checkout_qty. Harap sesuaikan jumlah pinjaman-pengambilan atau total stok aksesoris ini dan coba lagi.',
        ],
    ],
    'checkin' => [
        'error' => 'Aksesoris gagal dikembalikan. Silakan coba lagi.',
        'success' => 'Aksesoris berhasil dikembalikan.',
        'user_does_not_exist' => 'Terdapat kesalahan pada pengguna ini. Silakan coba kembali.',
    ],
    'restore' => [
        'error' => 'Aksesoris gagal dipulihkan, silakan coba lagi.',
        'success' => 'Aksesoris berhasil dipulihkan.',
    ],
    'bulk' => [
        'no_accessories_selected' => 'Tidak ada aksesoris yang dipilih.',
        'no_action_selected' => 'Silakan pilih tindakan dari daftar.',
        'no_fields_updated' => 'Tidak ada kolom yang berubah, jadi tidak ada yang diperbarui.',
        'skipped_unauthorized' => ':count aksesoris dilewati karena Anda tidak memiliki izin mengubahnya.',
        'update' => [
            'success' => ':count aksesoris berhasil diperbarui.|:count aksesoris berhasil diperbarui.',
            'none_updated' => 'Aksesoris terpilih gagal diperbarui. Lihat rincian kesalahan di bawah.|Tidak ada aksesoris terpilih yang dapat diperbarui.',
        ],
        'restore' => [
            'success' => ':count aksesoris berhasil dipulihkan.|:count aksesoris berhasil dipulihkan.',
        ],
        'checkin_selected' => [
            'no_rows_selected' => 'Tidak ada aksesoris yang sedang dipakai yang dipilih.',
            'success' => ':count penyerahan aksesoris berhasil dikembalikan.|:count penyerahan aksesoris berhasil dikembalikan.',
        ],
    ],
    'invalid_category_type' => 'Jenis kategori tidak sesuai untuk aksesoris.',
];
