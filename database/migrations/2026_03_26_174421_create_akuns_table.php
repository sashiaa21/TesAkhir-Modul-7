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
        Schema::create('akuns', function (Blueprint $table) {
                $table->id();
                // DATA UTAMA COA
                $table->string('kode_akun'); // contoh: 101
                $table->string('nama_akun'); // contoh: Kas
                $table->string('kategori'); // Aset, Beban, Pendapatan
                $table->text('deskripsi')->nullable();

                //TAMBAHAN (tetap dipakai)
                $table->date('tanggal')->nullable(); // jangan dihapus
                $table->string('dokumen')->nullable(); // jangan dihapus

                //OPTIONAL (boleh dipakai atau tidak)
                $table->string('gambar')->nullable();
                $table->boolean('admin')->default(false);
                $table->text('content')->nullable();
                $table->timestamps();
        });
                
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('akuns');
    }
};
