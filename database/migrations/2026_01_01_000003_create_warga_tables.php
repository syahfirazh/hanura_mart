<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Satu unggahan dokumen daftar warga oleh PAC
        Schema::create('warga_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();  // PAC pemilik
            $table->string('original_name', 190);
            $table->string('stored_path', 255);       // disk private (storage/app/private)
            $table->string('file_type', 10);          // xlsx | xls | docx
            $table->string('status', 15)->default('draft'); // draft | confirmed
            $table->unsignedInteger('total_rows')->default(0);
            $table->unsignedInteger('valid_rows')->default(0);
            $table->unsignedInteger('invalid_rows')->default(0);
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });

        // Baris hasil pembacaan (preview). Dapat diedit PAC sebelum dikonfirmasi.
        Schema::create('warga_import_rows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('warga_import_id')->constrained('warga_imports')->cascadeOnDelete();
            $table->unsignedInteger('row_no');
            $table->string('name', 150)->nullable();
            $table->text('nik')->nullable();          // terenkripsi
            $table->string('nik_hash', 64)->nullable()->index();
            $table->string('nik_last4', 4)->nullable();
            $table->string('phone', 25)->nullable();
            $table->string('status', 12)->default('valid');   // valid | invalid | duplicate
            $table->string('error')->nullable();
            $table->timestamps();
        });

        // Database warga final (hanya dapat diakses role berwenang)
        Schema::create('warga', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pac_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('warga_import_id')->nullable()->constrained('warga_imports')->nullOnDelete();
            $table->string('name', 150);
            $table->text('nik');                      // terenkripsi
            $table->string('nik_hash', 64);
            $table->string('nik_last4', 4);
            $table->string('phone', 25)->nullable();
            $table->string('source', 190)->nullable();            // nama file sumber
            $table->string('validation_status', 12)->default('valid');
            $table->timestamps();
            $table->unique(['pac_user_id', 'nik_hash']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('warga');
        Schema::dropIfExists('warga_import_rows');
        Schema::dropIfExists('warga_imports');
    }
};
