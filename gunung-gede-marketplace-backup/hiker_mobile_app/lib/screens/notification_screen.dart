import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import 'package:intl/intl.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/utils/formatters.dart';
import '../core/widgets/gede_trek_icon.dart';
import '../core/widgets/gede_app_bar.dart';
import '../core/widgets/app_empty_state_widget.dart';
import '../services/api_service.dart';
import 'booking_detail_screen.dart';

class ConsolidatedNotification {
  final String id;
  final String? bookingCode;
  final String? bookingUuid;
  final String title;
  final String latestMessage;
  final String? latestType;
  final DateTime latestCreatedAt;
  final bool isRead;
  final int updateCount;
  final List<Map<String, dynamic>> rawGroupItems;
  final String category; // 'booking' or 'announcement'

  ConsolidatedNotification({
    required this.id,
    this.bookingCode,
    this.bookingUuid,
    required this.title,
    required this.latestMessage,
    this.latestType,
    required this.latestCreatedAt,
    required this.isRead,
    required this.updateCount,
    required this.rawGroupItems,
    required this.category,
  });
}

class NotificationScreen extends StatefulWidget {
  const NotificationScreen({super.key});

  @override
  State<NotificationScreen> createState() => _NotificationScreenState();
}

class _NotificationScreenState extends State<NotificationScreen> {
  List<ConsolidatedNotification> _consolidatedNotifications = [];
  bool _isLoading = true;
  String _selectedCategory = 'Semua';

  @override
  void initState() {
    super.initState();
    _loadNotifications();
  }

