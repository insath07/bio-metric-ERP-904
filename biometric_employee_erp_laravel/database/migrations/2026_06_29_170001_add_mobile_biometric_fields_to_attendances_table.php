<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('attendances')) {
            return;
        }

        if (! Schema::hasColumn('attendances', 'qr_session_id')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->foreignId('qr_session_id')->nullable()->constrained('qr_attendance_sessions')->nullOnDelete();
            });
        }

        if (! Schema::hasColumn('attendances', 'biometric_verified')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->boolean('biometric_verified')->default(false)->index();
            });
        }

        if (! Schema::hasColumn('attendances', 'device_id')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->string('device_id')->nullable();
            });
        }

        if (! Schema::hasColumn('attendances', 'device_name')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->string('device_name')->nullable();
            });
        }

        if (! Schema::hasColumn('attendances', 'platform')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->string('platform')->nullable();
            });
        }

        if (! Schema::hasColumn('attendances', 'latitude')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->decimal('latitude', 10, 7)->nullable();
            });
        }

        if (! Schema::hasColumn('attendances', 'longitude')) {
            Schema::table('attendances', function (Blueprint $table) {
                $table->decimal('longitude', 10, 7)->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('attendances')) {
            return;
        }

        Schema::table('attendances', function (Blueprint $table) {
            if (Schema::hasColumn('attendances', 'qr_session_id')) {
                $table->dropConstrainedForeignId('qr_session_id');
            }

            foreach (['biometric_verified', 'device_id', 'platform', 'latitude', 'longitude'] as $column) {
                if (Schema::hasColumn('attendances', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
