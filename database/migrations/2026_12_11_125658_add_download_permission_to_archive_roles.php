<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('roles')->whereIn('name', ['Admin', 'Staff', 'Pimpinan', 'Auditor', 'Validator', 'Editor Arsip'])->pluck('id') as $id) {
            DB::table('hak_akses')->insertOrIgnore([
                'role_id' => $id, 'izin' => 'arsip.download', 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('hak_akses')->where('izin', 'arsip.download')->delete();
    }
};
