import 'package:device_info_plus/device_info_plus.dart';
import 'package:package_info_plus/package_info_plus.dart';

import 'secure_storage_service.dart';

/// Everything the login request and the "device info" screen need to know
/// about the physical device this app is running on.
class DeviceIdentity {
  const DeviceIdentity({required this.uuid, required this.model, required this.appVersion});

  final String uuid;
  final String model;
  final String appVersion;
}

class DeviceIdentityService {
  DeviceIdentityService(this._secureStorage);

  final SecureStorageService _secureStorage;

  Future<DeviceIdentity> resolve() async {
    final uuid = await _secureStorage.deviceUuid();
    final model = await _deviceModel();
    final packageInfo = await PackageInfo.fromPlatform();

    return DeviceIdentity(
      uuid: uuid,
      model: model,
      appVersion: '${packageInfo.version}+${packageInfo.buildNumber}',
    );
  }

  Future<String> _deviceModel() async {
    final androidInfo = await DeviceInfoPlugin().androidInfo;

    return '${androidInfo.manufacturer} ${androidInfo.model}'.trim();
  }
}
