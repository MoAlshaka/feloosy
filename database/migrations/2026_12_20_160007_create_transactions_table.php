<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 12); // income | expense | transfer
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();

            // Source leg, always in the account's own currency.
            $table->bigInteger('amount_minor');
            $table->string('currency_code', 3);
            // Rate captured when the entry was made: 1 unit of currency_code in base currency.
            $table->decimal('fx_rate', 18, 8)->default(1);
            $table->bigInteger('base_amount_minor')->default(0);

            // Destination leg of a transfer, in the destination account's currency.
            $table->foreignId('transfer_account_id')->nullable()->constrained('accounts')->nullOnDelete();
            $table->bigInteger('transfer_amount_minor')->nullable();
            $table->string('transfer_currency_code', 3)->nullable();
            $table->decimal('transfer_fx_rate', 18, 8)->nullable();
            $table->bigInteger('transfer_base_amount_minor')->nullable();

            $table->date('occurred_on');
            $table->string('note', 255)->nullable();
            $table->string('attachment_path', 255)->nullable();
            $table->foreignId('recurring_rule_id')->nullable()->constrained('recurring_rules')->nullOnDelete();
            $table->string('recurring_period', 12)->nullable();
            // The id a phone sends when it queues an entry offline. A plain
            // string, not a uuid column: Postgres would reject any client id
            // that is not a canonical UUID, and the queue only needs it unique.
            $table->string('client_uuid', 64)->nullable();
            $table->timestamps();

            $table->index(['user_id', 'occurred_on']);
            $table->index(['user_id', 'type', 'occurred_on']);
            $table->index(['user_id', 'category_id', 'occurred_on']);
            $table->unique(['user_id', 'client_uuid']);
            $table->unique(['recurring_rule_id', 'recurring_period']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
