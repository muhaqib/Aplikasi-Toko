<?php

use App\TradeCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trade_docs', function (Blueprint $t) {
            $t->id();
            $t->uuid('token')->unique();
            $t->string('fingerprint', 64);
            $t->string('number', 48)->unique();
            $t->string('kind', 32);
            $t->string('status', 30);
            $t->string('external', 150)->nullable()->unique();
            $t->foreignId('actor')->constrained('users');
            $t->string('operator');
            $t->string('tenant');
            $t->unsignedBigInteger('shift')->nullable()->index();
            $t->foreignId('parent')->nullable()->constrained('trade_docs');
            $t->string('method')->nullable();
            $t->bigInteger('amount')->default(0);
            $t->bigInteger('remaining')->default(0);
            $t->json('details');
            $t->timestamps();
            $t->index(['kind', 'created_at']);
            $t->index(['actor', 'status']);
        });
        Schema::create('trade_lines', function (Blueprint $t) {
            $t->id();
            $t->foreignId('doc')->constrained('trade_docs');
            $t->foreignId('product')->constrained('records');
            $t->foreignId('source')->nullable()->constrained('trade_lines');
            $t->decimal('qty', 18, 3);
            $t->decimal('processed', 18, 3)->default(0);
            $t->bigInteger('total');
            $t->bigInteger('cost');
            $t->json('snapshot');
            $t->timestamps();
        });
        Schema::create('cash_flows', function (Blueprint $t) {
            $t->id();
            $t->foreignId('doc')->unique()->constrained('trade_docs');
            $t->string('account');
            $t->bigInteger('amount');
            $t->string('label');
            $t->timestamps();
            $t->index(['account', 'created_at']);
        });
        if (DB::table('roles')->exists()) {
            TradeCatalog::permissions();
        }
    }

    public function down(): void
    {
        foreach (['cash_flows', 'trade_lines', 'trade_docs'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
