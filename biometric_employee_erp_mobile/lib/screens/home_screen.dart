import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../models/api_exception.dart';
import '../models/erp_models.dart';
import '../services/api_client.dart';
import '../services/biometric_auth_service.dart';
import '../services/device_metadata_service.dart';
import '../services/qr_parser.dart';
import '../widgets/info_card.dart';
import '../widgets/status_pill.dart';
import 'qr_scanner_screen.dart';

class HomeScreen extends StatefulWidget {
  const HomeScreen({
    super.key,
    required this.session,
    required this.onSessionChanged,
    required this.onLoggedOut,
  });

  final AppSession session;
  final ValueChanged<AppSession> onSessionChanged;
  final VoidCallback onLoggedOut;

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final _deviceService = DeviceMetadataService();
  final _biometricService = BiometricAuthService();
  late AppSession _session;
  int _tabIndex = 0;
  bool _busy = false;
  bool _historyLoading = false;
  List<AttendanceRecord> _history = const [];

  ApiClient get _api => ApiClient(
        apiBaseUrl: _session.apiBaseUrl,
        token: _session.token,
      );

  @override
  void initState() {
    super.initState();
    _session = widget.session;
    _refreshAll(silent: true);
  }

  @override
  void didUpdateWidget(covariant HomeScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.session.token != oldWidget.session.token ||
        widget.session.biometricStatus != oldWidget.session.biometricStatus) {
      _session = widget.session;
    }
  }

  Future<void> _refreshAll({bool silent = false}) async {
    if (!silent) {
      setState(() => _busy = true);
    }

    try {
      final profile = await _api.profile(_session);
      final biometric = await ApiClient(
        apiBaseUrl: profile.apiBaseUrl,
        token: profile.token,
      ).biometricStatus(profile);
      await _loadHistory(client: ApiClient(
        apiBaseUrl: biometric.apiBaseUrl,
        token: biometric.token,
      ));
      _updateSession(biometric);
    } on ApiException catch (error) {
      if (error.statusCode == 401) {
        widget.onLoggedOut();
        return;
      }
      if (!silent) {
        _showError(error.message);
      }
    } catch (_) {
      if (!silent) {
        _showError('Unable to refresh ERP data.');
      }
    } finally {
      if (mounted && !silent) {
        setState(() => _busy = false);
      }
    }
  }

  Future<void> _loadHistory({ApiClient? client}) async {
    setState(() => _historyLoading = true);

    try {
      final history = await (client ?? _api).attendanceHistory();
      if (mounted) {
        setState(() => _history = history);
      }
    } catch (_) {
      if (mounted) {
        setState(() => _history = const []);
      }
    } finally {
      if (mounted) {
        setState(() => _historyLoading = false);
      }
    }
  }

  Future<void> _logout() async {
    try {
      await _api.logout();
    } catch (_) {
      // The local session must still be cleared when the network is unavailable.
    }
    widget.onLoggedOut();
  }

  Future<void> _scanEnrollment() async {
    final raw = await _openScanner('Scan Enrollment QR');

    if (raw == null) {
      return;
    }

    await _runBusyAction(() async {
      final token = parseQrToken(raw, expectedType: 'biometric_enrollment');
      final preview = await _api.validateEnrollment(token);
      final confirmed = await _confirmEnrollment(preview);

      if (!confirmed) {
        return;
      }

      final biometricOk = await _biometricService.authenticate(
        'Confirm ${preview.biometricLabel} to connect ERP biometric authentication.',
      );

      if (!biometricOk) {
        _showError('Phone biometric verification was cancelled.');
        return;
      }

      final device = await _deviceService.currentDevice();
      final result = await _api.registerBiometric(
        enrollmentToken: token,
        device: device,
      );
      final refreshed = await _api.biometricStatus(_session);
      _updateSession(refreshed);
      _showEnrollmentResult(result);
    });
  }

  Future<void> _scanAttendance() async {
    if (!_session.isBiometricRegistered) {
      _showError('Biometric registration is required before attendance.');
      return;
    }

    final raw = await _openScanner('Scan Attendance QR');

    if (raw == null) {
      return;
    }

    await _runBusyAction(() async {
      final token = parseQrToken(raw);
      await _api.validateAttendanceQr(token);
      final biometricOk = await _biometricService.authenticate(
        'Confirm fingerprint or Face ID to mark ERP attendance.',
      );

      if (!biometricOk) {
        _showError('Phone biometric verification was cancelled.');
        return;
      }

      final device = await _deviceService.currentDevice();
      final result = await _api.markAttendance(
        qrToken: token,
        device: device,
      );
      await _loadHistory();
      _showAttendanceResult(result);
    });
  }

  Future<String?> _openScanner(String title) {
    return Navigator.of(context).push<String>(
      MaterialPageRoute(
        builder: (_) => QrScannerScreen(title: title),
      ),
    );
  }

  Future<void> _runBusyAction(Future<void> Function() action) async {
    setState(() => _busy = true);

    try {
      await action();
    } on ApiException catch (error) {
      _showError(error.message);
    } on FormatException catch (error) {
      _showError(error.message);
    } catch (error) {
      _showError(error.toString().replaceFirst('Exception: ', ''));
    } finally {
      if (mounted) {
        setState(() => _busy = false);
      }
    }
  }

  void _updateSession(AppSession session) {
    if (!mounted) {
      return;
    }

    setState(() => _session = session);
    widget.onSessionChanged(session);
  }

  Future<bool> _confirmEnrollment(EnrollmentPreview preview) async {
    final accepted = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Biometric Enrollment'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(preview.employeeName),
            const SizedBox(height: 10),
            Text('Type: ${preview.biometricLabel}'),
            Text('Device Code: ${preview.deviceCode}'),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(context).pop(false),
            child: const Text('Cancel'),
          ),
          FilledButton(
            onPressed: () => Navigator.of(context).pop(true),
            child: const Text('Continue'),
          ),
        ],
      ),
    );

    return accepted == true;
  }

  void _showEnrollmentResult(EnrollmentResult result) {
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: const Text('Connected Successfully'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Employee: ${result.employeeName}'),
            Text('Type: ${result.biometricLabel}'),
            Text('Device: ${result.deviceName}'),
            Text('Code: ${result.biometricTemplateCode}'),
            Text('Time: ${_formatDateTime(result.registeredAt)}'),
          ],
        ),
        actions: [
          FilledButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Done'),
          ),
        ],
      ),
    );
  }

  void _showAttendanceResult(AttendanceMarkResult result) {
    showDialog<void>(
      context: context,
      builder: (context) => AlertDialog(
        title: Text('${result.attendanceLabel} Saved'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Employee: ${result.employeeName}'),
            Text('Date: ${result.date}'),
            Text('Time: ${result.time}'),
            if (result.workingHours != null)
              Text('Hours: ${result.workingHours}'),
          ],
        ),
        actions: [
          FilledButton(
            onPressed: () => Navigator.of(context).pop(),
            child: const Text('Done'),
          ),
        ],
      ),
    );
  }

  void _showError(String message) {
    if (!mounted) {
      return;
    }

    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(content: Text(message), backgroundColor: const Color(0xFFDC2626)),
    );
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      _DashboardPage(
        session: _session,
        busy: _busy,
        onRefresh: _refreshAll,
        onScanEnrollment: _scanEnrollment,
        onScanAttendance: _scanAttendance,
      ),
      _EnrollmentPage(
        session: _session,
        busy: _busy,
        onScanEnrollment: _scanEnrollment,
      ),
      _AttendancePage(
        session: _session,
        busy: _busy,
        historyLoading: _historyLoading,
        history: _history,
        onScanAttendance: _scanAttendance,
        onRefresh: _loadHistory,
      ),
    ];

    return Scaffold(
      appBar: AppBar(
        title: const Text('Bio ERP Mobile'),
        actions: [
          IconButton(
            tooltip: 'Refresh',
            onPressed: _busy ? null : () => _refreshAll(),
            icon: const Icon(Icons.refresh),
          ),
          IconButton(
            tooltip: 'Logout',
            onPressed: _busy ? null : _logout,
            icon: const Icon(Icons.logout),
          ),
        ],
      ),
      body: Stack(
        children: [
          pages[_tabIndex],
          if (_busy)
            Positioned.fill(
              child: ColoredBox(
                color: Colors.black.withValues(alpha: .12),
                child: const Center(child: CircularProgressIndicator()),
              ),
            ),
        ],
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tabIndex,
        onDestinationSelected: (index) => setState(() => _tabIndex = index),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.dashboard_outlined),
            selectedIcon: Icon(Icons.dashboard),
            label: 'Home',
          ),
          NavigationDestination(
            icon: Icon(Icons.fingerprint),
            selectedIcon: Icon(Icons.fingerprint),
            label: 'Enroll',
          ),
          NavigationDestination(
            icon: Icon(Icons.qr_code_scanner),
            selectedIcon: Icon(Icons.qr_code_scanner),
            label: 'Attend',
          ),
        ],
      ),
    );
  }
}