  Future<void> _loadNotifications() async {
    final api = Provider.of<ApiService>(context, listen: false);
    final data = await api.fetchNotifications();
    if (!mounted) return;

    final rawList = (data?['notifications'] as List<dynamic>?) ?? [];

    // 1. Filter Role: Filter out admin-only notifications for Hikers
    final hikerList = rawList.where((item) {
      if (item is! Map) return false;
      final m = Map<String, dynamic>.from(item);
      final type = (m['type'] ?? '').toString().toLowerCase();
      final title = (m['title'] ?? '').toString().toLowerCase();

      // Exclude admin specific notification types
      if (type == 'operator_alert' || type == 'system_backup') return false;
      if (type == 'payment_uploaded' && title.contains('admin')) return false;
      if (type == 'reschedule_requested' && title.contains('pendaki mengajukan')) return false;
      return true;
    }).map((e) => Map<String, dynamic>.from(e as Map)).toList();

    // 2. Consolidation: Group notifications by Booking Code/UUID to prevent 5 separate duplicate cards per transaction
    final Map<String, List<Map<String, dynamic>>> bookingGroups = {};
    final List<Map<String, dynamic>> standaloneList = [];

    for (final n in hikerList) {
      final title = (n['title'] ?? '').toString();
      final message = (n['message'] ?? '').toString();
      final refType = (n['reference_type'] ?? n['type'] ?? '').toString().toLowerCase();

      String? bookingCode;
      String? bookingUuid;

      // Extract booking reference ID or code
      if (n['data'] is Map) {
        bookingCode = n['data']['booking_code']?.toString();
        bookingUuid = n['data']['booking_uuid']?.toString() ?? n['data']['booking_id']?.toString();
      }
      bookingUuid ??= n['reference_id']?.toString();

      // Extract code pattern from title/message (e.g. GT-20260722-001 or GB-12345)
      final RegExp codeRegex = RegExp(r'(GT|GB|BOOK)-[A-Z0-9-]+', caseSensitive: false);
      final match = codeRegex.firstMatch('$title $message');
      if (match != null) {
        bookingCode ??= match.group(0);
      }

      final key = bookingCode ?? bookingUuid;
      if (key != null && key.isNotEmpty && (refType.contains('booking') || title.toLowerCase().contains('booking') || title.toLowerCase().contains('tiket') || title.toLowerCase().contains('pembayaran') || title.toLowerCase().contains('reschedule'))) {
        bookingGroups.putIfAbsent(key, () => []).add(n);
      } else {
        standaloneList.add(n);
      }
    }

    final List<ConsolidatedNotification> consolidated = [];

    // Process Grouped Booking Transactions
    bookingGroups.forEach((key, items) {
      // Sort items descending by created_at
      items.sort((a, b) {
        final dtA = DateTime.tryParse((a['created_at'] ?? '').toString()) ?? DateTime.now();
        final dtB = DateTime.tryParse((b['created_at'] ?? '').toString()) ?? DateTime.now();
        return dtB.compareTo(dtA);
      });

      final latest = items.first;
      final titleStr = (latest['title'] ?? 'Update Pemesanan').toString();
      final msgStr = (latest['message'] ?? '').toString();

      String? uuid;
      String? code = key;
      if (latest['data'] is Map) {
        uuid = latest['data']['booking_uuid']?.toString() ?? latest['data']['booking_id']?.toString();
        code = latest['data']['booking_code']?.toString() ?? key;
      }
      uuid ??= latest['reference_id']?.toString();

      // Determine clean consolidated title
      final cleanTitle = items.length > 1
          ? 'Update Pemesanan #${code.toUpperCase()}'
          : titleStr;

      final anyUnread = items.any((i) => i['is_read'] != true && i['is_read'] != 1 && i['is_read'] != '1');

      consolidated.add(ConsolidatedNotification(
        id: (latest['id'] ?? key).toString(),
        bookingCode: code,
        bookingUuid: uuid,
        title: cleanTitle,
        latestMessage: msgStr,
        latestType: latest['type']?.toString(),
        latestCreatedAt: DateTime.tryParse((latest['created_at'] ?? '').toString()) ?? DateTime.now(),
        isRead: !anyUnread,
        updateCount: items.length,
        rawGroupItems: items,
        category: 'booking',
      ));
    });

    // Process Standalone Notifications (Announcements / Broadcasts)
    for (final item in standaloneList) {
      final dt = DateTime.tryParse((item['created_at'] ?? '').toString()) ?? DateTime.now();
      final isRead = item['is_read'] == true || item['is_read'] == 1 || item['is_read'] == '1';
      final titleStr = (item['title'] ?? 'Pengumuman').toString();
      final msgStr = (item['message'] ?? '').toString();

      consolidated.add(ConsolidatedNotification(
        id: (item['id'] ?? dt.millisecondsSinceEpoch).toString(),
        title: titleStr,
        latestMessage: msgStr,
        latestType: item['type']?.toString(),
        latestCreatedAt: dt,
        isRead: isRead,
        updateCount: 1,
        rawGroupItems: [item],
        category: 'announcement',
      ));
    }

    // Sort all consolidated notifications by date descending
    consolidated.sort((a, b) => b.latestCreatedAt.compareTo(a.latestCreatedAt));

    setState(() {
      _consolidatedNotifications = consolidated;
      _isLoading = false;
    });
  }

  Future<void> _markAllRead() async {
    final api = Provider.of<ApiService>(context, listen: false);
    await api.markNotificationsRead();
    _loadNotifications();
  }

  // Visual grouping by Date Header
  Map<String, List<ConsolidatedNotification>> _groupNotificationsByDate(List<ConsolidatedNotification> items) {
    final Map<String, List<ConsolidatedNotification>> grouped = {};
    final now = DateFormatter.toJakarta(DateTime.now());
    final today = DateTime(now.year, now.month, now.day);
    final yesterday = today.subtract(const Duration(days: 1));

    for (final item in items) {
      final jakarta = DateFormatter.toJakarta(item.latestCreatedAt);
      final date = DateTime(jakarta.year, jakarta.month, jakarta.day);
      String key;
      if (date == today) {
        key = 'HARI INI';
      } else if (date == yesterday) {
        key = 'KEMARIN';
      } else {
        key = DateFormat('dd MMMM yyyy', 'id_ID').format(date).toUpperCase();
      }
      grouped.putIfAbsent(key, () => []).add(item);
    }
    return grouped;
  }

