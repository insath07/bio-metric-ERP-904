<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        if (! Schema::hasColumn('employees', 'biometric_type')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('biometric_type')->nullable()->after('status');
            });
        }

        if (! Schema::hasColumn('employees', 'biometric_template_code')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('biometric_template_code')->nullable()->after('biometric_type');
            });
        }

        if (! Schema::hasColumn('employees', 'biometric_status')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('biometric_status')->default('not_registered')->index()->after('biometric_template_code');
            });
        }

        if (! Schema::hasColumn('employees', 'device_code')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->string('device_code')->nullable()->after('biometric_status');
            });
        }

        if (! Schema::hasColumn('employees', 'biometric_registered_at')) {
            Schema::table('employees', function (Blueprint $table) {
                $table->timestamp('biometric_registered_at')->nullable()->after('device_code');
            });
        }

        if (Schema::hasTable('biometric_data')) {
            DB::table('biometric_data')
                ->orderBy('employee_id')
                ->chunkById(100, function ($rows): void {
                    foreach ($rows as $row) {
                        DB::table('employees')
                            ->where('id', $row->employee_id)
                            ->update([
                                'biometric_type' => $row->biometric_type,
                                'biometric_template_code' => $row->biometric_template,
                                'biometric_status' => $row->registered_at ? 'registered' : 'pending',
                                'device_code' => $row->device_code,
                                'biometric_registered_at' => $row->registered_at,
                            ]);
                    }
                }, 'employee_id', 'employee_id');
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('employees')) {
            return;
        }

        Schema::table('employees', function (Blueprint $table) {
            foreach (['biometric_registered_at', 'device_code', 'biometric_status', 'biometric_template_code', 'biometric_type'] as $column) {
                if (Schema::hasColumn('employees', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
