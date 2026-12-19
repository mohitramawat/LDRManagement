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
        Schema::create('other_offices', function (Blueprint $table) {
            $table->id();
            $table->string('office_name', 150);
            $table->string('contact_person', 120)->nullable();
            $table->string('phone', 20)->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_settled')->default(false);
            $table->timestamp('settled_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique('office_name', 'uq_other_offices_name');
            $table->index(['is_settled', 'is_active'], 'idx_other_offices_settled_active');
            $table->index('is_active', 'idx_other_offices_active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('other_offices');
    }
};
