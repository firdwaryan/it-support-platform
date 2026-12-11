<?php

return [
    'superuser' => [
        'name' => 'Super Pengguna',
        'note' => 'Menentukan apakah pengguna memiliki akses penuh ke seluruh fitur admin. Pengaturan ini mengesampingkan semua batasan hak akses spesifik di sistem.',
    ],
    'admin' => [
        'name' => 'Akses Admin',
        'note' => 'Memberikan akses ke sebagian besar fitur sistem KECUALI Pengaturan Sistem Admin (dapat mengelola pengguna, lokasi, kategori, aset, dll.).',
    ],
    'import' => [
        'name' => 'Impor CSV',
        'note' => 'Mengizinkan pengguna melakukan impor CSV meskipun akses edit manual di modul lain dibatasi.',
    ],
    'reports' => [
        'name' => 'Akses Laporan',
        'note' => 'Memberikan akses ke bagian Laporan pada aplikasi.',
    ],
    'assets' => [
        'name' => 'Aset',
        'note' => 'Memberikan akses ke bagian Perangkat IT (Aset) pada aplikasi.',
    ],
    'assetsview' => [
        'name' => 'Lihat Aset',
        'note' => 'Pengguna dapat melihat daftar, detail, riwayat edit/serah terima, serta dokumen model aset (tanpa mengubah atau menghapus).',
    ],
    'assetscreate' => [
        'name' => 'Tambah Aset Baru',
    ],
    'assetsedit' => [
        'name' => 'Edit Aset',
    ],
    'assetsdelete' => [
        'name' => 'Hapus Aset',
    ],
    'assetscheckin' => [
        'name' => 'Pengembalian (Checkin)',
        'note' => 'Menerima kembali aset yang sedang dipakai ke dalam inventaris.',
    ],
    'assetscheckout' => [
        'name' => 'Penyerahan (Checkout)',
        'note' => 'Menyerahkan aset dari inventaris kepada pengguna, lokasi, atau aset lain.',
    ],
    'assetsaudit' => [
        'name' => 'Audit Aset',
        'note' => 'Mengizinkan pengguna mencatat hasil audit fisik pada aset.',
    ],
    'assetsviewrequestable' => [
        'name' => 'Lihat Item yang Dapat Diminta',
        'note' => 'Mengizinkan pengguna melihat daftar item yang ditandai dapat diminta.',
    ],
    'assetsviewencrypted-custom-fields' => [
        'name' => 'Lihat Kolom Tambahan Terenkripsi',
        'note' => 'Mengizinkan pengguna melihat dan mengubah kolom tambahan terenkripsi pada aset.',
    ],
    'accessories' => [
        'name' => 'Aksesoris',
        'note' => 'Memberikan akses ke bagian Aksesoris pada aplikasi.',
    ],
    'accessoriesview' => [
        'name' => 'Lihat Aksesoris',
    ],
    'accessoriescreate' => [
        'name' => 'Tambah Aksesoris Baru',
    ],
    'accessoriesedit' => [
        'name' => 'Edit Aksesoris',
    ],
    'accessoriesdelete' => [
        'name' => 'Hapus Aksesoris',
    ],
    'accessoriescheckout' => [
        'name' => 'Serahkan Aksesoris',
        'note' => 'Menyerahkan stok aksesoris dari inventaris.',
    ],
    'accessoriescheckin' => [
        'name' => 'Kembalikan Aksesoris',
        'note' => 'Menerima kembali aksesoris ke dalam inventaris.',
    ],
    'accessoriesfiles' => [
        'name' => 'Kelola File Aksesoris',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait aksesoris.',
    ],
    'assetsfiles' => [
        'name' => 'Kelola File Aset',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait aset.',
    ],
    'usersfiles' => [
        'name' => 'Kelola File Pengguna',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait pengguna.',
    ],
    'modelsfiles' => [
        'name' => 'Kelola File Model Aset',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait model aset.',
    ],
    'departmentsfiles' => [
        'name' => 'Kelola File Departemen',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait departemen.',
    ],
    'suppliersfiles' => [
        'name' => 'Kelola File Pemasok',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait pemasok.',
    ],
    'locationsfiles' => [
        'name' => 'Kelola File Lokasi',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait lokasi.',
    ],
    'companiesfiles' => [
        'name' => 'Kelola File Perusahaan',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait perusahaan.',
    ],
    'consumablesfiles' => [
        'name' => 'Kelola File Barang Habis Pakai',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait barang habis pakai.',
    ],
    'consumables' => [
        'name' => 'Barang Habis Pakai',
        'note' => 'Memberikan akses ke bagian Barang Habis Pakai pada aplikasi.',
    ],
    'consumablesview' => [
        'name' => 'Lihat Barang Habis Pakai',
    ],
    'consumablescreate' => [
        'name' => 'Tambah Barang Habis Pakai Baru',
    ],
    'consumablesedit' => [
        'name' => 'Edit Barang Habis Pakai',
    ],
    'consumablesdelete' => [
        'name' => 'Hapus Barang Habis Pakai',
    ],
    'consumablescheckout' => [
        'name' => 'Distribusi Barang Habis Pakai',
        'note' => 'Mengeluarkan stok barang habis pakai dari inventaris.',
    ],
    'licenses' => [
        'name' => 'Lisensi',
        'note' => 'Memberikan akses ke bagian Software & Lisensi pada aplikasi.',
    ],
    'licensesview' => [
        'name' => 'Lihat Lisensi',
    ],
    'licensescreate' => [
        'name' => 'Tambah Lisensi Baru',
    ],
    'licensesedit' => [
        'name' => 'Edit Lisensi',
    ],
    'licensesdelete' => [
        'name' => 'Hapus Lisensi',
    ],
    'licensescheckout' => [
        'name' => 'Tetapkan Lisensi',
        'note' => 'Mengizinkan penetapan kuota lisensi ke aset atau pengguna.',
    ],
    'licensescheckin' => [
        'name' => 'Lepas Lisensi',
        'note' => 'Mengizinkan pelepasan kuota lisensi dari aset atau pengguna.',
    ],
    'licensesfiles' => [
        'name' => 'Kelola File Lisensi',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait lisensi.',
    ],
    'componentsfiles' => [
        'name' => 'Kelola File Komponen',
        'note' => 'Mengizinkan unggah, unduh, dan hapus file terkait komponen.',
    ],
    'licenseskeys' => [
        'name' => 'Kelola Product Key Lisensi',
        'note' => 'Mengizinkan pengguna melihat product key dari lisensi software.',
    ],
    'components' => [
        'name' => 'Komponen',
        'note' => 'Memberikan akses ke bagian Komponen & Sparepart pada aplikasi.',
    ],
    'componentsview' => [
        'name' => 'Lihat Komponen',
    ],
    'componentscreate' => [
        'name' => 'Tambah Komponen Baru',
    ],
    'componentsedit' => [
        'name' => 'Edit Komponen',
    ],
    'componentsdelete' => [
        'name' => 'Hapus Komponen',
    ],
    'componentscheckout' => [
        'name' => 'Pasang Komponen',
        'note' => 'Memasang stok komponen ke perangkat aset.',
    ],
    'componentscheckin' => [
        'name' => 'Lepas Komponen',
        'note' => 'Mengembalikan komponen dari aset ke stok inventaris.',
    ],
    'kits' => [
        'name' => 'Kit yang telah ditentukan sebelumnya',
        'note' => 'Memberikan akses ke bagian Paket Perangkat (Predefined Kits).',
    ],
    'kitsview' => [
        'name' => 'Lihat Paket Perangkat',
    ],
    'kitscreate' => [
        'name' => 'Tambah Paket Perangkat Baru',
    ],
    'kitsedit' => [
        'name' => 'Edit Paket Perangkat',
    ],
    'kitsdelete' => [
        'name' => 'Hapus Paket Perangkat',
    ],
    'users' => [
        'name' => 'Pengguna',
        'note' => 'Memberikan akses ke bagian Manajemen Pengguna pada aplikasi.',
    ],
    'usersview' => [
        'name' => 'Tampilkan Pengguna',
        'note' => 'Pengguna dapat melihat profil serta riwayat edit dan serah terima pengguna (akses file diatur terpisah oleh izin Kelola File Pengguna).',
    ],
    'userscreate' => [
        'name' => 'Tambah Pengguna Baru',
    ],
    'usersedit' => [
        'name' => 'Edit Pengguna',
    ],
    'usersdelete' => [
        'name' => 'Hapus Pengguna',
    ],
    'models' => [
        'name' => 'Models',
        'note' => 'Memberikan akses ke bagian Model Aset pada aplikasi.',
    ],
    'modelsview' => [
        'name' => 'Lihat Model',
    ],
    'modelscreate' => [
        'name' => 'Tambah Model Baru',
    ],
    'modelsedit' => [
        'name' => 'Edit Model',
    ],
    'modelsdelete' => [
        'name' => 'Hapus Model',
    ],
    'categories' => [
        'name' => 'Kategori',
        'note' => 'Memberikan akses ke bagian Kategori Aset pada aplikasi.',
    ],
    'categoriesview' => [
        'name' => 'Lihat Kategori',
    ],
    'categoriescreate' => [
        'name' => 'Tambah Kategori Baru',
    ],
    'categoriesedit' => [
        'name' => 'Edit Kategori',
    ],
    'categoriesdelete' => [
        'name' => 'Hapus Kategori',
    ],
    'departments' => [
        'name' => 'Departemen',
        'note' => 'Memberikan akses ke bagian Departemen / Divisi pada aplikasi.',
    ],
    'departmentsview' => [
        'name' => 'Lihat Departemen',
    ],
    'departmentscreate' => [
        'name' => 'Tambah Departemen Baru',
    ],
    'departmentsedit' => [
        'name' => 'Edit Departemen',
    ],
    'departmentsdelete' => [
        'name' => 'Hapus Departemen',
    ],
    'locations' => [
        'name' => 'Lokasi',
        'note' => 'Memberikan akses ke bagian Lokasi pada aplikasi.',
    ],
    'locationsview' => [
        'name' => 'Lihat Lokasi',
    ],
    'locationscreate' => [
        'name' => 'Tambah Lokasi Baru',
    ],
    'locationsedit' => [
        'name' => 'Edit Lokasi',
    ],
    'locationsdelete' => [
        'name' => 'Hapus Lokasi',
    ],
    'status-labels' => [
        'name' => 'Label Status',
        'note' => 'Memberikan akses ke bagian Status Label yang digunakan pada Aset.',
    ],
    'statuslabelsview' => [
        'name' => 'Lihat Status Label',
    ],
    'statuslabelscreate' => [
        'name' => 'Tambah Status Label Baru',
    ],
    'statuslabelsedit' => [
        'name' => 'Edit Status Label',
    ],
    'statuslabelsdelete' => [
        'name' => 'Hapus Status Label',
    ],
    'custom-fields' => [
        'name' => 'Kolom Tambahan',
        'note' => 'Memberikan akses ke bagian Kolom Tambahan (Custom Fields) untuk Aset.',
    ],
    'customfieldsview' => [
        'name' => 'Lihat Kolom Tambahan',
    ],
    'customfieldscreate' => [
        'name' => 'Tambah Kolom Tambahan Baru',
    ],
    'customfieldsedit' => [
        'name' => 'Edit Kolom Tambahan',
    ],
    'customfieldsdelete' => [
        'name' => 'Hapus Kolom Tambahan',
    ],
    'suppliers' => [
        'name' => 'Pemasok',
        'note' => 'Memberikan akses ke bagian Pemasok / Vendor pada aplikasi.',
    ],
    'suppliersview' => [
        'name' => 'Lihat Pemasok',
    ],
    'supplierscreate' => [
        'name' => 'Tambah Pemasok Baru',
    ],
    'suppliersedit' => [
        'name' => 'Edit Pemasok',
    ],
    'suppliersdelete' => [
        'name' => 'Hapus Pemasok',
    ],
    'manufacturers' => [
        'name' => 'Merek',
        'note' => 'Memberikan akses ke bagian Merek / Merek pada aplikasi.',
    ],
    'manufacturersview' => [
        'name' => 'Lihat Merek',
    ],
    'manufacturerscreate' => [
        'name' => 'Tambah Merek Baru',
    ],
    'manufacturersedit' => [
        'name' => 'Edit Merek',
    ],
    'manufacturersdelete' => [
        'name' => 'Hapus Merek',
    ],
    'companies' => [
        'name' => 'Perusahaan',
        'note' => 'Memberikan akses ke bagian Perusahaan pada aplikasi.',
    ],
    'companiesview' => [
        'name' => 'Lihat Perusahaan',
    ],
    'companiescreate' => [
        'name' => 'Tambah Perusahaan Baru',
    ],
    'companiesedit' => [
        'name' => 'Edit Perusahaan',
    ],
    'companiesdelete' => [
        'name' => 'Hapus Perusahaan',
    ],
    'user-self-accounts' => [
        'name' => 'Akun Mandiri Pengguna',
        'note' => 'Mengizinkan pengguna non-admin mengelola beberapa pengaturan akun mereka sendiri.',
    ],
    'selftwo-factor' => [
        'name' => 'Kelola Autentikasi Dua Faktor (2FA)',
        'note' => 'Mengizinkan pengguna mengaktifkan atau menonaktifkan 2FA pada akunnya sendiri.',
    ],
    'selfapi' => [
        'name' => 'Kelola Token API',
        'note' => 'Mengizinkan pengguna membuat, melihat, dan mencabut token API milik sendiri.',
    ],
    'selfedit-location' => [
        'name' => 'Edit Lokasi Pribadi',
        'note' => 'Mengizinkan pengguna mengubah lokasi pada akunnya sendiri.',
    ],
    'selfcheckout-assets' => [
        'name' => 'Ambil Aset Mandiri (Self Checkout)',
        'note' => 'Mengizinkan pengguna melakukan checkout aset untuk diri sendiri tanpa melalui admin.',
    ],
    'selfview-purchase-cost' => [
        'name' => 'Lihat Harga Pembelian',
        'note' => 'Mengizinkan pengguna melihat harga pembelian item pada halaman akunnya.',
    ],
    'depreciations' => [
        'name' => 'Manajemen Penyusutan',
        'note' => 'Mengizinkan pengguna melihat dan mengelola perhitungan penyusutan nilai aset.',
    ],
    'depreciationsview' => [
        'name' => 'Lihat Detail Penyusutan',
    ],
    'depreciationsedit' => [
        'name' => 'Edit Pengaturan Penyusutan',
    ],
    'depreciationsdelete' => [
        'name' => 'Hapus Data Penyusutan',
    ],
    'depreciationscreate' => [
        'name' => 'Tambah Data Penyusutan',
    ],
    'grant_all' => 'Berikan semua izin untuk :area',
    'deny_all' => 'Tolak semua izin untuk :area',
    'inherit_all' => 'Ikuti semua izin :area dari grup',
    'grant' => 'Berikan Izin untuk :area',
    'deny' => 'Tolak Izin untuk :area',
    'inherit' => 'Ikuti Izin :area dari grup',
    'use_groups' => 'Disarankan menggunakan Grup Hak Akses dibandingkan izin per individu agar pengelolaan lebih mudah.',
];
