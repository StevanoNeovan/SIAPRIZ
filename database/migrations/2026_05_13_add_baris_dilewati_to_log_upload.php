<?php
// database/migrations/xxxx_xx_xx_add_baris_dilewati_to_log_upload.php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('log_upload', function (Blueprint $table) {
            $table->unsignedInteger('baris_dilewati')->default(0)->after('baris_gagal');
        });
    }

    public function down(): void
    {
        Schema::table('log_upload', function (Blueprint $table) {
            $table->dropColumn('baris_dilewati');
        });
    }
};