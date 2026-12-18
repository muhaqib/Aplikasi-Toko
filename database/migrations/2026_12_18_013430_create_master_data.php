<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('username')->nullable()->unique();
            $t->string('phone')->nullable();
            $t->boolean('active')->default(true);
            $t->string('tenant')->default('Toko');
            $t->unsignedInteger('revision')->default(1);
        });
        Schema::create('records', function (Blueprint $t) {
            $t->id();
            $t->string('kind', 32);
            $t->string('identity', 191);
            $t->unique(['kind', 'identity']);
            $t->json('data');
            $t->unsignedBigInteger('owner');
            $t->unsignedInteger('revision')->default(1);
            $t->timestamps();
        });
        Schema::create('balances', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product')->constrained('records');
            $t->string('lot');
            $t->decimal('warehouse', 18, 3)->default(0);
            $t->decimal('shelf', 18, 3)->default(0);
            $t->decimal('returned', 18, 3)->default(0);
            $t->unsignedBigInteger('cost');
            $t->unsignedBigInteger('price');
            $t->unique(['product', 'lot']);
        });
        Schema::create('events_pos', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('actor');
            $t->string('action');
            $t->unsignedBigInteger('subject');
            $t->uuid('token')->nullable()->unique();
            $t->json('details');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['events_pos', 'balances', 'records'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['username', 'phone', 'active', 'tenant', 'revision']));
    }
};
