<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->constrained();
            $table->foreignId('cod_point_id')->constrained();
            $table->string('title', 100);
            $table->text('description');
            $table->unsignedInteger('price');          // harga kasar (bukan harga final)
            $table->boolean('negotiable')->default(true);
            $table->string('condition', 20);
            $table->string('completeness', 255);
            $table->string('prodi', 100)->nullable();
            $table->string('status', 20)->default('available'); // available | reserved
            $table->timestamp('listed_at');            // awal siklus tayang saat ini
            $table->timestamp('expires_at');           // habis masa tayang (30 hari)
            $table->softDeletes();
            $table->timestamps();

            $table->index(['expires_at', 'status']);
            $table->index('category_id');
            $table->index('price');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
