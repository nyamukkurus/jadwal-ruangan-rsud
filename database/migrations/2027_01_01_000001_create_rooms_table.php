<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedInteger('quota_p')->default(4);
            $table->unsignedInteger('quota_s')->default(4);
            $table->unsignedInteger('quota_m')->default(3);
            $table->unsignedInteger('max_x_per_day')->default(5);
            $table->unsignedInteger('max_consecutive_days')->default(6);
            $table->unsignedInteger('hours_p')->default(7);
            $table->unsignedInteger('hours_s')->default(7);
            $table->unsignedInteger('hours_m')->default(11);
            $table->unsignedInteger('hours_c')->default(0);
            $table->unsignedInteger('target_hours_min')->default(168);
            $table->unsignedInteger('target_hours_max')->default(170);
            $table->boolean('require_pj_per_shift')->default(true);
            $table->boolean('enforce_m_x_l')->default(true);
            $table->timestamps();
        });
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('room_id')->nullable()->after('id')->constrained()->nullOnDelete();
            $table->enum('role', ['admin', 'viewer'])->default('viewer')->after('password');
        });
    }
    public function down(): void {
        Schema::table('users', fn (Blueprint $table) => $table->dropConstrainedForeignId('room_id'));
        Schema::dropIfExists('rooms');
    }
};
