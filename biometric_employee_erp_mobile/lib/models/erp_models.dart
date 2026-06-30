class RegisteredDevice {
  const RegisteredDevice({
    this.deviceId,
    this.deviceName,
    this.platform,
    this.status,
    this.biometricEnabled,
    this.registeredAt,
    this.lastUsedAt,
  });

  final String? deviceId;
  final String? deviceName;
  final String? platform;
  final String? status;
  final bool? biometricEnabled;
  final String? registeredAt;
  final String? lastUsedAt;

  bool get isActive => status == 'active';

  factory RegisteredDevice.fromJson(Map<String, dynamic>? json) {
    if (json == null) {
      return const RegisteredDevice();
    }

    return RegisteredDevice(
      deviceId: json['device_id']?.toString(),
      deviceName: json['device_name']?.toString(),
      platform: json['platform']?.toString(),
      status: json['status']?.toString(),
      biometricEnabled: json['biometric_enabled'] is bool
          ? json['biometric_enabled'] as bool
          : null,
      registeredAt: json['registered_at']?.toString(),
      lastUsedAt: json['last_used_at']?.toString(),
    );
  }

  Map<String, String?> toStorageJson() => {
        'device_id': deviceId,
        'device_name': deviceName,
        'platform': platform,
        'status': status,
        'registered_at': registeredAt,
        'last_used_at': lastUsedAt,
      };
}

class AppSession {
  const AppSession({
    required this.apiBaseUrl,
    required this.token,
    required this.userName,
    required this.userEmail,
    required this.employeeId,
    required this.employeeNo,
    required this.employeeName,
    required this.employeeEmail,
    required this.biometricStatus,
    this.biometricType,
    this.biometricTemplateCode,
    this.deviceCode,
    this.device,
  });

  final String apiBaseUrl;
  final String token;
  final String userName;
  final String userEmail;
  final int? employeeId;
  final String employeeNo;
  final String employeeName;
  final String employeeEmail;
  final String biometricStatus;
  final String? biometricType;
  final String? biometricTemplateCode;
  final String? deviceCode;
  final RegisteredDevice? device;

  bool get isBiometricRegistered =>
      biometricStatus == 'registered' && (device?.isActive ?? false);

  AppSession copyWith({
    String? apiBaseUrl,
    String? token,
    String? userName,
    String? userEmail,
    int? employeeId,
    String? employeeNo,
    String? employeeName,
    String? employeeEmail,
    String? biometricStatus,
    String? biometricType,
    String? biometricTemplateCode,
    String? deviceCode,
    RegisteredDevice? device,
  }) {
    return AppSession(
      apiBaseUrl: apiBaseUrl ?? this.apiBaseUrl,
      token: token ?? this.token,
      userName: userName ?? this.userName,
      userEmail: userEmail ?? this.userEmail,
      employeeId: employeeId ?? this.employeeId,
      employeeNo: employeeNo ?? this.employeeNo,
      employeeName: employeeName ?? this.employeeName,
      employeeEmail: employeeEmail ?? this.employeeEmail,
      biometricStatus: biometricStatus ?? this.biometricStatus,
      biometricType: biometricType ?? this.biometricType,
      biometricTemplateCode:
          biometricTemplateCode ?? this.biometricTemplateCode,
      deviceCode: deviceCode ?? this.deviceCode,
      device: device ?? this.device,
    );
  }

  factory AppSession.fromApi({
    required String apiBaseUrl,
    required Map<String, dynamic> json,
  }) {
    final data = _asMap(json['data']) ?? json;
    final user = _asMap(data['user']) ?? const <String, dynamic>{};
    final employee = _asMap(data['employee']) ?? const <String, dynamic>{};
    final device = RegisteredDevice.fromJson(_asMap(data['device']));

    return AppSession(
      apiBaseUrl: apiBaseUrl,
      token: (data['token'] ?? json['token'] ?? '').toString(),
      userName: (user['name'] ?? '').toString(),
      userEmail: (user['email'] ?? '').toString(),
      employeeId: _asInt(employee['id'] ?? employee['employee_id']),
      employeeNo: (employee['employee_no'] ?? '').toString(),
      employeeName: (employee['name'] ?? '').toString(),
      employeeEmail: (employee['email'] ?? '').toString(),
      biometricStatus: (data['biometric_status'] ??
              employee['biometric_status'] ??
              'not_registered')
          .toString(),
      biometricType: employee['biometric_type']?.toString(),
      biometricTemplateCode: employee['biometric_template_code']?.toString(),
      deviceCode: employee['device_code']?.toString(),
      device: device.deviceId == null ? null : device,
    );
  }

  factory AppSession.fromStorage(Map<String, String?> json) {
    final device = RegisteredDevice(
      deviceId: json['device_id'],
      deviceName: json['device_name'],
      platform: json['platform'],
      status: json['device_status'],
      registeredAt: json['device_registered_at'],
      lastUsedAt: json['device_last_used_at'],
    );

    return AppSession(
      apiBaseUrl: json['api_base_url'] ?? '',
      token: json['token'] ?? '',
      userName: json['user_name'] ?? '',
      userEmail: json['user_email'] ?? '',
      employeeId: _asInt(json['employee_id']),
      employeeNo: json['employee_no'] ?? '',
      employeeName: json['employee_name'] ?? '',
      employeeEmail: json['employee_email'] ?? '',
      biometricStatus: json['biometric_status'] ?? 'not_registered',
      biometricType: json['biometric_type'],
      biometricTemplateCode: json['biometric_template_code'],
      deviceCode: json['device_code'],
      device: device.deviceId == null ? null : device,
    );
  }

