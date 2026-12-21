<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_admin')->default(false)->after('password');
            $table->string('plan', 32)->default('free')->after('is_admin');
            $table->string('status', 16)->default('active')->after('plan');
            $table->string('base_currency', 3)->default('EGP')->after('status');
            $table->string('locale', 5)->default('ar')->after('base_currency');
            $table->boolean('daily_nudge_enabled')->default(true)->after('locale');
            $table->string('daily_nudge_time', 5)->default('21:00')->after('daily_nudge_enabled');
            $table->unsignedSmallInteger('remind_before_days')->default(2)->after('daily_nudge_time');
            $table->timestamp('last_active_at')->nullable()->after('remind_before_days');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'is_admin', 'plan', 'status', 'base_currency', 'locale',
                'daily_nudge_enabled', 'daily_nudge_time', 'remind_before_days', 'last_active_at',
            ]);
        });
    }
};
