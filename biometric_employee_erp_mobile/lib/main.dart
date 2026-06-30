import 'package:flutter/material.dart';
import 'package:flutter/foundation.dart';

import 'models/erp_models.dart';
import 'screens/home_screen.dart';
import 'screens/login_screen.dart';
import 'services/session_store.dart';

const _configuredApiBaseUrl = String.fromEnvironment('API_BASE_URL');

String get defaultApiBaseUrl {
  if (_configuredApiBaseUrl.isNotEmpty) {
    return _configuredApiBaseUrl;
  }

  if (kIsWeb) {
    return 'http://127.0.0.1:8000/api';
  }

  return defaultTargetPlatform == TargetPlatform.android
      ? 'http://10.0.2.2:8000/api'
      : 'http://127.0.0.1:8000/api';
}

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const BiometricErpMobileApp());
}

class BiometricErpMobileApp extends StatefulWidget {
  const BiometricErpMobileApp({super.key});

  @override
  State<BiometricErpMobileApp> createState() => _BiometricErpMobileAppState();
}

class _BiometricErpMobileAppState extends State<BiometricErpMobileApp> {
  final SessionStore _sessionStore = SessionStore();
  AppSession? _session;
  String _apiBaseUrl = defaultApiBaseUrl;
  bool _loading = true;

  @override
  void initState() {
    super.initState();
    _loadSession();
  }

  Future<void> _loadSession() async {
    final storedApiBaseUrl = await _sessionStore.loadApiBaseUrl();
    final session = await _sessionStore.loadSession();
    final savedApiBaseUrl = storedApiBaseUrl?.trim();

    if (!mounted) {
      return;
    }

    setState(() {
      _apiBaseUrl = savedApiBaseUrl == null || savedApiBaseUrl.isEmpty
          ? defaultApiBaseUrl
          : savedApiBaseUrl;
      _session = session;
      _loading = false;
    });
  }

  Future<void> _handleLogin(AppSession session) async {
    await _sessionStore.saveSession(session);

    if (!mounted) {
      return;
    }

    setState(() {
      _apiBaseUrl = session.apiBaseUrl;
      _session = session;
    });
  }

  Future<void> _handleSessionChanged(AppSession session) async {
    await _sessionStore.saveSession(session);

    if (!mounted) {
      return;
    }

    setState(() {
      _session = session;
      _apiBaseUrl = session.apiBaseUrl;
    });
  }

  Future<void> _handleLogout() async {
    await _sessionStore.clearSession();

    if (!mounted) {
      return;
    }

    setState(() {
      _session = null;
    });
  }

  @override
  Widget build(BuildContext context) {
    final colorScheme = ColorScheme.fromSeed(
      seedColor: const Color(0xFF2563EB),
      brightness: Brightness.light,
    );

    return MaterialApp(
      debugShowCheckedModeBanner: false,
      title: 'Bio ERP Mobile',
      theme: ThemeData(
        colorScheme: colorScheme,
        scaffoldBackgroundColor: const Color(0xFFF4F7FB),
        appBarTheme: AppBarTheme(
          centerTitle: false,
          backgroundColor: colorScheme.surface,
          foregroundColor: const Color(0xFF0F172A),
          elevation: 0,
        ),
        cardTheme: CardThemeData(
          color: Colors.white,
          elevation: 0,
          margin: EdgeInsets.zero,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(8),
            side: const BorderSide(color: Color(0xFFE2E8F0)),
          ),
        ),
        inputDecorationTheme: InputDecorationTheme(
          border: OutlineInputBorder(borderRadius: BorderRadius.circular(8)),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(8),
            borderSide: const BorderSide(color: Color(0xFFCBD5E1)),
          ),
          filled: true,
          fillColor: Colors.white,
        ),
        filledButtonTheme: FilledButtonThemeData(
          style: FilledButton.styleFrom(
            minimumSize: const Size.fromHeight(48),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(8),
            ),
            textStyle: const TextStyle(fontWeight: FontWeight.w700),
          ),
        ),
        outlinedButtonTheme: OutlinedButtonThemeData(
          style: OutlinedButton.styleFrom(
            minimumSize: const Size.fromHeight(48),
            shape: RoundedRectangleBorder(
              borderRadius: BorderRadius.circular(8),
            ),
            textStyle: const TextStyle(fontWeight: FontWeight.w700),
          ),
        ),
      ),
      home: _loading
          ? const _BootScreen()
          : _session == null
          ? LoginScreen(
              initialApiBaseUrl: _apiBaseUrl,
              onLoggedIn: _handleLogin,
            )
          : HomeScreen(
              session: _session!,
              onSessionChanged: _handleSessionChanged,
              onLoggedOut: _handleLogout,
            ),
    );
  }
}

class _BootScreen extends StatelessWidget {
  const _BootScreen();

  @override
  Widget build(BuildContext context) {
    return const Scaffold(body: Center(child: CircularProgressIndicator()));
  }
}
