<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_attempts', function ($t) {
            $t->id();
            $t->foreignId('order_id')->constrained();
            $t->string('txnid')->unique();
            $t->bigInteger('amount');
            $t->string('stage');
            $t->string('status');
            $t->string('provider_id')->nullable()->unique();
            $t->timestamps();
        });
        Schema::table('orders', function ($t) {
            $t->json('freight')->nullable();
        });
        Schema::table('variants', function ($t) {
            $t->json('parcel')->nullable();
        });
        Schema::create('recoveries', function ($t) {
            $t->id();
            $t->foreignId('user_id')->constrained();
            $t->string('replacement');
            $t->string('status');
            $t->string('token')->nullable()->unique();
            $t->timestamp('expires')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recoveries');
        Schema::dropIfExists('payment_attempts');
        Schema::table('orders', fn ($t) => $t->dropColumn('freight'));
        Schema::table('variants', fn ($t) => $t->dropColumn('parcel'));
    }
};
