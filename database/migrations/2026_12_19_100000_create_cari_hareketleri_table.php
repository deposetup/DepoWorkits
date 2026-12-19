<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Cari ekstresinin temeli: carilerle yapılan stok hareketleri (şimdilik PTS ile Mal Alım). Tutar alanları ileride faturalama için hazır.
        Schema::create('cari_hareketleri', function (Blueprint $t) {
            $t->id();
            $t->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $t->foreignId('cari_id')->nullable()->constrained('cariler')->nullOnDelete();
            $t->string('gln', 13); // cari silinse de hareket gln ile izlenebilir
            $t->string('tur', 20); // mal_alim (ileride: satis, iade, devir...)
            $t->foreignId('pts_paketi_id')->nullable()->constrained('pts_paketleri')->nullOnDelete();
            $t->string('transfer_id', 40)->nullable();
            $t->string('belge_no', 40)->nullable();
            $t->string('bildirim_id', 40)->nullable(); // İTS Mal Alım bildirim no
            $t->unsignedInteger('adet')->default(0);
            $t->unsignedInteger('hatali')->default(0);
            $t->decimal('tutar', 14, 2)->nullable();
            $t->timestamp('tarih');
            $t->timestamps();
            $t->unique(['tenant_id', 'tur', 'pts_paketi_id']);
            $t->index(['tenant_id', 'gln', 'tarih']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cari_hareketleri');
    }
};
