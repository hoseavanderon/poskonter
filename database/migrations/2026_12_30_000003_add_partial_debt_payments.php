<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('paid_amount')->default(0)->after('subtotal');
        });

        Schema::table('digital_transactions', function (Blueprint $table) {
            $table->unsignedBigInteger('paid_amount')->default(0)->after('subtotal');
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('debt_type', 20);
            $table->unsignedBigInteger('debt_id');
            $table->unsignedBigInteger('amount');
            $table->timestamp('paid_at');
            $table->timestamps();

            $table->index(['debt_type', 'debt_id']);
            $table->index(['outlet_id', 'paid_at']);
            $table->index(['customer_id', 'paid_at']);
        });

        DB::table('transactions')->whereNotNull('paid_at')->update([
            'paid_amount' => DB::raw('subtotal'),
        ]);
        DB::table('digital_transactions')->whereNotNull('paid_at')->update([
            'paid_amount' => DB::raw('subtotal'),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('debt_payments');

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
        });

        Schema::table('digital_transactions', function (Blueprint $table) {
            $table->dropColumn('paid_amount');
        });
    }
};
