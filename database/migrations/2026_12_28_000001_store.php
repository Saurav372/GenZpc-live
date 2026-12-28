<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function ($t) {
            $t->boolean('admin')->default(false);
            $t->json('bag')->nullable();
        });
        Schema::create('shop', function ($t) {
            $t->id();
            $t->integer('revision')->default(0);
            $t->json('state')->nullable();
            $t->json('catalog')->nullable();
        });
        DB::table('shop')->insert(['revision' => 0]);
        Schema::create('requests', function ($t) {
            $t->id();
            $t->string('kind');
            $t->foreignId('user_id')->nullable();
            $t->json('details');
            $t->uuid('share')->nullable()->unique();
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('requests');
        Schema::dropIfExists('shop');
        Schema::table('users', fn ($t) => $t->dropColumn(['admin', 'bag']));
    }
};
