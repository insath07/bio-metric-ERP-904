import 'dart:convert';

String parseQrToken(String rawValue, {String? expectedType}) {
  final value = rawValue.trim();

  if (value.isEmpty) {
    throw FormatException('QR code is empty.');
  }

  Object? decoded;

  try {
    decoded = jsonDecode(value);
  } catch (_) {
    return value;
  }

  if (decoded is Map) {
    final type = decoded['type']?.toString();
    final token = decoded['token']?.toString();

    if (expectedType != null && type != null && type != expectedType) {
      throw FormatException('This QR is not a $expectedType QR.');
    }

    if (token != null && token.isNotEmpty) {
      return token;
    }
  }

  return value;
}
