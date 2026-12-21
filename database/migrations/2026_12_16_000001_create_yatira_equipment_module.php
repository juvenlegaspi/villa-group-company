<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('yatira_equipment', function (Blueprint $table) {
            $table->id();
            $table->foreignId('division_id')->constrained('divisions');
            $table->string('kind', 20);
            $table->string('equipment_type');
            $table->string('name');
            $table->string('unit_code', 60);
            $table->string('brand')->nullable();
            $table->string('serial_number')->nullable();
            $table->string('model')->nullable();
            $table->string('plate_number')->nullable();
            $table->date('date_acquired')->nullable();
            $table->decimal('acquisition_cost', 14, 2)->default(0);
            $table->decimal('hourly_rate', 12, 2)->default(0);
            $table->decimal('budget_fuel_per_hour', 10, 2)->default(0);
            $table->decimal('monthly_capacity_hours', 10, 2)->default(208);
            $table->string('status', 30)->default('Active');
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->unique(['division_id', 'unit_code']);
        });
        Schema::create('yatira_equipment_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_id')->constrained('yatira_equipment');
            $table->string('log_type', 30);
            $table->date('log_date');
            $table->string('project');
            $table->text('purpose')->nullable();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('ended_at')->nullable();
            $table->decimal('hours', 8, 2)->default(0);
            $table->decimal('meter_start', 14, 2)->nullable();
            $table->decimal('meter_end', 14, 2)->nullable();
            $table->decimal('meter_difference', 14, 2)->nullable();
            $table->decimal('refuel_liters', 10, 2)->default(0);
            $table->string('operator_name');
            $table->string('confirmed_by');
            $table->string('document_path');
            $table->string('document_name');
            $table->uuid('submission_token')->unique();
            $table->foreignId('created_by')->constrained('users');
            $table->timestamps();
            $table->index(['equipment_id', 'log_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('yatira_equipment_logs');
        Schema::dropIfExists('yatira_equipment');
    }
};
