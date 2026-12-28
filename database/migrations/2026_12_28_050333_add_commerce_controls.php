<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('requests', function ($t) {
            $t->string('subscription')->nullable()->unique();
        });
        Schema::create('promotions', function ($t) {
            $t->id();
            $t->string('code')->unique();
            $t->boolean('automatic');
            $t->boolean('active')->default(true);
            $t->unsignedInteger('percent');
            $t->unsignedBigInteger('minimum');
            $t->unsignedInteger('capacity');
            $t->unsignedInteger('per_customer');
            $t->timestamp('ends');
        });
        Schema::table('orders', function ($t) {
            $t->unsignedBigInteger('discount')->default(0);
            $t->foreignId('promotion_id')->nullable()->constrained();
            $t->timestamp('restored_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function ($t) {
            $t->dropConstrainedForeignId('promotion_id');
            $t->dropColumn(['discount', 'restored_at']);
        });
        Schema::dropIfExists('promotions');
        Schema::table('requests', function ($t) {
            $t->dropUnique(['subscription']);
            $t->dropColumn('subscription');
        });
    }
};
