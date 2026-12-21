<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('debts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 12); // owed_by_me | owed_to_me
            $table->string('counterparty', 80);
            $table->bigInteger('total_minor');
            $table->string('currency_code', 3);
            $table->date('starts_on');
            $table->string('note', 255)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'direction']);
        });

        Schema::create('installments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('debt_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('sequence');
            $table->date('due_date');
            $table->bigInteger('amount_minor');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('paid_transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->timestamps();

            $table->index(['debt_id', 'due_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('installments');
        Schema::dropIfExists('debts');
    }
};
