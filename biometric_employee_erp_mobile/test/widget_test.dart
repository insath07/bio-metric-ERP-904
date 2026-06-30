import 'package:biometric_employee_erp_mobile/main.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:shared_preferences/shared_preferences.dart';

void main() {
  testWidgets('shows login screen on fresh install', (tester) async {
    SharedPreferences.setMockInitialValues({});

    await tester.pumpWidget(const BiometricErpMobileApp());
    await tester.pumpAndSettle();

    expect(find.text('Bio ERP Mobile'), findsOneWidget);
    expect(find.text('Login'), findsOneWidget);
  });
}
