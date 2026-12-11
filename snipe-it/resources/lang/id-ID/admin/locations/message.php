<?php

return [
    'does_not_exist' => 'Lokasi tidak ada.',
    'assoc_users' => 'Lokasi ini saat ini tidak dapat dihapus karena merupakan lokasi digunakan setidaknya satu item atau pengguna, memiliki aset yang ditetapkan, atau merupakan lokasi induk dari lokasi lain. Harap ubah rekaman Anda agar tidak lagi merujuk ke lokasi ini dan coba lagi ',
    'assoc_assets' => 'Lokasi saat ini dikaitkan dengan setidaknya oleh satu aset dan tidak dapat dihapus. Perbarui aset Anda yang tidak ada referensi dari lokasi ini dan coba lagi. ',
    'assoc_child_loc' => 'Lokasi saat ini digunakan oleh induk salah satu dari turunan lokasi dan tidak dapat dihapus. Mohon perbarui lokasi Anda ke yang tidak ada referensi dengan lokasi ini dan coba kembali. ',
    'assigned_assets' => 'Aset yang Ditetapkan',
    'current_location' => 'Lokasi Saat Ini',
    'deleted_warning' => 'Lokasi ini telah dihapus. Harap pulihkan sebelum mencoba melakukan perubahan apa pun.',
    'create' => [
        'error' => 'Lokasi gagal dibuat, mohon coba kembali.',
        'success' => 'Lokasi berhasil dibuat.',
    ],
    'update' => [
        'error' => 'Lokasi gagal diperbarui, mohon coba kembali',
        'success' => 'Lokasi berhasil diperbarui.',
    ],
    'restore' => [
        'error' => 'Lokasi gagal dipulihkan, harap coba lagi',
        'success' => 'Lokasi berhasil dipulihkan.',
    ],
    'delete' => [
        'confirm' => 'Apakah Anda yakin untuk menghapus lokasi ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan lokasi ini. Silakan coba kembali.',
        'success' => 'Lokasi telah berhasil dihapus.',
    ],
    'bulkedit' => [
        'error' => 'Tidak ada kolom yang berubah, jadi tidak ada yang diperbarui.',
        'success' => 'Lokasi berhasil diperbarui.|:count lokasi berhasil diperbarui.',
        'warn' => 'Edit kolom di bawah untuk memperbarui lokasi ini. Kolom kosong tidak akan diubah.|Edit kolom di bawah untuk memperbarui :count lokasi terpilih. Kolom kosong tidak akan diubah.',
        'show_selected' => '1 lokasi terpilih|:count lokasi terpilih',
        'company_scope_mismatch_partial' => 'Perusahaan pada 1 lokasi tidak diubah karena masih ada item/pengguna dari perusahaan lain.|Perusahaan pada :count lokasi tidak diubah karena masih ada item/pengguna dari perusahaan lain.',
        'company_scope_mismatch_all' => 'Tidak ada lokasi yang diubah karena perusahaan tidak sesuai dengan item/pengguna di lokasi tersebut.|Tidak ada lokasi yang diubah karena perusahaan tidak sesuai dengan item/pengguna di :count lokasi terpilih.',
        'parent_company_mismatch_partial' => 'Induk/perusahaan pada 1 lokasi tidak diubah karena berbeda dengan perusahaan lokasi induknya.|Induk/perusahaan pada :count lokasi tidak diubah karena berbeda dengan perusahaan lokasi induknya.',
        'parent_company_mismatch_all' => 'Tidak ada perubahan disimpan karena berbeda perusahaan dengan lokasi induknya.|Tidak ada perubahan disimpan pada :count lokasi terpilih karena berbeda perusahaan dengan lokasi induknya.',
    ],
];
