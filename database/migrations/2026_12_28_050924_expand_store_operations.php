<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function ($t) {
            $t->text('mfa_secret')->nullable();
            $t->bigInteger('last_step')->nullable();
            $t->json('permissions')->nullable();
            $t->string('recovery_hash')->nullable();
        });
        Schema::table('requests', function ($t) {
            $t->foreignId('assigned_to')->nullable()->constrained('users');
        });
        Schema::table('orders', function ($t) {
            $t->string('invoice')->nullable();
            $t->bigInteger('fees')->default(0);
            $t->timestamp('handover_at')->nullable();
        });
        Schema::create('bundles', function ($t) {
            $t->id();
            $t->string('name');
            $t->text('description');
            $t->json('items');
            $t->string('method');
            $t->bigInteger('amount');
            $t->integer('cap');
            $t->boolean('enabled')->default(true);
            $t->date('starts');
            $t->date('ends');
            $t->timestamps();
        });
        Schema::create('rule_history', function ($t) {
            $t->id();
            $t->json('rules');
            $t->foreignId('user_id')->constrained();
            $t->timestamp('created_at');
        });
        Schema::create('shipments', function ($t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->string('reference');
            $t->timestamp('delivered_at')->nullable();
            $t->unique(['order_id', 'reference']);
        });
    }

    public function down(): void
    {
        foreach (['shipments', 'rule_history', 'bundles'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('orders', fn ($t) => $t->dropColumn(['invoice', 'fees', 'handover_at']));
        Schema::table('requests', fn ($t) => $t->dropConstrainedForeignId('assigned_to'));
        Schema::table('users', fn ($t) => $t->dropColumn(['mfa_secret', 'last_step', 'permissions', 'recovery_hash']));
    }
};