  GedeTrekIconGlyph _typeIcon(String? type) {
    switch (type) {
      case 'success':
      case 'payment_confirmed':
      case 'check_in_completed':
        return GedeTrekIconGlyph.check;
      case 'danger':
      case 'payment_rejected':
        return GedeTrekIconGlyph.cancel;
      case 'warning':
      case 'reschedule_requested':
        return GedeTrekIconGlyph.error;
      default:
        return GedeTrekIconGlyph.info;
    }
  }

  Color _typeColor(String? type) {
    switch (type) {
      case 'success':
      case 'payment_confirmed':
      case 'check_in_completed':
        return GedeTrekColors.primary;
      case 'danger':
      case 'payment_rejected':
        return GedeTrekColors.error;
      case 'warning':
      case 'reschedule_requested':
        return const Color(0xFFB45309);
      default:
        return GedeTrekColors.secondary;
    }
  }

  List<ConsolidatedNotification> _getFilteredNotifications() {
    if (_selectedCategory == 'Pemesanan') {
      return _consolidatedNotifications.where((n) => n.category == 'booking').toList();
    } else if (_selectedCategory == 'Pengumuman') {
      return _consolidatedNotifications.where((n) => n.category == 'announcement').toList();
    }
    return _consolidatedNotifications;
  }

