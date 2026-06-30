<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\QrAttendanceSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class QrAttendanceController extends Controller
{
    public function index(Request $request)
    {
        QrAttendanceSession::where('status', 'active')
            ->where('expires_at', '<=', now())
            ->update(['status' => 'expired']);

        $type = $request->query('type', 'auto');

        if (! in_array($type, ['check_in', 'check_out', 'auto'], true)) {
            $type = 'auto';
        }

        $session = QrAttendanceSession::create([
            'token' => $this->uniqueToken(),
            'attendance_type' => $type,
            'expires_at' => now()->addSeconds(60),
            'status' => 'active',
            'created_by' => $request->user()->id,
        ]);

        return view('attendance.qr', compact('session'));
    }

    public function status(string $token): JsonResponse
    {
        $session = QrAttendanceSession::with('usedBy')
            ->where('token', $token)
            ->first();

        if (! $session) {
            return response()->json([
                'success' => false,
                'message' => 'QR session not found.',
            ], 404);
        }

        if ($session->status === 'active' && $session->expires_at->isPast()) {
            $session->update(['status' => 'expired']);
            $session->refresh();
        }

        if ($session->status === 'used') {
            $attendance = Attendance::with('employee')
                ->where('qr_session_id', $session->id)
                ->latest('updated_at')
                ->first();

            $attendanceType = $this->usedAttendanceType($session, $attendance);
            $employeeName = $session->usedBy?->name ?? $attendance?->employee?->name;

            return response()->json([
                'success' => true,
                'status' => 'used',
                'employee_name' => $employeeName,
                'attendance_type' => $attendanceType,
                'marked_time' => $session->used_at?->toDateTimeString(),
                'message' => 'Attendance Marked Successfully',
            ]);
        }

        return response()->json([
            'success' => true,
            'status' => $session->status,
            'employee_name' => null,
            'attendance_type' => null,
            'marked_time' => null,
            'expires_at' => $session->expires_at->toIso8601String(),
            'message' => $session->status === 'expired'
                ? 'QR session expired. A new QR will be generated.'
                : 'Waiting for mobile attendance.',
        ]);
    }

    private function uniqueToken(): string
    {
        do {
            $token = Str::random(64);
        } while (QrAttendanceSession::where('token', $token)->exists());

        return $token;
    }

    private function usedAttendanceType(QrAttendanceSession $session, ?Attendance $attendance): ?string
    {
        if ($session->attendance_type !== 'auto') {
            return $session->attendance_type;
        }

        if (! $attendance || ! $session->used_at) {
            return null;
        }

        if ($attendance->check_out_time
            && abs($attendance->check_out_time->diffInSeconds($session->used_at, false)) <= 10) {
            return 'check_out';
        }

        return 'check_in';
    }
}
