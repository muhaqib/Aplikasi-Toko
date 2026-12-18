<?php

use App\TradeCatalog;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('receipt_settings', function (Blueprint $t) {
            $t->id();
            $t->json('data');
        });
        Schema::table('events_pos', fn (Blueprint $t) => $t->index('created_at'));
        TradeCatalog::operationsPermissions();
    }

    public function down(): void
    {
        Schema::table('events_pos', fn (Blueprint $t) => $t->dropIndex(['created_at']));
        Schema::dropIfExists('receipt_settings');
    }
};
