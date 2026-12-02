<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('dataumats', function (Blueprint $table) {
            // map pin of the member's home (WGS84); both set or both empty
            $table->decimal('latitude', 10, 7)->nullable()->after('alamat');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
        });
    }

    public function down(): void
    {
        Schema::table('dataumats', function (Blueprint $table) {
            $table->dropColumn(['latitude', 'longitude']);
        });
    }
};
