<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('qr_attendance_sessions')) {
            return;
        }

        Schema::create('qr_attendance_sessions', function (Blueprint $table) {
            $table->id();
            $table->string('token', 128)->unique();
            $table->enum('attendance_type', ['check_in', 'check_out', 'auto'])->default('auto');
            $table->timestamp('expires_at')->index();
            $table->enum('status', ['active', 'used', 'expired'])->default('active')->index();
            $table->foreignId('used_by')->nullable()->constrained('employees')->nullOnDelete();
            $table->timestamp('used_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_attendance_sessions');
    }
};
