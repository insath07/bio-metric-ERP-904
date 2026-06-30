import 'package:shared_preferences/shared_preferences.dart';

import '../models/erp_models.dart';

class SessionStore {
  static const _keys = [
    'api_base_url',
    'token',
    'user_name',
    'user_email',
    'employee_id',
    'employee_no',
    'employee_name',
    'employee_email',
    'biometric_status',
    'biometric_type',
    'biometric_template_code',
    'device_code',
    'device_id',
    'device_name',
    'platform',
    'device_status',
    'device_registered_at',
    'device_last_used_at',
  ];

  Future<AppSession?> loadSession() async {
    final prefs = await SharedPreferences.getInstance();
    final token = prefs.getString('token');

    if (token == null || token.isEmpty) {
      return null;
    }

    return AppSession.fromStorage({
      for (final key in _keys) key: prefs.getString(key),
    });
  }

  Future<String?> loadApiBaseUrl() async {
    final prefs = await SharedPreferences.getInstance();
    return prefs.getString('api_base_url');
  }

  Future<void> saveSession(AppSession session) async {
    final prefs = await SharedPreferences.getInstance();
    final json = session.toStorageJson();

    for (final entry in json.entries) {
      if (entry.value == null || entry.value!.isEmpty) {
        await prefs.remove(entry.key);
      } else {
        await prefs.setString(entry.key, entry.value!);
      }
    }
  }

  Future<void> saveApiBaseUrl(String apiBaseUrl) async {
    final prefs = await SharedPreferences.getInstance();
    await prefs.setString('api_base_url', apiBaseUrl);
  }

  Future<void> clearSession() async {
    final prefs = await SharedPreferences.getInstance();
    final apiBaseUrl = prefs.getString('api_base_url');

    for (final key in _keys) {
      await prefs.remove(key);
    }

    if (apiBaseUrl != null && apiBaseUrl.isNotEmpty) {
      await prefs.setString('api_base_url', apiBaseUrl);
    }
  }
}
