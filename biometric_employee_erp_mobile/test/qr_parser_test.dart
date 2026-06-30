import 'dart:convert';

import 'package:biometric_employee_erp_mobile/services/qr_parser.dart';
import 'package:flutter_test/flutter_test.dart';

void main() {
  group('parseQrToken', () {
    test('returns plain ERP attendance tokens', () {
      expect(parseQrToken(' qr-token-check-in '), 'qr-token-check-in');
    });

    test('returns token from structured enrollment QR payload', () {
      final payload = jsonEncode({
        'type': 'biometric_enrollment',
        'token': 'enroll-token-123',
      });

      expect(
        parseQrToken(payload, expectedType: 'biometric_enrollment'),
        'enroll-token-123',
      );
    });

    test('rejects a structured QR payload with the wrong type', () {
      final payload = jsonEncode({
        'type': 'attendance',
        'token': 'wrong-token',
      });

      expect(
        () => parseQrToken(payload, expectedType: 'biometric_enrollment'),
        throwsFormatException,
      );
    });
  });
}
