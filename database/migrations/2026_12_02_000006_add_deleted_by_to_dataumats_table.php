<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dataumats', function (Blueprint $table) {
            $table->unsignedBigInteger('deleted_by')->nullable()->after('updated_by'); // shown in the Arsip Terhapus
        });
    }

    public function down(): void
    {
        Schema::table('dataumats', function (Blueprint $table) {
            $table->dropColumn('deleted_by');
        });
    }
};
