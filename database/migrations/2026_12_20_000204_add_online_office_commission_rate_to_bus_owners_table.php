<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bus_owners', function (Blueprint $table): void {
            $table->decimal('online_office_commission_rate', 5, 2)
                ->nullable()
                ->after('notes');
        });
    }

    public function down(): void
    {
        Schema::table('bus_owners', function (Blueprint $table): void {
            $table->dropColumn('online_office_commission_rate');
        });
    }
};
