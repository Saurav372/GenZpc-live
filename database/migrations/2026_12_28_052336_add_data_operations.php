<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('data_runs', function ($t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('type');
            $t->string('status');
            $t->json('changes')->nullable();
            $t->string('file')->nullable();
            $t->timestamp('expires')->nullable();
            $t->timestamps();
        });
        Schema::create('stock_events', function ($t) {
            $t->id();
            $t->foreignId('variant_id')->constrained();
            $t->foreignId('user_id')->nullable();
            $t->string('reason');
            $t->integer('before_qty');
            $t->integer('after_qty');
            $t->integer('before_reserved');
            $t->integer('after_reserved');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_events');
        Schema::dropIfExists('data_runs');
    }
};
