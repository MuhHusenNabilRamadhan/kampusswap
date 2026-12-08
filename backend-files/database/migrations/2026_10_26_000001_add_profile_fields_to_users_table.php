<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('prodi', 100)->nullable();
            $table->string('whatsapp', 20)->nullable();
            $table->unsignedSmallInteger('angkatan')->nullable();
            $table->string('fakultas', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['prodi', 'whatsapp', 'angkatan', 'fakultas']);
        });
    }
};
