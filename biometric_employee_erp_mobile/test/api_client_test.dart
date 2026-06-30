import 'package:biometric_employee_erp_mobile/services/api_client.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('ApiClient.normalizeApiBaseUrl', () {
    test('adds Laravel API prefix when the server root is entered', () {
      expect(
        ApiClient.normalizeApiBaseUrl('http://10.0.2.2:8000'),
        'http://10.0.2.2:8000/api',
      );
    });

    test('keeps an existing API prefix and removes trailing slash', () {
      expect(
        ApiClient.normalizeApiBaseUrl('http://192.168.1.10:8000/api/'),
        'http://192.168.1.10:8000/api',
      );
    });
  });
}
