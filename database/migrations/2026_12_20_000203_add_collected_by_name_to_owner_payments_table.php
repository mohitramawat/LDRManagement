<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('owner_payments', function (Blueprint $table): void {
            $table->string('collected_by_name', 120)
                ->nullable()
                ->after('transaction_reference');
        });
    }

    public function down(): void
    {
        Schema::table('owner_payments', function (Blueprint $table): void {
            $table->dropColumn('collected_by_name');
        });
    }
};