class _DashboardPage extends StatelessWidget {
  const _DashboardPage({
    required this.session,
    required this.busy,
    required this.onRefresh,
    required this.onScanEnrollment,
    required this.onScanAttendance,
  });

  final AppSession session;
  final bool busy;
  final Future<void> Function({bool silent}) onRefresh;
  final VoidCallback onScanEnrollment;
  final VoidCallback onScanAttendance;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: () => onRefresh(silent: false),
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          InfoCard(
            title: session.employeeName,
            trailing: StatusPill(status: session.biometricStatus),
            children: [
              InfoRow(label: 'Employee No', value: session.employeeNo),
              InfoRow(label: 'Email', value: session.employeeEmail),
              InfoRow(
                label: 'Biometric',
                value: _biometricLabel(session.biometricType),
              ),
              InfoRow(
                label: 'Demo Code',
                value: session.biometricTemplateCode ?? '-',
              ),
              InfoRow(
                label: 'Device',
                value: session.device?.deviceName ?? session.deviceCode ?? '-',
              ),
            ],
          ),
          const SizedBox(height: 14),
          FilledButton.icon(
            onPressed: busy ? null : onScanEnrollment,
            icon: const Icon(Icons.fingerprint),
            label: const Text('Scan Enrollment QR'),
          ),
          const SizedBox(height: 10),
          OutlinedButton.icon(
            onPressed: busy ? null : onScanAttendance,
            icon: const Icon(Icons.qr_code_scanner),
            label: const Text('Scan Attendance QR'),
          ),
        ],
      ),
    );
  }
}

