import 'package:local_auth/local_auth.dart';

class BiometricAuthService {
  BiometricAuthService({LocalAuthentication? localAuth})
      : _localAuth = localAuth ?? LocalAuthentication();

  final LocalAuthentication _localAuth;

  Future<bool> authenticate(String reason) async {
    final supported = await _localAuth.isDeviceSupported();
    final canCheck = await _localAuth.canCheckBiometrics;

    if (!supported || !canCheck) {
      throw Exception('Phone biometric authentication is not available.');
    }

    final biometrics = await _localAuth.getAvailableBiometrics();

    if (biometrics.isEmpty) {
      throw Exception('No fingerprint or Face ID is enrolled on this phone.');
    }

    return _localAuth.authenticate(
      localizedReason: reason,
      biometricOnly: true,
      persistAcrossBackgrounding: true,
    );
  }
}
