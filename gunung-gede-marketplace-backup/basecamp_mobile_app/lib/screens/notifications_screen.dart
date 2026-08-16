import 'package:flutter/material.dart';
import '../core/theme/app_styles.dart';

import 'package:provider/provider.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:intl/intl.dart';
import '../services/api_service.dart';
import '../services/notification_formatter.dart';
import '../core/theme/app_colors.dart';
import 'booking_detail_screen.dart';
import 'reschedule_requests_screen.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  bool _isMarking = false;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      Provider.of<ApiService>(context, listen: false).fetchNotifications();
    });
  }

  List<Map<String, dynamic>> _consolidateNotifications(List<dynamic> rawNotifications) {
    if (rawNotifications.isEmpty) return [];
    final List<Map<String, dynamic>> consolidated = [];
    final Map<String, List<Map<String, dynamic>>> refGroups = {};

    for (var item in rawNotifications) {
      final mapItem = Map<String, dynamic>.from(item as Map);
      final refType = mapItem['reference_type']?.toString();
      final refId = mapItem['reference_id']?.toString();
      if (refType == 'booking' && refId != null && refId.isNotEmpty) {
        refGroups.putIfAbsent(refId, () => []).add(mapItem);
      } else {
        consolidated.add(mapItem);
      }
    }

    refGroups.forEach((refId, items) {
      if (items.length == 1) {
        consolidated.add(items.first);
      } else {
        items.sort((a, b) {
          final da = DateTime.tryParse(a['created_at']?.toString() ?? '') ?? DateTime.now();
          final db = DateTime.tryParse(b['created_at']?.toString() ?? '') ?? DateTime.now();
          return db.compareTo(da);
        });
        final latest = items.first;
        final hasUnread = items.any((i) => i['is_read'] != true);
        final consolidatedItem = Map<String, dynamic>.from(latest);
        consolidatedItem['is_read'] = !hasUnread;
        consolidatedItem['is_consolidated'] = true;
        consolidatedItem['consolidated_count'] = items.length;
        consolidated.add(consolidatedItem);
      }
    });

    consolidated.sort((a, b) {
      final da = DateTime.tryParse(a['created_at']?.toString() ?? '') ?? DateTime.now();
      final db = DateTime.tryParse(b['created_at']?.toString() ?? '') ?? DateTime.now();
      return db.compareTo(da);
    });
    return consolidated;
  }

  Map<String, List<Map<String, dynamic>>> _groupNotificationsByTime(List<Map<String, dynamic>> items) {
    final Map<String, List<Map<String, dynamic>>> grouped = {
      'HARI INI': [],
      'KEMARIN': [],
      'LEBIH LAMA': [],
    };
    final now = DateTime.now();
    final today = DateTime(now.year, now.month, now.day);
    final yesterday = today.subtract(const Duration(days: 1));

    for (var item in items) {
      final rawDate = item['created_at']?.toString();
      if (rawDate != null) {
        try {
          final d = DateTime.parse(rawDate);
          final itemDate = DateTime(d.year, d.month, d.day);
          if (itemDate.isAtSameMomentAs(today)) { grouped['HARI INI']!.add(item); }
          else if (itemDate.isAtSameMomentAs(yesterday)) { grouped['KEMARIN']!.add(item); }
          else { grouped['LEBIH LAMA']!.add(item); }
          continue;
        } catch (_) {}
      }
      grouped['LEBIH LAMA']!.add(item);
    }
    grouped.removeWhere((key, value) => value.isEmpty);
    return grouped;
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final consolidated = _consolidateNotifications(api.notifications);
    final groupedTime = _groupNotificationsByTime(consolidated);

    return Scaffold(
      backgroundColor: AppColors.scaffoldLight,
      appBar: AppBar(
        title: Text(
          'Notifikasi',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18),
        ),
        centerTitle: true,
        backgroundColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0,
        actions: [
          if (api.unreadNotificationsCount > 0)
            IconButton(
              icon: _isMarking
                  ? const SizedBox(width: 16, height: 16, child: CircularProgressIndicator(strokeWidth: 2))
                  : const Icon(Icons.done_all_rounded, color: AppColors.forestGreen),
              onPressed: () async {
                setState(() => _isMarking = true);
                await api.markNotificationsAsRead();
                if (mounted) setState(() => _isMarking = false);
              },
            ),
        ],
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: const Color(0xFFF1F5F9), height: 1.0),
        ),
      ),
      body: RefreshIndicator(
        onRefresh: () => api.fetchNotifications(),
        color: AppColors.forestGreen,
        child: consolidated.isEmpty
            ? _buildEmptyState()
            : ListView.builder(
                padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                itemCount: groupedTime.length,
                itemBuilder: (context, sectionIndex) {
                  final groupKey = groupedTime.keys.elementAt(sectionIndex);
                  final groupItems = groupedTime[groupKey]!;
                  return Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Padding(
                        padding: const EdgeInsets.fromLTRB(8, 16, 8, 12),
                        child: Text(
                          groupKey,
                          style: GoogleFonts.hankenGrotesk(
                            fontSize: 11,
                            fontWeight: FontWeight.w900,
                            color: AppColors.forestGreen,
                            letterSpacing: 1.0,
                          ),
                        ),
                      ),
                      ...groupItems.map((n) => _buildNotificationCard(context, api, n)),
                    ],
                  );
                },
              ),
      ),
    );
  }

  Widget _buildNotificationCard(BuildContext context, ApiService api, Map<String, dynamic> n) {
    final isRead = n['is_read'] == true;
    final isConsolidated = n['is_consolidated'] == true;
    final display = NotificationFormatter.formatForRole(title: n['title'], message: n['message']);

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        boxShadow: AppStyles.defaultShadow,
      ),
      child: Material(
        color: Colors.transparent,
        child: InkWell(
          borderRadius: BorderRadius.circular(16),
          onTap: () async {
            if (!isRead && n['id'] != null) api.markSingleNotificationAsRead(n['id']).catchError((_) {});
            if (!context.mounted) return;
            
            final title = n['title']?.toString().toLowerCase() ?? '';
            if (title.contains('permintaan reschedule')) {
              Navigator.push(context, MaterialPageRoute(builder: (_) => const RescheduleRequestsScreen()));
              return;
            }

            if (n['reference_type'] == 'booking' && n['reference_id'] != null) {
              Navigator.push(context, MaterialPageRoute(builder: (_) => BookingDetailScreen(booking: {'uuid': n['reference_id'].toString()})));
            }
          },
          child: Padding(
            padding: const EdgeInsets.all(16),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Icon(_getIconData(n['type']), size: 24, color: _getIconColor(n['type'])),
                const SizedBox(width: 16),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Expanded(
                            child: Text(
                              display.title,
                              style: GoogleFonts.hankenGrotesk(
                                fontWeight: isRead ? FontWeight.w700 : FontWeight.w900,
                                fontSize: 14,
                                color: AppColors.charcoal,
                              ),
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                          if (!isRead)
                            Container(width: 8, height: 8, decoration: const BoxDecoration(color: AppColors.success, shape: BoxShape.circle)),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(
                        display.message,
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 12,
                          fontWeight: isRead ? FontWeight.w500 : FontWeight.w600,
                          color: isRead ? AppColors.stoneGray : AppColors.charcoal,
                          height: 1.4,
                        ),
                        maxLines: 3,
                        overflow: TextOverflow.ellipsis,
                      ),
                      const SizedBox(height: 8),
                      Row(
                        mainAxisAlignment: MainAxisAlignment.spaceBetween,
                        children: [
                          Text(
                            _formatTime(n['created_at']),
                            style: TextStyle(fontSize: 10, fontWeight: FontWeight.w600, color: Colors.grey[400]),
                          ),
                          if (isConsolidated)
                            Text(
                              '${n['consolidated_count']} update',
                              style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: AppColors.forestGreen),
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
    return Center(
      child: Column(
        mainAxisAlignment: MainAxisAlignment.center,
        children: [
          Icon(Icons.notifications_none_rounded, size: 64, color: Colors.grey[300]),
          const SizedBox(height: 16),
          Text(
            'Tidak Ada Notifikasi',
            style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w900, fontSize: 16, color: AppColors.charcoal),
          ),
          const SizedBox(height: 4),
          Text(
            'Seluruh pemberitahuan operasional akan muncul di sini.',
            style: TextStyle(fontSize: 12, color: AppColors.stoneGray),
          ),
        ],
      ),
    );
  }

  IconData _getIconData(dynamic type) {
    switch (type) {
      case 'booking_created': return Icons.shopping_bag_outlined;
      case 'payment_uploaded':
      case 'payment_confirmed': return Icons.verified_user_outlined;
      case 'payment_rejected': return Icons.error_outline_rounded;
      case 'booking_rescheduled':
      case 'reschedule_requested': return Icons.published_with_changes_rounded;
      case 'check_in_completed': return Icons.hiking_rounded;
      case 'broadcast':
      case 'announcement': return Icons.campaign_outlined;
      default: return Icons.notifications_none_rounded;
    }
  }

  Color _getIconColor(dynamic type) {
    switch (type) {
      case 'payment_rejected': return AppColors.error;
      case 'booking_rescheduled':
      case 'reschedule_requested': return Colors.orange;
      default: return AppColors.forestGreen;
    }
  }

  String _formatTime(dynamic dateStr) {
    if (dateStr == null) return '';
    try {
      final date = DateTime.parse(dateStr.toString());
      final diff = DateTime.now().difference(date);
      if (diff.inMinutes < 1) return 'Baru saja';
      if (diff.inMinutes < 60) return '${diff.inMinutes}m lalu';
      if (diff.inHours < 24) return '${diff.inHours}j lalu';
      return DateFormat('dd MMM, HH:mm').format(date);
    } catch (_) { return dateStr.toString(); }
  }
}
