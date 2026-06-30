import 'dart:convert';

import 'package:http/http.dart' as http;

import '../models/api_exception.dart';
import '../models/device_metadata.dart';
import '../models/erp_models.dart';

class ApiClient {
  ApiClient({required String apiBaseUrl, this.token, http.Client? httpClient})
    : apiBaseUrl = normalizeApiBaseUrl(apiBaseUrl),
      _httpClient = httpClient ?? http.Client();

  final String apiBaseUrl;
  final String? token;
  final http.Client _httpClient;

  static String normalizeApiBaseUrl(String value) {
    final trimmed = value.trim();

    if (trimmed.isEmpty) {
      return trimmed;
    }

    final withoutTrailingSlash = trimmed.replaceAll(RegExp(r'/+$'), '');

    return withoutTrailingSlash.endsWith('/api')
        ? withoutTrailingSlash
        : '$withoutTrailingSlash/api';
  }

  Future<AppSession> login({
    required String email,
    required String password,
  }) async {
    final json = await _post('/mobile/login', {
      'email': email,
      'password': password,
    }, authenticated: false);

    return AppSession.fromApi(apiBaseUrl: apiBaseUrl, json: json);
  }

  Future<AppSession> profile(AppSession currentSession) async {
    final json = await _get('/mobile/profile');
    final refreshed = AppSession.fromApi(
      apiBaseUrl: apiBaseUrl,
      json: {
        'data': {
          ...Map<String, dynamic>.from(json['data'] as Map),
          'token': currentSession.token,
        },
      },
    );

    return refreshed.copyWith(token: currentSession.token);
  }

  Future<void> logout() async {
    await _post('/mobile/logout', const {});
  }

  Future<EnrollmentPreview> validateEnrollment(String token) async {
    final json = await _post('/mobile/biometric/enrollment/validate', {
      'enrollment_token': token,
    });

    return EnrollmentPreview.fromJson(json);
  }

  Future<EnrollmentResult> registerBiometric({
    required String enrollmentToken,
    required DeviceMetadata device,
  }) async {
    final json = await _post('/mobile/biometric/register', {
      'enrollment_token': enrollmentToken,
      'biometric_verified': true,
      ...device.toJson(),
    });

    return EnrollmentResult.fromJson(json);
  }

  Future<AppSession> biometricStatus(AppSession currentSession) async {
    final json = await _get('/mobile/biometric/status');
    final data = Map<String, dynamic>.from(json['data'] as Map);
    final device = RegisteredDevice.fromJson(_asMap(data['device']));

    return currentSession.copyWith(
      biometricStatus:
          (data['biometric_status'] ?? currentSession.biometricStatus)
              .toString(),
      biometricType: data['biometric_type']?.toString(),
      biometricTemplateCode: data['biometric_template_code']?.toString(),
      device: device.deviceId == null ? currentSession.device : device,
    );
  }

  Future<void> validateAttendanceQr(String qrToken) async {
    await _post('/attendance/qr/validate', {'qr_token': qrToken});
  }

  Future<AttendanceMarkResult> markAttendance({
    required String qrToken,
    required DeviceMetadata device,
  }) async {
    final json = await _post('/attendance/mark', {
      'qr_token': qrToken,
      'biometric_verified': true,
      ...device.toJson(),
    });

    return AttendanceMarkResult.fromJson(json);
  }

  Future<List<AttendanceRecord>> attendanceHistory() async {
    final json = await _get('/attendance/history');
    final rows = json['data'];

    if (rows is! List) {
      return const [];
    }

    return rows
        .whereType<Map>()
        .map(
          (row) => AttendanceRecord.fromJson(
            row.map((key, value) => MapEntry(key.toString(), value)),
          ),
        )
        .toList();
  }

  Future<Map<String, dynamic>> _get(String path) async {
    final response = await _httpClient.get(_uri(path), headers: _headers());

    return _handleResponse(response);
  }

  Future<Map<String, dynamic>> _post(
    String path,
    Map<String, dynamic> body, {
    bool authenticated = true,
  }) async {
    final response = await _httpClient.post(
      _uri(path),
      headers: _headers(authenticated: authenticated),
      body: jsonEncode(body),
    );

    return _handleResponse(response);
  }

  Uri _uri(String path) {
    final base = apiBaseUrl.endsWith('/')
        ? apiBaseUrl.substring(0, apiBaseUrl.length - 1)
        : apiBaseUrl;
    final cleanPath = path.startsWith('/') ? path : '/$path';

    return Uri.parse('$base$cleanPath');
  }

  Map<String, String> _headers({bool authenticated = true}) {
    return {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      if (authenticated && token != null && token!.isNotEmpty)
        'Authorization': 'Bearer $token',
    };
  }

  Map<String, dynamic> _handleResponse(http.Response response) {
    Map<String, dynamic> json;

    try {
      final decoded = jsonDecode(response.body);
      json = decoded is Map<String, dynamic>
          ? decoded
          : <String, dynamic>{'message': response.body};
    } catch (_) {
      json = <String, dynamic>{'message': response.body};
    }

    final success = json['success'] == true;

    if (response.statusCode >= 400 || !success) {
      throw ApiException(
        (json['message'] ?? 'Request failed').toString(),
        statusCode: response.statusCode,
      );
    }

    return json;
  }

  Map<String, dynamic>? _asMap(Object? value) {
    if (value is Map<String, dynamic>) {
      return value;
    }
    if (value is Map) {
      return value.map((key, item) => MapEntry(key.toString(), item));
    }
    return null;
  }
}