  Map<String, String?> toStorageJson() => {
        'api_base_url': apiBaseUrl,
        'token': token,
        'user_name': userName,
        'user_email': userEmail,
        'employee_id': employeeId?.toString(),
        'employee_no': employeeNo,
        'employee_name': employeeName,
        'employee_email': employeeEmail,
        'biometric_status': biometricStatus,
        'biometric_type': biometricType,
        'biometric_template_code': biometricTemplateCode,
        'device_code': deviceCode,
        'device_id': device?.deviceId,
        'device_name': device?.deviceName,
        'platform': device?.platform,
        'device_status': device?.status,
        'device_registered_at': device?.registeredAt,
        'device_last_used_at': device?.lastUsedAt,
      };

  static Map<String, dynamic>? _asMap(Object? value) {
    if (value is Map<String, dynamic>) {
      return value;
    }
    if (value is Map) {
      return value.map((key, item) => MapEntry(key.toString(), item));
    }
    return null;
  }

  static int? _asInt(Object? value) {
    if (value is int) {
      return value;
    }
    return int.tryParse(value?.toString() ?? '');
  }
}

class EnrollmentPreview {
  const EnrollmentPreview({
    required this.employeeId,
    required this.employeeName,
    required this.biometricType,
    required this.deviceCode,
  });

  final int? employeeId;
  final String employeeName;
  final String biometricType;
  final String deviceCode;

  String get biometricLabel =>
      biometricType == 'face_id' ? 'Face ID' : 'Fingerprint';

  factory EnrollmentPreview.fromJson(Map<String, dynamic> json) {
    final data = AppSession._asMap(json['data']) ?? json;

    return EnrollmentPreview(
      employeeId: AppSession._asInt(data['employee_id']),
      employeeName: (data['employee_name'] ?? '').toString(),
      biometricType: (data['biometric_type'] ?? 'fingerprint').toString(),
      deviceCode: (data['device_code'] ?? 'DEVICE-01').toString(),
    );
  }
}

class EnrollmentResult {
  const EnrollmentResult({
    required this.employeeName,
    required this.biometricType,
    required this.biometricTemplateCode,
    required this.deviceName,
    required this.registeredAt,
  });

  final String employeeName;
  final String biometricType;
  final String biometricTemplateCode;
  final String deviceName;
  final String registeredAt;

  String get biometricLabel =>
      biometricType == 'face_id' ? 'Face ID' : 'Fingerprint';

  factory EnrollmentResult.fromJson(Map<String, dynamic> json) {
    final data = AppSession._asMap(json['data']) ?? json;

    return EnrollmentResult(
      employeeName: (data['employee_name'] ?? '').toString(),
      biometricType: (data['biometric_type'] ?? 'fingerprint').toString(),
      biometricTemplateCode:
          (data['biometric_template_code'] ?? '').toString(),
      deviceName: (data['device_name'] ?? '').toString(),
      registeredAt: (data['registered_at'] ?? '').toString(),
    );
  }
}

class AttendanceMarkResult {
  const AttendanceMarkResult({
    required this.attendanceType,
    required this.employeeName,
    required this.date,
    required this.time,
    this.workingHours,
  });

  final String attendanceType;
  final String employeeName;
  final String date;
  final String time;
  final String? workingHours;

  String get attendanceLabel =>
      attendanceType == 'check_out' ? 'Check Out' : 'Check In';

  factory AttendanceMarkResult.fromJson(Map<String, dynamic> json) {
    final data = AppSession._asMap(json['data']) ?? json;

    return AttendanceMarkResult(
      attendanceType: (data['attendance_type'] ?? '').toString(),
      employeeName: (data['employee_name'] ?? '').toString(),
      date: (data['date'] ?? '').toString(),
      time: (data['time'] ?? '').toString(),
      workingHours: data['working_hours']?.toString(),
    );
  }
}

class AttendanceRecord {
  const AttendanceRecord({
    required this.date,
    this.checkInTime,
    this.checkOutTime,
    this.workingHours,
    required this.status,
    required this.biometricVerified,
  });

  final String date;
  final String? checkInTime;
  final String? checkOutTime;
  final String? workingHours;
  final String status;
  final bool biometricVerified;

  factory AttendanceRecord.fromJson(Map<String, dynamic> json) {
    return AttendanceRecord(
      date: (json['date'] ?? '').toString(),
      checkInTime: json['check_in_time']?.toString(),
      checkOutTime: json['check_out_time']?.toString(),
      workingHours: json['working_hours']?.toString(),
      status: (json['status'] ?? '').toString(),
      biometricVerified: json['biometric_verified'] == true,
    );
  }
}
