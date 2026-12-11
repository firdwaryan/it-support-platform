<?php

return [
    'deleted' => 'Model aset yang dihapus',
    'does_not_exist' => 'Model tidak ada.',
    'no_association' => 'Model perangkat belum terhubung atau sudah dihapus.',
    'no_association_fix' => 'Klik tombol Edit untuk memilih model perangkat yang sesuai agar kategori dan spesifikasi tampil benar.',
    'assoc_users' => 'Saat ini model tersebut terhubung dengan 1 atau lebih dengan aset dan tidak dapat dihapus. Silakan hapus aset terlebih dahulu, kemudian coba hapus kembali. ',
    'invalid_category_type' => 'Kategori ini harus berupa kategori aset.',
    'create' => [
        'error' => 'Model gagal dibuat, silakan coba kembali.',
        'success' => 'Berhasil membuat model.',
        'duplicate_set' => 'Model perangkat dengan nama, merek, dan nomor model yang sama sudah ada.',
    ],
    'update' => [
        'error' => 'Model gagal diperbarui, silakan coba kembali',
        'success' => 'Berhasil memperbarui Model.',
    ],
    'delete' => [
        'confirm' => 'Anda yakin untuk menghapus model aset ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan model. Silakan coba kembali.',
        'success' => 'Model berhasil terhapus.',
    ],
    'restore' => [
        'error' => 'Model gagal dipulihkan. Silakan coba lagi.',
        'success' => 'Berhasil memulihkan model.',
    ],
    'bulkedit' => [
        'error' => 'Tidak ada kolom yang berubah, jadi tidak ada yang diperbarui.',
        'success' => 'Model berhasil diperbarui. |:model_count model berhasil diperbarui.',
        'warn' => 'Anda akan memperbarui properti model berikut:|Anda akan mengedit properti dari :model_count model berikut:',
    ],
    'bulkdelete' => [
        'error' => 'Tidak ada model yang dipilih, jadi tidak ada yang dihapus.',
        'nothing_deletable' => 'Tidak ada model terpilih yang dapat dihapus karena masih memiliki aset terkait.',
        'success' => 'Model dihapus!|:success_count model dihapus!',
        'success_partial' => ':success_count model telah dihapus, tetapi :fail_count tidak dapat dihapus karena masih memiliki aset yang terkait dengannya.',
    ],
    'merge' => [
        'min_two' => 'Pilih minimal dua model untuk digabungkan.',
        'no_target' => 'Pilih model tujuan yang ingin dipertahankan.',
        'not_found' => 'Satu atau lebih model terpilih tidak dapat dimuat. Muat ulang halaman lalu coba lagi.',
        'information' => 'Anda akan menggabungkan :count model. Pilih model yang ingin dipertahankan; seluruh aset dari model lain akan dipindahkan ke model tersebut lalu model lama dihapus.',
        'warning' => 'Tindakan ini tidak dapat dibatalkan. Aset yang dipindahkan akan mengikuti kategori, grup atribut, dan penyusutan model tujuan.',
        'pick_target' => 'Model mana yang ingin dipertahankan?',
        'success' => 'Berhasil menggabungkan :source_count model ke ":target". :asset_count aset telah dipindahkan.',
    ],
];
