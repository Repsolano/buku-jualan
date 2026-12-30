<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $t) {
            $t->id();
            $t->date('tanggal')->index();
            $t->string('kategori', 50);
            $t->string('keterangan', 150)->nullable();
            $t->unsignedBigInteger('jumlah');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('expenses');
    }
};