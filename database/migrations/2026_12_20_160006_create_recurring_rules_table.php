<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('recurring_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('type', 8)->default('expense'); // income | expense
            $table->string('title', 80);
            $table->bigInteger('amount_minor');
            $table->string('currency_code', 3);
            $table->string('frequency', 10)->default('monthly'); // monthly | weekly | yearly
            $table->unsignedTinyInteger('due_day')->default(1);
            $table->unsignedTinyInteger('due_month')->nullable();
            $table->date('starts_on');
            $table->date('next_run_on');
            $table->unsignedSmallInteger('remind_days_before')->default(2);
            $table->boolean('auto_generate')->default(true);
            $table->boolean('is_active')->default(true);
            $table->date('last_generated_on')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'is_active', 'next_run_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recurring_rules');
    }
};
