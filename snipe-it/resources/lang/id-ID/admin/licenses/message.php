<?php

return [
    'does_not_exist' => 'Lisensi tidak ada atau Anda tidak memiliki izin untuk melihatnya.',
    'user_does_not_exist' => 'Pengguna tidak ada atau Anda tidak memiliki izin untuk melihatnya.',
    'asset_does_not_exist' => 'Aset yang hendak di asosiasikan dengan lisensi ini tidak ada.',
    'owner_doesnt_match_asset' => 'Aset yang hendak di asosiasikan dengan lisensi ini di miliki oleh seseorang yang tidak masuk dalam daftar.',
    'assoc_users' => 'Lisensi ini masih digunakan oleh pengguna dan tidak dapat dihapus. Lepaskan alokasi lisensi terlebih dahulu sebelum menghapusnya.',
    'select_asset_or_person' => 'Anda harus memilih aset atau pengguna, namun tidak keduanya.',
    'not_found' => 'File Lisensi tidak ditemukan',
    'seats_available' => ':seat_count slot lisensi tersedia',
    'create' => [
        'error' => 'Gagal membuat lisensi, silakan coba kembali.',
        'success' => 'Berhasil membuat lisensi.',
    ],
    'deletefile' => [
        'error' => 'File belum terhapus. Silakan coba kembali.',
        'success' => 'File berhasil dihapus.',
    ],
    'upload' => [
        'error' => 'File belum terunggah. Silakan coba kembali.',
        'success' => 'File berhasil terunggah.',
        'nofiles' => 'Anda belum memilih file untuk diunggah, atau file yang akan diunggah terlalu besar ukurannya',
        'invalidfiles' => 'Satu atau lebih file Anda terlalu besar atau merupakan jenis filetype yang tidak diizinkan. Filetype yang diperbolehkan adalah png, gif, jpg, jpeg, doc, docx, pdf, txt, zip, rar, rtf, xml, dan lic.',
    ],
    'update' => [
        'error' => 'Gagal memperbarui lisensi, silakan coba kembali',
        'success' => 'Berhasil perbarui lisensi.',
    ],
    'delete' => [
        'confirm' => 'Apakah Anda yakin untuk menghapus lisensi ini?',
        'error' => 'Terdapat kesalahan pada saat penghapusan lisensi ini. Silakan coba kembali.',
        'success' => 'Lisensi telah berhasil dihapus.',
        'bulk_success' => 'Lisensi terpilih berhasil dihapus.',
        'partial_success' => 'Lisensi berhasil dihapus. Lihat rincian di bawah.|:count lisensi berhasil dihapus. Lihat rincian di bawah.',
        'bulk_checkout_warning' => ':license_name masih memiliki kuota yang terpakai sehingga tidak dapat dihapus. Lepaskan semua kuota terlebih dahulu.',
    ],
    'delete_with_checkin' => [
        'bulk_success' => ':count lisensi berhasil dihapus setelah melepas :seats kuota.',
        'partial_success' => ':count lisensi berhasil dihapus setelah melepas :seats kuota. Lihat rincian di bawah.',
    ],
    'checkout' => [
        'error' => 'Terdapat kesalahan pada saat pemberian lisensi ini. Silakan coba kembali.',
        'success' => 'Lisensi telah berhasil diberikan',
        'not_enough_seats' => 'Jumlah slot lisensi yang tersedia tidak mencukupi untuk dipinjam atau diambil',
        'mismatch' => 'Slot lisensi yang diberikan tidak cocok dengan lisensi',
        'unavailable' => 'Slot lisensi ini tidak tersedia untuk dipinjam atau diambil.',
        'license_is_inactive' => 'Lisensi ini telah kedaluwarsa atau dihentikan.',
    ],
    'checkin' => [
        'error' => 'Terdapat kesalahan pada saat penerimaan lisensi ini. Silakan coba kembali.',
        'not_reassignable' => 'Tempat sudah digunakan',
        'success' => 'Lisensi telah berhasil diterima',
    ],
    'import' => [
        'no_free_seats' => 'Lisensi ":license" tidak memiliki kuota kosong. ":target" tidak ditetapkan ke kuota.',
    ],
];
