class AppConstants {
  static const String appName = 'Gede Booking';
  static const String appTagline = 'Portal Pendakian';

  static const String bookingPending = 'pending';
  static const String bookingMenungguKonfirmasi = 'menunggu_konfirmasi';
  static const String bookingConfirmed = 'confirmed';
  static const String bookingLunas = 'lunas';
  static const String bookingCheckedIn = 'checked_in';
  static const String bookingCompleted = 'completed';
  static const String bookingDitolak = 'ditolak';
  static const String bookingCancelled = 'cancelled';

  static const List<String> bookingStatuses = [
    bookingPending,
    bookingMenungguKonfirmasi,
    bookingConfirmed,
    bookingLunas,
    bookingCheckedIn,
    bookingCompleted,
    bookingDitolak,
    bookingCancelled,
  ];

  static const Map<String, String> statusLabels = {
    bookingPending: 'Pending',
    bookingMenungguKonfirmasi: 'Menunggu Konfirmasi',
    bookingConfirmed: 'Terkonfirmasi',
    bookingLunas: 'Lunas',
    bookingCheckedIn: 'Check-in',
    bookingCompleted: 'Selesai',
    bookingDitolak: 'Ditolak',
    bookingCancelled: 'Dibatalkan',
  };
}
