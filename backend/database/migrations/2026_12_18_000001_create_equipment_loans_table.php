<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tugas 8: tabel peminjaman alat. Lihat PRD.md dan erd.md di akar repo.
// returned_at nullable adalah penanda "masih dipinjam"; stok tersedia
// dihitung dari baris yang returned_at-nya masih null, bukan disimpan
// sebagai kolom, supaya tidak ada dua sumber kebenaran.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')
                ->constrained('equipment')
                ->restrictOnDelete();
            $table->string('borrower_name');
            $table->unsignedInteger('quantity');
            $table->timestamp('borrowed_at');
            $table->timestamp('due_at');
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();

            $table->index(['equipment_id', 'returned_at']);
            $table->index(['borrower_name', 'returned_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_loans');
    }
};
