<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('biometric_logs')) {
            Schema::create('biometric_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('qr_session_id')->nullable()->constrained('qr_attendance_sessions')->nullOnDelete();
                $table->foreignId('enrollment_session_id')->nullable()->constrained('biometric_enrollment_sessions')->nullOnDelete();
                $table->foreignId('attendance_id')->nullable()->constrained('attendances')->nullOnDelete();
                $table->string('device_id')->nullable();
                $table->string('device_name')->nullable();
                $table->string('platform')->nullable();
                $table->string('biometric_type')->nullable();
                $table->boolean('biometric_verified')->default(false);
                $table->string('status')->default('failed')->index();
                $table->text('message')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->text('user_agent')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->timestamps();
            });

            return;
        }

        if (! Schema::hasColumn('biometric_logs', 'enrollment_session_id')) {
            Schema::table('biometric_logs', function (Blueprint $table) {
                $table->foreignId('enrollment_session_id')
                    ->nullable()
                    ->after('qr_session_id')
                    ->constrained('biometric_enrollment_sessions')
                    ->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('biometric_logs', 'biometric_type')) {
            Schema::table('biometric_logs', function (Blueprint $table) {
                $table->string('biometric_type')->nullable()->after('platform');
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('biometric_logs')) {
            return;
        }

        Schema::table('biometric_logs', function (Blueprint $table) {
            if (Schema::hasColumn('biometric_logs', 'enrollment_session_id')) {
                $table->dropConstrainedForeignId('enrollment_session_id');
            }

            if (Schema::hasColumn('biometric_logs', 'biometric_type')) {
                $table->dropColumn('biometric_type');
            }
        });
    }
};