class _EnrollmentPage extends StatelessWidget {
  const _EnrollmentPage({
    required this.session,
    required this.busy,
    required this.onScanEnrollment,
  });

  final AppSession session;
  final bool busy;
  final VoidCallback onScanEnrollment;

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        InfoCard(
          title: 'Biometric Registration',
          trailing: StatusPill(status: session.biometricStatus),
          children: [
            InfoRow(label: 'Type', value: _biometricLabel(session.biometricType)),
            InfoRow(
              label: 'Demo Code',
              value: session.biometricTemplateCode ?? '-',
            ),
            InfoRow(label: 'Device Code', value: session.deviceCode ?? '-'),
            InfoRow(
              label: 'Registered Device',
              value: session.device?.deviceName ?? '-',
            ),
          ],
        ),
        const SizedBox(height: 14),
        FilledButton.icon(
          onPressed: busy ? null : onScanEnrollment,
          icon: const Icon(Icons.qr_code_2),
          label: Text(
            session.isBiometricRegistered
                ? 'Re-scan Enrollment QR'
                : 'Scan Enrollment QR',
          ),
        ),
      ],
    );
  }
}

class _AttendancePage extends StatelessWidget {
  const _AttendancePage({
    required this.session,
    required this.busy,
    required this.historyLoading,
    required this.history,
    required this.onScanAttendance,
    required this.onRefresh,
  });

  final AppSession session;
  final bool busy;
  final bool historyLoading;
  final List<AttendanceRecord> history;
  final VoidCallback onScanAttendance;
  final Future<void> Function({ApiClient? client}) onRefresh;

  @override
  Widget build(BuildContext context) {
    return RefreshIndicator(
      onRefresh: () => onRefresh(),
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          FilledButton.icon(
            onPressed: busy ? null : onScanAttendance,
            icon: const Icon(Icons.qr_code_scanner),
            label: const Text('Scan Attendance QR'),
          ),
          const SizedBox(height: 14),
          InfoCard(
            title: 'Attendance History',
            trailing: historyLoading
                ? const SizedBox(
                    width: 18,
                    height: 18,
                    child: CircularProgressIndicator(strokeWidth: 2),
                  )
                : null,
            children: history.isEmpty
                ? [
                    const Text(
                      'No attendance records found.',
                      style: TextStyle(color: Color(0xFF64748B)),
                    ),
                  ]
                : history
                    .take(20)
                    .map(
                      (record) => _HistoryTile(record: record),
                    )
                    .toList(),
          ),
        ],
      ),
    );
  }
}

class _HistoryTile extends StatelessWidget {
  const _HistoryTile({required this.record});

  final AttendanceRecord record;

  @override
  Widget build(BuildContext context) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: const Color(0xFFF8FAFC),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  record.date,
                  style: const TextStyle(fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 4),
                Text(
                  '${record.checkInTime ?? '-'} to ${record.checkOutTime ?? '-'}',
                  style: const TextStyle(color: Color(0xFF64748B)),
                ),
                if (record.workingHours != null)
                  Text(
                    record.workingHours!,
                    style: const TextStyle(color: Color(0xFF64748B)),
                  ),
              ],
            ),
          ),
          StatusPill(status: record.status),
        ],
      ),
    );
  }
}

String _biometricLabel(String? type) {
  if (type == 'face_id') {
    return 'Face ID';
  }
  if (type == 'fingerprint') {
    return 'Fingerprint';
  }
  return '-';
}

String _formatDateTime(String value) {
  final parsed = DateTime.tryParse(value);

  if (parsed == null) {
    return value;
  }

  return DateFormat('yyyy-MM-dd HH:mm').format(parsed.toLocal());
}
