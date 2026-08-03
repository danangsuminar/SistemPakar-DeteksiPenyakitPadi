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
        Schema::create('riwayat_diagnosis', function (Blueprint $table) {
            $table->id();
            $table->date('tanggal');
            $table->text('hasil');
            $table->foreignId('id_petani')->nullable()->constrained('users')->onDelete('set null');
            $table->string('nama_petani')->nullable();
            $table->foreignId('id_diagnosis')->constrained('diagnosis')->onDelete('cascade');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('riwayat_diagnosis');
    }
};
