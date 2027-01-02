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
        Schema::create('leave_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('employee_id')->constrained('employees')->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained('leave_types');
            $table->date('start_date');
            $table->date('end_date');
            $table->decimal('days', 4, 1)->default(1.0);
            $table->text('reason');
            $table->string('status', 30)->default('PENDING_SUPERVISOR');
            
            // Supervisor review
            $table->unsignedBigInteger('supervisor_employee_id')->nullable();
            $table->foreign('supervisor_employee_id')->references('id')->on('employees')->nullOnDelete();
            $table->timestamp('supervisor_action_at')->nullable();
            $table->text('supervisor_remarks')->nullable();

            // Admin review
            $table->unsignedBigInteger('admin_user_id')->nullable();
            $table->foreign('admin_user_id')->references('id')->on('users')->nullOnDelete();
            $table->timestamp('admin_action_at')->nullable();
            $table->text('admin_remarks')->nullable();

            // Actualization after employee returns
            $table->string('actualized_by_type', 20)->nullable(); // 'supervisor' or 'admin'
            $table->unsignedBigInteger('actualized_by_id')->nullable();
            $table->decimal('actualized_days', 4, 1)->nullable();
            $table->timestamp('actualized_at')->nullable();
            $table->text('actualized_remarks')->nullable();

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('leave_requests');
    }
};