  @override
  Widget build(BuildContext context) {
    final filtered = _getFilteredNotifications();
    final groupedDateMap = _groupNotificationsByDate(filtered);
    final hasUnread = _consolidatedNotifications.any((n) => !n.isRead);

    return Scaffold(
      backgroundColor: GedeTrekColors.background,
      appBar: GedeAppBar(
        title: 'Notifikasi',
        actions: [
          if (hasUnread)
            IconButton(
              icon: const GedeTrekIcon(GedeTrekIconGlyph.checkAll, size: 24, color: GedeTrekColors.primary),
              onPressed: _markAllRead,
              tooltip: 'Tandai semua sudah dibaca',
            ),
        ],
      ),
      body: Column(
        children: [
          // ── Category Filter Chips ──
          Container(
            color: Colors.white,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            child: SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: [
                  _buildCategoryChip('Semua'),
                  const SizedBox(width: 8),
                  _buildCategoryChip('Pemesanan'),
                  const SizedBox(width: 8),
                  _buildCategoryChip('Pengumuman'),
                ],
              ),
            ),
          ),
          Container(color: const Color(0xFFCBD5E1), height: 0.5),

          // ── Notifications Body ──
          Expanded(
            child: _isLoading
                ? _buildShimmerLoading()
                : filtered.isEmpty
                    ? _buildEmptyState()
                    : RefreshIndicator(
                        onRefresh: _loadNotifications,
                        color: GedeTrekColors.primary,
                        child: ListView.builder(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                          itemCount: groupedDateMap.length,
                          itemBuilder: (context, dateIndex) {
                            final dateKey = groupedDateMap.keys.elementAt(dateIndex);
                            final itemsInDate = groupedDateMap[dateKey]!;

                            return Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                // Date Section Header (Visual Grouping)
                                _buildDateHeader(dateKey),
                                const SizedBox(height: 8),

                                // Notification Items inside this date section
                                ...itemsInDate.map((n) => _buildNotificationCard(n)),
                                const SizedBox(height: 12),
                              ],
                            );
                          },
                        ),
                      ),
          ),
        ],
      ),
    );
  }

  Widget _buildCategoryChip(String label) {
    final isSelected = _selectedCategory == label;
    return GestureDetector(
      onTap: () {
        setState(() {
          _selectedCategory = label;
        });
      },
      child: AnimatedContainer(
        duration: const Duration(milliseconds: 200),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        decoration: BoxDecoration(
          color: isSelected ? GedeTrekColors.primary : const Color(0xFFF1F5F9),
          borderRadius: BorderRadius.circular(8),
          border: Border.all(
            color: isSelected ? GedeTrekColors.primary : const Color(0xFFE2E8F0),
          ),
        ),
        child: Text(
          label,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11.5,
            fontWeight: isSelected ? FontWeight.w900 : FontWeight.w600,
            color: isSelected ? Colors.white : const Color(0xFF475569),
          ),
        ),
      ),
    );
  }

  Widget _buildDateHeader(String dateLabel) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
      decoration: BoxDecoration(
        color: const Color(0xFFF1F5F9),
        borderRadius: BorderRadius.circular(8),
        border: Border.all(color: const Color(0xFFE2E8F0)),
      ),
      child: Text(
        dateLabel,
        style: GoogleFonts.hankenGrotesk(
          fontSize: 10,
          fontWeight: FontWeight.w900,
          color: const Color(0xFF334155),
          letterSpacing: 0.8,
        ),
      ),
    );
  }

  Widget _buildNotificationCard(ConsolidatedNotification n) {
    final timeStr = DateFormatter.formatJakartaTime(n.latestCreatedAt);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: n.isRead ? Colors.white : const Color(0xFFF0FDF4), // Soft green tint for unread
        borderRadius: BorderRadius.circular(8),
        border: Border.all(
          color: n.isRead ? const Color(0xFFE2E8F0) : GedeTrekColors.primary.withValues(alpha: 0.25),
          width: n.isRead ? 1.0 : 1.5,
        ),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.02),
            blurRadius: 8,
            offset: const Offset(0, 2),
          ),
        ],
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(8),
          onTap: () async {
            final api = Provider.of<ApiService>(context, listen: false);

            // Mark all items in group as read (fire and forget)
            for (final raw in n.rawGroupItems) {
              final rawId = raw['id'];
              if (rawId != null) {
                final idNum = rawId is int ? rawId : int.tryParse(rawId.toString()) ?? 0;
                if (idNum > 0) {
                  api.markNotificationRead(idNum).catchError((_) => <String, dynamic>{});
                }
              }
            }

            if (!mounted) return;

            // If booking transaction notification, navigate directly to BookingDetailScreen
            if (n.category == 'booking' && n.bookingUuid != null && n.bookingUuid!.isNotEmpty) {
              Navigator.push(
                context,
                MaterialPageRoute(
                  builder: (_) => BookingDetailScreen(uuid: n.bookingUuid!),
                ),
              );
            } else {
              _showNotificationHistoryModal(n);
            }
          },
          child: Padding(
            padding: const EdgeInsets.all(14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                // Clean Standalone Category Icon without container box
                Padding(
                  padding: const EdgeInsets.only(top: 2, right: 4),
                  child: GedeTrekIcon(
                    _typeIcon(n.latestType),
                    color: _typeColor(n.latestType),
                    size: 24,
                  ),
                ),
                const SizedBox(width: 10),

                // Main Text Details (Multi-line without pend... truncation!)
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Expanded(
                            child: Text(
                              n.title,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 14,
                                fontWeight: n.isRead ? FontWeight.w700 : FontWeight.w900,
                                color: const Color(0xFF0F172A),
                                height: 1.3,
                              ),
                              maxLines: 3, // Multi-line text for titles
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          const SizedBox(width: 8),
                          Text(
                            timeStr,
                            style: GoogleFonts.hankenGrotesk(
                              fontSize: 10.5,
                              fontWeight: FontWeight.w600,
                              color: const Color(0xFF64748B),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 6),

                      // Full multi-line notification message body without pend... truncation
                      Text(
                        n.latestMessage,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w500,
                          color: const Color(0xFF475569),
                          height: 1.4,
                        ),
                        maxLines: 5, // Multi-line text allowing complete sentence visibility
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 8),

                      // Consolidation Badge / Action Indicator
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          if (n.updateCount > 1)
                            Container(
                              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                              decoration: BoxDecoration(
                                color: const Color(0xFFE6F0EC),
                                borderRadius: BorderRadius.circular(8),
                                border: Border.all(color: const Color(0xFFA7F3D0)),
                              ),
                              child: Text(
                                '${n.updateCount} Pembaharuan Status',
                                style: GoogleFonts.hankenGrotesk(
                                  fontSize: 9.5,
                                  fontWeight: FontWeight.w800,
                                  color: const Color(0xFF047857),
                                ),
                              ),
                            )
                          else if (n.category == 'booking')
                            Text(
                              'Lihat Detail Booking >',
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 10.5,
                                fontWeight: FontWeight.w800,
                                color: const Color(0xFF0D9488),
                              ),
                            )
                          else
                            const SizedBox.shrink(),

                          if (!n.isRead)
                            Container(
                              width: 8,
                              height: 8,
                              decoration: const BoxDecoration(
                                color: Color(0xFF059669),
                                shape: BoxShape.circle,
                              ),
                            ),
                        ],
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildEmptyState() {
    return AppEmptyStateWidget(
      icon: GedeTrekIconGlyph.notification,
      title: 'Kosong Sekali di Sini',
      message: 'Belum ada pemberitahuan baru. Ayo mulai petualanganmu dan pesan tiket pendakian sekarang!',
      iconColor: GedeTrekColors.primary,
      iconBgColor: GedeTrekColors.primaryContainer,
      action: ElevatedButton(
        onPressed: () {
          Navigator.of(context).pushNamedAndRemoveUntil('/main', (route) => false);
        },
        style: ElevatedButton.styleFrom(
          backgroundColor: GedeTrekColors.primary,
          foregroundColor: Colors.white,
          elevation: 0,
          padding: const EdgeInsets.symmetric(horizontal: 24, vertical: 12),
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(100)),
        ),
        child: Text(
          'Jelajahi Jalur',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800),
        ),
      ),
    );
  }

  void _showNotificationHistoryModal(ConsolidatedNotification n) {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.transparent,
      builder: (ctx) => Container(
        constraints: BoxConstraints(
          maxHeight: MediaQuery.of(ctx).size.height * 0.7,
        ),
        padding: const EdgeInsets.all(20),
        decoration: const BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.vertical(top: Radius.circular(16)),
        ),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                width: 40,
                height: 4,
                decoration: BoxDecoration(
                  color: const Color(0xFFE2E8F0),
                  borderRadius: BorderRadius.circular(8),
                ),
              ),
            ),
            const SizedBox(height: 16),

            Row(
              children: [
                Padding(
                  padding: const EdgeInsets.only(right: 6),
                  child: GedeTrekIcon(_typeIcon(n.latestType), color: _typeColor(n.latestType), size: 22),
                ),
                const SizedBox(width: 8),
                Expanded(
                  child: Text(
                    n.title,
                    style: GoogleFonts.hankenGrotesk(
                      fontSize: 16,
                      fontWeight: FontWeight.w900,
                      color: const Color(0xFF0F172A),
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 16),
            const Divider(color: Color(0xFFF1F5F9)),
            const SizedBox(height: 8),

            Expanded(
              child: ListView.builder(
                shrinkWrap: true,
                itemCount: n.rawGroupItems.length,
                itemBuilder: (context, idx) {
                  final item = n.rawGroupItems[idx];
                  final itemTitle = (item['title'] ?? '').toString();
                  final itemMsg = (item['message'] ?? '').toString();
                  final itemDt = DateTime.tryParse((item['created_at'] ?? '').toString()) ?? n.latestCreatedAt;

                  return Container(
                    margin: const EdgeInsets.only(bottom: 12),
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF8FAFC),
                      borderRadius: BorderRadius.circular(8),
                      border: Border.all(color: const Color(0xFFE2E8F0)),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Row(
                          mainAxisAlignment: MainAxisAlignment.spaceBetween,
                          children: [
                            Text(
                              itemTitle,
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 13,
                                fontWeight: FontWeight.w800,
                                color: const Color(0xFF0F172A),
                              ),
                            ),
                            Text(
                              DateFormatter.formatJakartaTime(itemDt),
                              style: GoogleFonts.hankenGrotesk(
                                fontSize: 10,
                                color: const Color(0xFF64748B),
                              ),
                            ),
                          ],
                        ),
                        const SizedBox(height: 4),
                        Text(
                          itemMsg,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 12,
                            color: const Color(0xFF475569),
                            height: 1.4,
                          ),
                        ),
                      ],
                    ),
                  );
                },
              ),
            ),
            const SizedBox(height: 16),

            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: () {
                  Navigator.pop(ctx);
                  if (n.category == 'booking' && n.bookingUuid != null && n.bookingUuid!.isNotEmpty) {
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (_) => BookingDetailScreen(uuid: n.bookingUuid!),
                      ),
                    );
                  }
                },
                style: ElevatedButton.styleFrom(
                  backgroundColor: GedeTrekColors.primary,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
                ),
                child: Text(
                  n.category == 'booking' ? 'Buka Detail Booking' : 'Tutup',
                  style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 13),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildShimmerLoading() {
    return ListView.builder(
      padding: const EdgeInsets.all(16),
      itemCount: 5,
      physics: const NeverScrollableScrollPhysics(),
      itemBuilder: (context, index) {
        return Container(
          margin: const EdgeInsets.only(bottom: 12),
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(8),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
                blurRadius: 8,
              ),
            ],
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const FadeLoadingSkeleton(
                width: 40,
                height: 40,
                borderRadius: BorderRadius.all(Radius.circular(20)),
              ),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const FadeLoadingSkeleton(
                      width: 140,
                      height: 14,
                      borderRadius: BorderRadius.all(Radius.circular(4)),
                    ),
                    const SizedBox(height: 8),
                    const FadeLoadingSkeleton(
                      width: double.infinity,
                      height: 12,
                      borderRadius: BorderRadius.all(Radius.circular(4)),
                    ),
                    const SizedBox(height: 6),
                    const FadeLoadingSkeleton(
                      width: 180,
                      height: 12,
                      borderRadius: BorderRadius.all(Radius.circular(4)),
                    ),
                  ],
                ),
              ),
            ],
          ),
        );
      },
    );
  }
}

class FadeLoadingSkeleton extends StatefulWidget {
  final double width;
  final double height;
  final BorderRadius? borderRadius;

  const FadeLoadingSkeleton({
    super.key,
    required this.width,
    required this.height,
    this.borderRadius,
  });

  @override
  State<FadeLoadingSkeleton> createState() => _FadeLoadingSkeletonState();
}

class _FadeLoadingSkeletonState extends State<FadeLoadingSkeleton>
    with SingleTickerProviderStateMixin {
  late AnimationController _controller;
  late Animation<double> _animation;

  @override
  void initState() {
    super.initState();
    _controller = AnimationController(
      vsync: this,
      duration: const Duration(milliseconds: 1000),
    )..repeat(reverse: true);
    _animation = Tween<double>(begin: 0.3, end: 0.8).animate(_controller);
  }

  @override
  void dispose() {
    _controller.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return FadeTransition(
      opacity: _animation,
      child: Container(
        width: widget.width,
        height: widget.height,
        decoration: BoxDecoration(
          color: GedeTrekColors.surfaceContainerLow,
          borderRadius: widget.borderRadius ?? BorderRadius.circular(8),
        ),
      ),
    );
  }
}
