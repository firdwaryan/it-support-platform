<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Kolom profil pengguna (username, department_id, location_id, jobtitle, activated, last_login)
     * sudah tersedia langsung pada tabel bersama `users` milik Snipe-IT / it_platform.
     */
    public function up(): void {}

    public function down(): void {}
};
