import 'dart:io';

import 'package:device_info_plus/device_info_plus.dart';
import 'package:flutter/foundation.dart';
import 'package:shared_preferences/shared_preferences.dart';

import '../models/device_metadata.dart';

class DeviceMetadataService {
  DeviceMetadataService({DeviceInfoPlugin? deviceInfoPlugin})
      : _deviceInfoPlugin = deviceInfoPlugin ?? DeviceInfoPlugin();

  static const _deviceIdKey = 'erp_mobile_device_id';
  final DeviceInfoPlugin _deviceInfoPlugin;

  Future<DeviceMetadata> currentDevice() async {
    final deviceId = await _stableDeviceId();

    if (kIsWeb) {
      return DeviceMetadata(
        deviceId: deviceId,
        deviceName: 'Web Browser',
        platform: 'web',
      );
    }

    if (Platform.isAndroid) {
      final info = await _deviceInfoPlugin.androidInfo;
      final manufacturer = info.manufacturer.trim();
      final model = info.model.trim();
      final name = [manufacturer, model].where((part) => part.isNotEmpty).join(' ');

      return DeviceMetadata(
        deviceId: deviceId,
        deviceName: name.isEmpty ? 'Android Phone' : name,
        platform: 'android',
      );
    }

    if (Platform.isIOS) {
      final info = await _deviceInfoPlugin.iosInfo;

      return DeviceMetadata(
        deviceId: deviceId,
        deviceName: info.name.isEmpty ? 'iPhone' : info.name,
        platform: 'ios',
      );
    }

    return DeviceMetadata(
      deviceId: deviceId,
      deviceName: Platform.localHostname.isEmpty
          ? 'Mobile Device'
          : Platform.localHostname,
      platform: Platform.operatingSystem,
    );
  }

  Future<String> _stableDeviceId() async {
    final prefs = await SharedPreferences.getInstance();
    final existing = prefs.getString(_deviceIdKey);

    if (existing != null && existing.isNotEmpty) {
      return existing;
    }

    final generated =
        'erp-mobile-${DateTime.now().microsecondsSinceEpoch}-${identityHashCode(this)}';
    await prefs.setString(_deviceIdKey, generated);

    return generated;
  }
}
