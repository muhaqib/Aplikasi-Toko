<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('register_carts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('shift')->unique()->constrained('trade_docs');
            $t->unsignedInteger('revision');
            $t->json('items');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('register_carts');
    }
};
