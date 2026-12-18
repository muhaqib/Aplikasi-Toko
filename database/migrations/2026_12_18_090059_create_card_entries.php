<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('card_entries', function (Blueprint $t) {
            $t->id();
            $t->foreignId('card_id')->constrained('records');
            $t->foreignId('member_id')->constrained('records');
            $t->foreignId('actor')->constrained('users');
            $t->uuid('token')->unique();
            $t->string('operation', 12);
            $t->unsignedBigInteger('amount');
            $t->unsignedBigInteger('opening');
            $t->unsignedBigInteger('closing');
            $t->string('reference', 80)->nullable();
            $t->timestamp('created_at');
            $t->index(['card_id', 'id']);
            $t->unique(['operation', 'reference']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('card_entries');
    }
};
