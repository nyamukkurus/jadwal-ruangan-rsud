<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_pj')->default(false);
            $table->boolean('is_active')->default(true);
            $table->text('notes')->nullable();
            $table->timestamps();
        });
        Schema::create('schedule_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->date('work_date');
            $table->enum('shift_code', ['P','S','M','X','L','C','S/M'])->nullable();
            $table->boolean('is_locked')->default(false);
            $table->enum('source', ['manual','auto','request'])->default('manual');
            $table->text('note')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
        });
    }
    public function down(): void {
        Schema::dropIfExists('schedule_entries');
        Schema::dropIfExists('employees');
    }
};
