class NotificationDisplayContent {
  final String title;
  final String message;

  const NotificationDisplayContent({
    required this.title,
    required this.message,
  });
}

class NotificationFormatter {
  static NotificationDisplayContent formatForRole({
    required String? title,
    required String? message,
  }) {
    var displayTitle = (title ?? '').trim();
    if (displayTitle.isEmpty) {
      displayTitle = 'Notifikasi Baru';
    }

    var displayMessage = (message ?? '').trim();
    displayMessage = _removePriceDetails(displayMessage);

    if (displayMessage.isEmpty) {
      displayMessage = 'Tidak ada detail.';
    }

    return NotificationDisplayContent(
      title: displayTitle,
      message: displayMessage,
    );
  }

  static String _removePriceDetails(String message) {
    var cleaned = message.replaceAll(RegExp(r'\s*[-–]\s*Rp\s*[\d\.\s,]+'), '');
    cleaned = cleaned.replaceAll(RegExp(r'Rp\s*[\d\.\s,]+'), '');
    cleaned = cleaned.replaceAll(RegExp(r'\s{2,}'), ' ');
    cleaned = cleaned.replaceAll(RegExp(r'\s-\s'), ' - ');
    cleaned = cleaned.replaceAll(RegExp(r'\s+([.,;:])'), r'$1');
    cleaned = cleaned.replaceAll(RegExp(r'\s+\)\s*'), ')');
    cleaned = cleaned.replaceAll(RegExp(r'\s+\]\s*'), ']');
    cleaned = cleaned.replaceAll(RegExp(r'\s+$'), '');
    cleaned = cleaned.replaceAll(RegExp(r'^\s+'), '');
    return cleaned;
  }
}
