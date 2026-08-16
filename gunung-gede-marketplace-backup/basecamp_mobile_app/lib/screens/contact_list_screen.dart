import 'package:flutter/material.dart';
import 'package:provider/provider.dart';
import 'package:url_launcher/url_launcher.dart';
import 'package:google_fonts/google_fonts.dart';
import '../services/api_service.dart';

class ContactListScreen extends StatelessWidget {
  const ContactListScreen({super.key});

  Future<void> _launchWhatsApp(BuildContext context, String? waNumber) async {
    if (waNumber == null || waNumber.trim().isEmpty) return;
    
    String cleanNumber = waNumber.replaceAll(RegExp(r'\D'), '');
    if (cleanNumber.startsWith('0')) {
      cleanNumber = '62${cleanNumber.substring(1)}';
    }
    
    final Uri waUri = Uri.parse('https://wa.me/$cleanNumber');
    try {
      if (await canLaunchUrl(waUri)) {
        await launchUrl(waUri, mode: LaunchMode.externalApplication);
      } else {
        if (context.mounted) {
          ScaffoldMessenger.of(context).showSnackBar(
            SnackBar(content: Text('Tidak dapat membuka WhatsApp ($cleanNumber)')),
          );
        }
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal membuka WhatsApp: $e')),
        );
      }
    }
  }

  Future<void> _launchPhone(BuildContext context, String? phone) async {
    if (phone == null || phone.trim().isEmpty) return;
    final cleanPhone = phone.replaceAll(RegExp(r'\D'), '');
    final Uri phoneUri = Uri.parse('tel:$cleanPhone');
    try {
      if (await canLaunchUrl(phoneUri)) {
        await launchUrl(phoneUri);
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal membuka telepon: $e')),
        );
      }
    }
  }

  Future<void> _launchEmail(BuildContext context, String? email) async {
    if (email == null || email.trim().isEmpty) return;
    final Uri emailUri = Uri.parse('mailto:$email');
    try {
      if (await canLaunchUrl(emailUri)) {
        await launchUrl(emailUri);
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal membuka email: $e')),
        );
      }
    }
  }

  Future<void> _launchWebsite(BuildContext context, String? url) async {
    if (url == null || url.trim().isEmpty) return;
    String formattedUrl = url.trim();
    if (!formattedUrl.startsWith('http://') && !formattedUrl.startsWith('https://')) {
      formattedUrl = 'https://$formattedUrl';
    }
    final Uri webUri = Uri.parse(formattedUrl);
    try {
      if (await canLaunchUrl(webUri)) {
        await launchUrl(webUri, mode: LaunchMode.externalApplication);
      }
    } catch (e) {
      if (context.mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal membuka website: $e')),
        );
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final api = Provider.of<ApiService>(context);
    final c = api.contacts;

    final phone = c['phone']?.toString();
    final ownerPhone = c['phone_owner']?.toString();
    final whatsapp = c['whatsapp']?.toString() ?? phone; // Fallback to phone if WhatsApp empty
    final email = c['email']?.toString();
    final website = c['website']?.toString();

    return Scaffold(
      backgroundColor: const Color(0xFFF8FAFC),
      appBar: AppBar(
        title: Text(
          'Kontak Basecamp',
          style: GoogleFonts.hankenGrotesk(fontWeight: FontWeight.w800, fontSize: 18, color: Colors.black87),
        ),
        backgroundColor: Colors.white,
        centerTitle: true,
        elevation: 0,
        scrolledUnderElevation: 0,
        iconTheme: const IconThemeData(color: Colors.black87),
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1.0),
          child: Container(color: const Color(0xFFF1F5F9), height: 1.0),
        ),
      ),
      body: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          _buildSection('KONTAK UTAMA & KOMUNIKASI', [
            _contactTile(
              context,
              icon: Icons.chat,
              iconColor: const Color(0xFF25D366),
              label: 'WhatsApp Basecamp',
              value: whatsapp,
              badgeText: 'Bisa Diklik',
              onTap: () => _launchWhatsApp(context, whatsapp),
            ),
            _contactTile(
              context,
              icon: Icons.phone,
              iconColor: const Color(0xFF012D1D),
              label: 'Telepon Basecamp',
              value: phone,
              onTap: () => _launchPhone(context, phone),
            ),
            _contactTile(
              context,
              icon: Icons.person,
              iconColor: const Color(0xFF3B82F6),
              label: 'Telepon Pemilik',
              value: ownerPhone,
              onTap: () => _launchPhone(context, ownerPhone),
            ),
            _contactTile(
              context,
              icon: Icons.email,
              iconColor: const Color(0xFF0EA5E9),
              label: 'Email Resmi',
              value: email,
              onTap: () => _launchEmail(context, email),
            ),
            _contactTile(
              context,
              icon: Icons.language,
              iconColor: const Color(0xFF8B5CF6),
              label: 'Website Basecamp',
              value: website,
              onTap: () => _launchWebsite(context, website),
            ),
          ]),
          const SizedBox(height: 24),
          _buildSection('REKENING PEMBAYARAN BANK', [
            _contactTile(
              context,
              icon: Icons.account_balance,
              iconColor: const Color(0xFF0EA5E9),
              label: 'Nama Bank',
              value: c['bank_name']?.toString(),
            ),
            _contactTile(
              context,
              icon: Icons.numbers,
              iconColor: const Color(0xFF0EA5E9),
              label: 'No. Rekening',
              value: c['account_number']?.toString(),
            ),
            _contactTile(
              context,
              icon: Icons.person_outline,
              iconColor: const Color(0xFF0EA5E9),
              label: 'Atas Nama',
              value: c['account_holder']?.toString(),
            ),
          ]),
        ],
      ),
    );
  }

  Widget _buildSection(String title, List<Widget> items) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          title,
          style: GoogleFonts.hankenGrotesk(
            fontSize: 11,
            fontWeight: FontWeight.bold,
            color: const Color(0xFF012D1D),
            letterSpacing: 0.5,
          ),
        ),
        const SizedBox(height: 12),
        Container(
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            boxShadow: [
              BoxShadow(
                color: Colors.black.withValues(alpha: 0.04),
                blurRadius: 8,
                offset: const Offset(0, 3),
              ),
            ],
            border: Border.all(color: Colors.grey.shade100),
          ),
          child: Column(children: items),
        ),
      ],
    );
  }

  Widget _contactTile(
    BuildContext context, {
    required IconData icon,
    required Color iconColor,
    required String label,
    required String? value,
    String? badgeText,
    VoidCallback? onTap,
  }) {
    final hasValue = value != null && value.isNotEmpty;
    final isClickable = hasValue && onTap != null;

    return Material(
      color: Colors.transparent,
      child: InkWell(
        onTap: isClickable ? onTap : null,
        borderRadius: BorderRadius.circular(16),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
          decoration: const BoxDecoration(
            border: Border(
              bottom: BorderSide(
                color: Color(0xFFF1F5F9),
                width: 1.0,
              ),
            ),
          ),
          child: Row(
            children: [
              Icon(icon, color: iconColor, size: 22),
              const SizedBox(width: 14),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          label,
                          style: GoogleFonts.hankenGrotesk(
                            color: const Color(0xFF64748B),
                            fontSize: 11,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        if (badgeText != null && isClickable) ...[
                          const SizedBox(width: 8),
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                            decoration: BoxDecoration(
                              color: iconColor,
                              borderRadius: BorderRadius.circular(100),
                            ),
                            child: Text(
                              badgeText,
                              style: GoogleFonts.hankenGrotesk(
                                color: Colors.white,
                                fontSize: 9,
                                fontWeight: FontWeight.bold,
                              ),
                            ),
                          ),
                        ],
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      hasValue ? value : 'Belum diatur',
                      style: GoogleFonts.hankenGrotesk(
                        color: hasValue ? const Color(0xFF0F172A) : const Color(0xFF94A3B8),
                        fontSize: 13,
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
              if (isClickable)
                Icon(
                  label.contains('WhatsApp') ? Icons.open_in_new : Icons.chevron_right_rounded,
                  size: 16,
                  color: const Color(0xFFCBD5E1),
                ),
            ],
          ),
        ),
      ),
    );
  }
}
