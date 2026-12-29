<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Let staff prepare a selection before the customer has an account; a private link attaches it later.
     */
    public function up(): void
    {
        Schema::table('drafts', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->change();
            $table->uuid('token')->nullable()->unique()->after('lines');
            $table->string('label', 160)->nullable()->after('token');
        });
    }

    public function down(): void
    {
        Schema::table('drafts', function (Blueprint $table) {
            $table->dropUnique(['token']);
            $table->dropColumn(['token', 'label']);
        });
    }
};
