<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chatbot_rules', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60);
            $table->json('keywords');           // daftar kata kunci
            $table->text('template');           // jawaban, boleh memakai {price}, {condition}, dst.
            $table->unsignedSmallInteger('priority')->default(100); // kecil = dicek dulu
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chatbot_rules');
    }
};
