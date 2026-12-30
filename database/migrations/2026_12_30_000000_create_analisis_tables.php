<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal');
            $t->string('produk', 100);
            $t->string('kanal', 50);
            $t->unsignedInteger('qty');
            $t->unsignedBigInteger('omzet');
            $t->unsignedBigInteger('total_modal');
            $t->unique(['tanggal', 'produk', 'kanal']);
        });
        Schema::create('reports', function (Blueprint $t) {
            $t->id();
            $t->date('mulai');
            $t->date('selesai');
            $t->json('hasil');
            $t->timestamps();
        });
        Schema::create('proposals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('report_id')->constrained()->cascadeOnDelete();
            $t->string('produk', 100);
            $t->unsignedBigInteger('harga_lama');
            $t->unsignedBigInteger('harga_baru');
            $t->string('alasan');
            $t->string('status', 20)->default('menunggu');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proposals');
        Schema::dropIfExists('reports');
        Schema::dropIfExists('sales');
    }
};
