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
        Schema::create('salary_advances', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table->foreignId('employee_id')
                ->constrained('employees')
                ->cascadeOnDelete();
            $table->foreignId('approved_user')
                ->nullable()
                ->constrained('users')
                ->cascadeOnDelete();

            $table->timestamp('approved_at')->nullable();
            $table->decimal('amount', 10, 2);
            $table->date('month');
            $table->Year('year');
            $table->text('reason');
            $table->text('rejectReason')->nullable();
            $table->enum('status', ['Pending', 'Approved', 'Rejected'])->default('Pending');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_advances');
    }
};
