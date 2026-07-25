<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mediables', function (Blueprint $table) {
            $table->id();

            $table->foreignId('file_id')->constrained()->cascadeOnDelete();
            $table->morphs('mediable');

            $table->string('title')->nullable();
            $table->text('alt')->nullable();

            $table->string('collection')->nullable(); // e.g. avatar, gallery, cover
            $table->unsignedInteger('order')->default(0);

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mediables');
    }
};
