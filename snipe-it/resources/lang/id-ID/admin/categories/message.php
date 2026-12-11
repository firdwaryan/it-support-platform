<?php

return [
    'does_not_exist' => 'Kategori tidak ada.',
    'assoc_models' => 'Kategori ini saat ini dikaitkan dengan setidaknya satu model dan tidak dapat dihapus. Perbarui model Anda yang tidak ada referensi dari kategori ini dan coba lagi. ',
    'assoc_items' => 'Kategori ini masih digunakan oleh setidaknya satu :asset_type dan tidak dapat dihapus. Pindahkan :asset_type tersebut ke kategori lain terlebih dahulu lalu coba lagi.',
    'create' => [
        'error' => 'Kategori gagal dibuat. Silakan coba lagi.',
        'success' => 'Kategori telah berhasil dibuat.',
    ],
    'update' => [
        'error' => 'Kategori gagal diperbarui. Silakan coba lagi.',
        'success' => 'Pembaruan kategori berhasil.',
        'cannot_change_category_type' => 'Anda tidak dapat mengubah jenis kategori setelah dibuat',
    ],
    'delete' => [
        'confirm' => 'Apakah Anda yakin untuk menghapus kategori ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan kategori ini. Silakan coba kembali.',
        'success' => 'Kategori berhasil dihapus.',
        'bulk_success' => 'Kategori berhasil dihapus.|:count kategori berhasil dihapus.',
        'partial_success' => 'Kategori berhasil dihapus. Lihat info tambahan dibawah. | :count katergori berhasil dihapus. Lihat info tambahan dibawah.',
    ],
    'bulkedit' => [
        'warn' => 'Anda akan mengubah pengaturan kategori berikut:|Anda akan mengubah pengaturan :count kategori berikut:',
        'no_selection' => 'Pilih minimal satu kategori untuk diubah.',
        'no_changes' => 'Tidak ada kolom yang berubah, jadi tidak ada yang diperbarui.',
        'success' => 'Kategori berhasil diperbarui.|:count kategori berhasil diperbarui.',
    ],
];
