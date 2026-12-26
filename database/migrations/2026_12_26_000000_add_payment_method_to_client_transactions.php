<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('client_transactions', function (Blueprint $table) {
            $table->string('payment_method', 20)->nullable()->after('transaction_type');
        });
    }

    public function down(): void
    {
        Schema::table('client_transactions', fn (Blueprint $table) => $table->dropColumn('payment_method'));
    }
};
