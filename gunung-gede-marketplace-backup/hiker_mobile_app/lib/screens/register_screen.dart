import 'package:flutter/material.dart';
import 'package:flutter/gestures.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/theme/app_typography.dart';
import '../core/theme/app_spacing.dart';
import '../core/widgets/app_text_field.dart';
import '../core/widgets/app_button.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';
import 'login_screen.dart';
import 'verify_phone_screen.dart';
import 'privacy_policy_screen.dart';

class RegisterScreen extends StatefulWidget {
  const RegisterScreen({super.key});

  @override
  State<RegisterScreen> createState() => _RegisterScreenState();
}

class _RegisterScreenState extends State<RegisterScreen> {
  final _formKey = GlobalKey<FormState>();
  bool _agreeToTerms = false;
  bool _isSubmitting = false;

  final _nameController = TextEditingController();
  final _emailController = TextEditingController();
  final _phoneController = TextEditingController();
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  final _referralCodeController = TextEditingController();

  @override
  void dispose() {
    _nameController.dispose();
    _emailController.dispose();
    _phoneController.dispose();
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    _referralCodeController.dispose();
    super.dispose();
  }

  Future<void> _handleRegister() async {
    if (!_formKey.currentState!.validate()) return;

    if (!_agreeToTerms) {
      MountainSnackbar.error(
        context,
        'Anda harus menyetujui Syarat & Ketentuan',
      );
      return;
    }

    setState(() => _isSubmitting = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.register(
      name: _nameController.text.trim(),
      email: _emailController.text.trim(),
      phone: _phoneController.text.trim(),
      password: _passwordController.text,
      passwordConfirmation: _confirmPasswordController.text,
      referralCode: _referralCodeController.text.trim(),
    );

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    _passwordController.clear();
    _confirmPasswordController.clear();

    if (result['success'] == true) {
      if (result['requires_otp'] == true) {
        final email = result['email'] as String?;
        if (email != null) {
          Navigator.pushReplacement(
            context,
            MaterialPageRoute(builder: (_) => VerifyPhoneScreen(email: email)),
          );
        } else {
          MountainSnackbar.error(context, 'Terjadi kesalahan. Silakan coba lagi.');
        }
        return;
      }

      showDialog(
        context: context,
        builder: (ctx) => AlertDialog(
          shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
          title: const Row(
            children: [
              Icon(Icons.check_circle, color: Colors.green, size: 28),
              SizedBox(width: 8),
              Text('Registrasi Berhasil', style: TextStyle(fontSize: 16, fontWeight: FontWeight.bold)),
            ],
          ),
          content: Text(result['message'] ?? 'Silakan masuk dengan akun baru kamu.'),
          actions: [
            TextButton(
              onPressed: () {
                Navigator.of(ctx).pop();
                Navigator.pushReplacement(
                  context,
                  MaterialPageRoute(builder: (_) => const LoginScreen()),
                );
              },
              child: const Text('OK, Masuk', style: TextStyle(fontWeight: FontWeight.bold)),
            ),
          ],
        ),
      );
    } else {
      MountainSnackbar.error(
        context,
        result['message'] ?? 'Registrasi gagal',
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF012D1D),
      body: Stack(
        children: [
          Positioned.fill(
            child: Image.asset(
              'assets/backgrounds/gede_bg.png',
              fit: BoxFit.cover,
            ),
          ),
          Positioned.fill(
            child: Container(
              decoration: BoxDecoration(
                gradient: LinearGradient(
                  begin: Alignment.topCenter,
                  end: Alignment.bottomCenter,
                  colors: [
                    Colors.black.withValues(alpha: 0.3),
                    Colors.black.withValues(alpha: 0.75),
                  ],
                ),
              ),
            ),
          ),
          // Top-right Privacy Policy Icon Button
          Positioned(
            top: 12,
            right: 16,
            child: SafeArea(
              child: InkWell(
                onTap: () {
                  Navigator.push(
                    context,
                    MaterialPageRoute(builder: (_) => const PrivacyPolicyScreen()),
                  );
                },
                borderRadius: BorderRadius.circular(100),
                child: Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.18),
                    borderRadius: BorderRadius.circular(100),
                    border: Border.all(color: Colors.white.withValues(alpha: 0.3)),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(Icons.shield_outlined, color: Colors.white, size: 14),
                      const SizedBox(width: 4),
                      Text(
                        'Kebijakan Privasi',
                        style: GoogleFonts.hankenGrotesk(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ),
          ),
          SafeArea(
            child: Center(
              child: SingleChildScrollView(
                padding: EdgeInsets.only(
                  left: AppSpacing.screenHorizontal,
                  right: AppSpacing.screenHorizontal,
                  top: AppSpacing.screenVertical,
                  bottom: MediaQuery.of(context).viewInsets.bottom + AppSpacing.screenVertical,
                ),
                child: Column(
                  mainAxisAlignment: MainAxisAlignment.center,
                  children: [
                    Container(
                      padding: const EdgeInsets.all(AppSpacing.cardPaddingMobile),
                      decoration: BoxDecoration(
                        color: Colors.white,
                        borderRadius: BorderRadius.circular(AppRadius.card),
                        boxShadow: [
                          BoxShadow(
                            color: Colors.black.withValues(alpha: 0.1),
                            blurRadius: 16,
                            offset: const Offset(0, 4),
                          ),
                        ],
                      ),
                      child: Form(
                        key: _formKey,
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            // Logo & Title
                            Center(
                              child: Column(
                                children: [
                                  Text(
                                    'Gede Booking',
                                    textAlign: TextAlign.center,
                                    style: AppTypography.displaySmall.copyWith(
                                      color: GedeTrekColors.primary,
                                    ),
                                  ),
                                  const SizedBox(height: AppSpacing.xs),
                                  Text(
                                    'www.gedebooking.com',
                                    textAlign: TextAlign.center,
                                    style: AppTypography.captionMedium.copyWith(
                                      color: GedeTrekColors.onSurfaceVariant,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            const SizedBox(height: AppSpacing.xl2),

                            // Nama Lengkap
                            AppTextField(
                              controller: _nameController,
                              label: 'Nama Lengkap',
                              hintText: 'Nama Lengkap',
                              prefixIcon: Icons.person_outline,
                              textInputAction: TextInputAction.next,
                              validator: (val) => val == null || val.isEmpty ? 'Nama harus diisi' : null,
                            ),
                            const SizedBox(height: AppSpacing.formFieldGap),

                            // Email
                            AppEmailField(
                              controller: _emailController,
                              label: 'Email',
                              textInputAction: TextInputAction.next,
                              validator: (val) => val == null || !val.contains('@') ? 'Email tidak valid' : null,
                            ),
                            const SizedBox(height: AppSpacing.formFieldGap),

                            // Nomor Telepon
                            AppPhoneField(
                              controller: _phoneController,
                              label: 'Nomor WhatsApp',
                              textInputAction: TextInputAction.next,
                              validator: (val) => val == null || val.length < 9 ? 'Nomor telepon tidak valid' : null,
                            ),
                            const SizedBox(height: AppSpacing.formFieldGap),

                            // Password
                            AppPasswordField(
                              controller: _passwordController,
                              label: 'Kata Sandi',
                              hintText: 'Minimal 8 karakter',
                              textInputAction: TextInputAction.next,
                              validator: (val) => val == null || val.length < 8 
                                  ? 'Kata sandi minimal 8 karakter' 
                                  : null,
                            ),
                            const SizedBox(height: AppSpacing.formFieldGap),

                            // Konfirmasi Password
                            AppPasswordField(
                              controller: _confirmPasswordController,
                              label: 'Konfirmasi Kata Sandi',
                              hintText: 'Ulangi kata sandi',
                              textInputAction: TextInputAction.next,
                              validator: (val) {
                                if (val == null || val.isEmpty) return 'Konfirmasi kata sandi harus diisi';
                                if (val != _passwordController.text) return 'Kata sandi tidak cocok';
                                return null;
                              },
                            ),
                            const SizedBox(height: AppSpacing.formFieldGap),

                            // Kode Referral (Opsional)
                            AppTextField(
                              controller: _referralCodeController,
                              label: 'Kode Referral (Opsional)',
                              hintText: 'Contoh: GEDE-XYZ12',
                              prefixIcon: Icons.card_giftcard_rounded,
                              textInputAction: TextInputAction.done,
                            ),
                            const SizedBox(height: AppSpacing.lg),

                            // Terms & Conditions Checkbox
                            Row(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                SizedBox(
                                  width: AppSizes.minTouchTarget,
                                  height: AppSizes.minTouchTarget,
                                  child: Center(
                                    child: SizedBox(
                                      width: 24,
                                      height: 24,
                                      child: Checkbox(
                                        value: _agreeToTerms,
                                        activeColor: GedeTrekColors.primary,
                                        onChanged: (val) {
                                          setState(() {
                                            _agreeToTerms = val ?? false;
                                          });
                                        },
                                      ),
                                    ),
                                  ),
                                ),
                                const SizedBox(width: AppSpacing.xs),
                                Expanded(
                                  child: Padding(
                                    padding: const EdgeInsets.only(top: 12),
                                    child: RichText(
                                      text: TextSpan(
                                        style: AppTypography.captionMedium.copyWith(
                                          color: GedeTrekColors.onSurfaceVariant,
                                          height: 1.4,
                                        ),
                                        children: [
                                          const TextSpan(text: 'Saya menyetujui '),
                                          TextSpan(
                                            text: 'Syarat & Ketentuan',
                                            style: TextStyle(
                                              color: GedeTrekColors.secondary,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                          const TextSpan(text: ' serta '),
                                          TextSpan(
                                            text: 'Kebijakan Privasi',
                                            style: TextStyle(
                                              color: GedeTrekColors.secondary,
                                              fontWeight: FontWeight.w700,
                                              decoration: TextDecoration.underline,
                                            ),
                                            recognizer: TapGestureRecognizer()
                                              ..onTap = () {
                                                Navigator.push(
                                                  context,
                                                  MaterialPageRoute(
                                                    builder: (_) => const PrivacyPolicyScreen(),
                                                  ),
                                                );
                                              },
                                          ),
                                          const TextSpan(text: ' Gede Booking.'),
                                        ],
                                      ),
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.xl2),

                            // Register Button
                            AppPrimaryButton(
                              text: 'Daftar Sekarang',
                              icon: Icons.arrow_forward,
                              onPressed: _handleRegister,
                              isLoading: _isSubmitting,
                            ),

                            const SizedBox(height: AppSpacing.xl),
                            const Divider(color: Color(0x20000000)),
                            const SizedBox(height: AppSpacing.md),

                            // Login Link
                            Center(
                              child: Row(
                                mainAxisAlignment: MainAxisAlignment.center,
                                children: [
                                  Text(
                                    'Sudah punya akun? ',
                                    style: AppTypography.bodySmall.copyWith(
                                      color: GedeTrekColors.onSurfaceVariant,
                                    ),
                                  ),
                                  AppTextButton(
                                    text: 'Masuk di sini',
                                    onPressed: () {
                                      Navigator.pushReplacement(
                                        context,
                                        MaterialPageRoute(builder: (_) => const LoginScreen()),
                                      );
                                    },
                                  ),
                                ],
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    const SizedBox(height: AppSpacing.xl2),
                    Text(
                      'www.gedebooking.com',
                      textAlign: TextAlign.center,
                      style: AppTypography.labelSmall.copyWith(
                        color: Colors.white.withValues(alpha: 0.8),
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
}
