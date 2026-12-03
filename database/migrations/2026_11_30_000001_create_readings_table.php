<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('readings', function (Blueprint $t) {
            $t->id();
            $t->unsignedInteger('sheet_row')->unique();   // nomor baris di Google Sheet (anti duplikat)
            $t->dateTime('measured_at')->nullable()->index();
            $t->string('device', 50)->default('');
            $t->char('type', 1)->default('T');            // R = rekam berat, T = titik rute
            $t->float('grams')->nullable();
            $t->decimal('lat', 10, 7)->nullable();
            $t->decimal('lng', 10, 7)->nullable();
            $t->float('speed')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('readings');
    }
};
