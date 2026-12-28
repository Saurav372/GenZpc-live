<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function ($t) {
            $t->boolean('cart_reminders')->default(false);
            $t->timestamp('remind_at')->nullable();
        });
        Schema::table('variants', function ($t) {
            $t->string('part_number')->nullable()->index();
            $t->string('revision')->nullable();
            $t->string('model')->nullable();
            $t->unsignedBigInteger('mrp')->nullable();
            $t->timestamp('spec_verified_at')->nullable();
        });
        Schema::create('variant_revisions', function ($t) {
            $t->id();
            $t->foreignId('variant_id')->constrained();
            $t->foreignId('user_id')->nullable();
            $t->json('snapshot');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('variant_revisions');
        Schema::table('variants', function ($t) {
            $t->dropIndex(['part_number']);
            $t->dropColumn(['part_number', 'revision', 'model', 'mrp', 'spec_verified_at']);
        });
        Schema::table('users', fn ($t) => $t->dropColumn(['cart_reminders', 'remind_at']));
    }
};
