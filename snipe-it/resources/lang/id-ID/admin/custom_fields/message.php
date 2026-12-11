<?php

return [
    'field' => [
        'invalid' => 'Kolom tersebut tidak ada.',
        'already_added' => 'Kolom sudah ditambahkan',
        'none_selected' => 'Tidak ada kolom yang dipilih',
        'create' => [
            'error' => 'Kolom gagal dibuat, silakan coba kembali.',
            'success' => 'Kolom telah berhasil dibuat.',
            'assoc_success' => 'Kolom berhasil ditambahkan ke grup atribut.',
        ],
        'update' => [
            'error' => 'Kolom tidak diperbarui, silakan coba kembali',
            'success' => 'Kolom berhasil diperbarui.',
        ],
        'delete' => [
            'confirm' => 'Apakah Anda yakin untuk menghapus kolom ini?',
            'error' => 'Terdapat kesalahan pada saat penghapusan kolom ini. Silakan coba kembali.',
            'success' => 'Kolom telah berhasil dihapus.',
            'in_use' => 'Kolom sedang digunakan.',
            'in_use_named' => ':name masih terpasang pada minimal satu grup atribut sehingga tidak dapat dihapus.',
            'bulk_success' => 'Kolom tambahan berhasil dihapus.|:count kolom tambahan berhasil dihapus.',
            'partial_success' => ':count kolom tambahan berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.|:count kolom tambahan berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.',
        ],
    ],
    'fieldset' => [
        'does_not_exist' => 'Grup Atribut tidak ada',
        'create' => [
            'error' => 'Grup Atribut gagal dibuat, silakan coba kembali.',
            'success' => 'Grup Atribut telah berhasil dibuat.',
        ],
        'update' => [
            'error' => 'Grup Atribut tidak diperbarui, silakan coba kembali',
            'success' => 'Grup Atribut berhasil diperbarui.',
        ],
        'delete' => [
            'confirm' => 'Apakah Anda yakin untuk menghapus grup atribut ini?',
            'error' => 'Terdapat kesalahan pada saat penghapusan grup atribut ini. Silakan coba kembali.',
            'success' => 'Grup Atribut telah berhasil dihapus.',
            'in_use' => 'Grup Atribut sedang digunakan.',
            'in_use_named' => ':name masih digunakan oleh minimal satu model aset sehingga tidak dapat dihapus.',
            'bulk_success' => 'Grup Atribut berhasil dihapus.|:count grup atribut berhasil dihapus.',
            'partial_success' => ':count grup atribut berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.|:count grup atribut berhasil dihapus, sisanya gagal dihapus. Lihat rincian di bawah.',
        ],
        'clone' => [
            'success' => 'Grup Atribut berhasil dikloning.',
        ],
    ],
    'fieldset_default_value' => [
        'error' => 'Terjadi kesalahan saat memvalidasi nilai default kelompok kolom.',
    ],
];
