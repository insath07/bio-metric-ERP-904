import 'package:flutter/material.dart';

class StatusPill extends StatelessWidget {
  const StatusPill({
    super.key,
    required this.status,
  });

  final String status;

  @override
  Widget build(BuildContext context) {
    final normalized = status.toLowerCase();
    final success = normalized == 'registered' ||
        normalized == 'active' ||
        normalized == 'present' ||
        normalized == 'success';
    final pending = normalized == 'pending' || normalized == 'late';
    final background = success
        ? const Color(0xFFDCFCE7)
        : pending
            ? const Color(0xFFFEF3C7)
            : const Color(0xFFFEE2E2);
    final foreground = success
        ? const Color(0xFF166534)
        : pending
            ? const Color(0xFF92400E)
            : const Color(0xFF991B1B);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
      decoration: BoxDecoration(
        color: background,
        borderRadius: BorderRadius.circular(999),
      ),
      child: Text(
        _label(status),
        style: TextStyle(
          color: foreground,
          fontSize: 12,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  String _label(String value) {
    return value
        .replaceAll('_', ' ')
        .split(' ')
        .where((part) => part.isNotEmpty)
        .map((part) => '${part[0].toUpperCase()}${part.substring(1)}')
        .join(' ');
  }
}
