<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('data_arsips', function (Blueprint $table) {
            $table->date('archive_date')->nullable()->index();
            $table->string('original_name')->nullable();
            $table->string('document_path')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('data_arsips')->whereNull('document_path')->update(['document_path' => '']);
        Schema::table('data_arsips', function (Blueprint $table) {
            $table->dropIndex(['archive_date']);
            $table->dropColumn(['archive_date', 'original_name']);
            $table->string('document_path')->nullable(false)->change();
        });
    }
};
