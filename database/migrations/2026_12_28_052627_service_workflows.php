<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function ($t) {
            $t->bigInteger('deduction')->default(0);
        });
        Schema::create('cancellations', function ($t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->unsignedInteger('attempt');
            $t->string('prior');
            $t->string('reason')->nullable();
            $t->string('outcome')->nullable();
            $t->foreignId('staff_id')->nullable()->constrained('users');
            $t->bigInteger('deduction')->default(0);
            $t->string('decision_note')->nullable();
            $t->timestamps();
            $t->unique(['order_id', 'attempt']);
        });
        Schema::create('drafts', function ($t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->foreignId('author')->constrained('users');
            $t->json('lines');
            $t->timestamp('expires');
            $t->timestamp('accepted_at')->nullable();
            $t->timestamps();
        });
        Schema::create('ticket_events', function ($t) {
            $t->id();
            $t->foreignId('request_id')->constrained('requests');
            $t->foreignId('user_id')->constrained();
            $t->text('message');
            $t->string('status');
            $t->timestamp('created_at');
        });
    }

    public function down(): void
    {
        foreach (['ticket_events', 'drafts', 'cancellations'] as $table) {
            Schema::dropIfExists($table);
        }
        Schema::table('orders', fn ($t) => $t->dropColumn('deduction'));
    }
};
