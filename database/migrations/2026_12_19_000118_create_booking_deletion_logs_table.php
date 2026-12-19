<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('booking_deletion_logs', function (Blueprint $table) {
            $table->id();
            $table->string('booking_reference', 32);
            $table->foreignId('deleted_by')
                ->constrained('users')
                ->restrictOnDelete()
                ->cascadeOnUpdate();
            $table->timestamp('deleted_at');

            $table->index(['deleted_at', 'deleted_by'], 'idx_deletion_logs_date');
            $table->index('booking_reference', 'idx_deletion_logs_ref');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('booking_deletion_logs');
    }
};
