<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kotas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_kota')->unique();
            $table->timestamps();
        });

        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kota_id')->constrained('kotas')->restrictOnDelete();
            $table->string('nama_group');
            $table->timestamps();
            $table->unique(['kota_id', 'nama_group']);
        });

        Schema::create('viharas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('group_id')->constrained('groups')->restrictOnDelete();
            $table->string('nama_vihara');
            $table->timestamps();
            $table->index(['group_id', 'nama_vihara']);
        });

        Schema::create('panditas', function (Blueprint $table) {
            $table->id();
            $table->string('nama_pandita')->unique();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('panditas');
        Schema::dropIfExists('viharas');
        Schema::dropIfExists('groups');
        Schema::dropIfExists('kotas');
    }
};
