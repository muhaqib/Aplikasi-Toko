<?php

use App\TradeCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_entries', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 24);
            $t->string('slot', 180)->nullable()->unique();
            $t->foreignId('employee')->nullable()->constrained('staff_entries');
            $t->foreignId('category')->nullable()->constrained('staff_entries');
            $t->foreignId('doc')->nullable()->unique()->constrained('trade_docs');
            $t->date('day')->nullable();
            $t->unsignedBigInteger('amount')->default(0);
            $t->unsignedBigInteger('remaining')->default(0);
            $t->unsignedInteger('revision')->default(1);
            $t->json('data');
            $t->boolean('cancelled')->default(false);
            $t->timestamps();
            $t->index(['kind', 'employee', 'day']);
        });
        TradeCatalog::operationsPermissions();
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_entries');
    }
};
