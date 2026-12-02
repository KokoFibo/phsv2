<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dataumats', function (Blueprint $table) {
            $table->id();
            // City and group are derived through the vihara — no denormalised copies to drift out of sync.
            $table->foreignId('vihara_id')->constrained('viharas')->restrictOnDelete();
            $table->foreignId('pandita_id')->nullable()->constrained('panditas')->restrictOnDelete();
            $table->foreignId('vihara_asal')->nullable()->constrained('viharas')->nullOnDelete();

            $table->string('nama_umat');
            $table->string('nama_alias')->nullable();
            $table->string('mandarin')->nullable();
            $table->string('gender', 10)->nullable();      // male | female
            $table->date('tgl_lahir')->nullable();
            $table->text('alamat')->nullable();
            $table->string('telp', 40)->nullable();
            $table->string('hp', 40)->nullable();
            $table->string('email')->nullable();
            $table->string('pengajak')->nullable();
            $table->string('penjamin')->nullable();
            $table->date('tgl_mohonTao')->nullable();      // lunar date is computed on the fly
            $table->date('tgl_sd3h')->nullable();
            $table->date('tgl_vtotal')->nullable();
            $table->string('status', 20)->default('active'); // active | inactive | moved | deceased
            $table->text('keterangan')->nullable();

            // plain ids (no FK) so imports and user deletions never block
            $table->unsignedBigInteger('created_by')->nullable()->index();
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('nama_umat');
            $table->index('tgl_lahir');
            $table->index('tgl_mohonTao');
            $table->index(['status', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dataumats');
    }
};
