<?php

return [
    'does_not_exist' => 'Tidak ada komponen.',
    'create' => [
        'error' => 'Komponen gagal dibuat. Silakan coba lagi.',
        'success' => 'Komponen telah berhasil dibuat.',
    ],
    'update' => [
        'error' => 'Komponen gagal diperbarui. Silakan coba lagi.',
        'success' => 'Komponen telah berhasil diperbarui.',
    ],
    'restore' => [
        'error' => 'Komponen gagal dipulihkan, silakan coba lagi.',
        'success' => 'Komponen berhasil dipulihkan.',
    ],
    'delete' => [
        'confirm' => 'Apakah Anda yakin untuk menghapus komponen ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan komponen ini. Silakan coba kembali.',
        'success' => 'Komponen telah berhasil dihapus.',
        'error_qty' => 'Beberapa komponen jenis ini masih diperiksa. Silakan periksa dan coba lagi.',
    ],
    'checkout' => [
        'error' => 'Komponen gagal dipasang/diserahkan. Silakan coba lagi.',
        'success' => 'Komponen berhasil dipasang/diserahkan.',
        'user_does_not_exist' => 'Pengguna tidak terdaftar. Silakan coba kembali.',
        'unavailable' => 'Stok komponen tidak mencukupi: tersisa :remaining, diminta :requested.',
    ],
    'bulk' => [
        'no_components_selected' => 'Tidak ada komponen yang dipilih.',
        'no_action_selected' => 'Silakan pilih tindakan dari daftar.',
        'no_fields_updated' => 'Tidak ada kolom yang berubah, jadi tidak ada yang diperbarui.',
        'skipped_unauthorized' => ':count komponen dilewati karena Anda tidak memiliki izin mengubahnya.',
        'update' => [
            'success' => ':count komponen berhasil diperbarui.|:count komponen berhasil diperbarui.',
            'none_updated' => 'Komponen terpilih gagal diperbarui. Lihat rincian kesalahan di bawah.|Tidak ada komponen terpilih yang dapat diperbarui.',
        ],
        'delete' => [
            'success' => ':count komponen berhasil dihapus.|:count komponen berhasil dihapus.',
            'partial_success' => ':count komponen berhasil dihapus. Lihat rincian kesalahan untuk sisanya.|:count komponen berhasil dihapus. Lihat rincian kesalahan untuk sisanya.',
        ],
        'restore' => [
            'success' => ':count komponen berhasil dipulihkan.|:count komponen berhasil dipulihkan.',
        ],
        'checkin_selected' => [
            'no_rows_selected' => 'Tidak ada komponen terpasang yang dipilih.',
            'success' => ':unit_count unit dikembalikan dari :count pemasangan.|:unit_count unit dikembalikan dari :count pemasangan.',
        ],
    ],
    'checkin' => [
        'error' => 'Komponen gagal dikembalikan. Silakan coba lagi.',
        'success' => 'Komponen berhasil dikembalikan.',
        'user_does_not_exist' => 'Pengguna tidak terdaftar. Silakan coba kembali.',
    ],
    'not_found' => 'Komponen tidak ditemukan.',
];
