import 'package:flutter/material.dart';
import 'package:google_fonts/google_fonts.dart';
import 'package:google_sign_in/google_sign_in.dart';
import 'package:provider/provider.dart';
import '../core/theme/gede_trek_colors.dart';
import '../core/theme/app_typography.dart';
import '../core/theme/app_spacing.dart';
import '../core/widgets/app_text_field.dart';
import '../core/widgets/app_button.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';
import 'main_navigation_screen.dart';
import 'register_screen.dart';
import 'forgot_password_screen.dart';
import 'privacy_policy_screen.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _formKey = GlobalKey<FormState>();
  bool _isSubmitting = false;

  final _emailController = TextEditingController();
  final _passwordController = TextEditingController();

  @override
  void dispose() {
    _emailController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  Future<void> _handleLogin() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSubmitting = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.login(
      _emailController.text.trim(),
      _passwordController.text,
    );

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    _passwordController.clear();

    if (result['success'] == true) {
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => const MainNavigationScreen()),
        (route) => false,
      );
    } else {
      MountainSnackbar.error(
        context,
        result['message'] ?? 'Login gagal',
      );
    }
  }

  Future<void> _handleGoogleLogin(BuildContext context, ApiService api) async {
    setState(() => _isSubmitting = true);

    // Capture refs before any async gap
    final navigator = Navigator.of(context);
    final overlay = Overlay.of(context);

    try {
      final GoogleSignIn googleSignIn = GoogleSignIn(
        serverClientId: api.googleServerClientId,
        scopes: ['email', 'profile'],
      );

      // Sign out first so account picker always appears
      await googleSignIn.signOut();

      final GoogleSignInAccount? googleUser = await googleSignIn.signIn();

      if (googleUser == null) {
        // User cancelled
        if (mounted) setState(() => _isSubmitting = false);
        return;
      }

      final GoogleSignInAuthentication googleAuth =
          await googleUser.authentication;

      final email = googleUser.email;
      final name = googleUser.displayName ?? email.split('@').first;
      final googleId = googleUser.id;
      final idToken = googleAuth.idToken;

      final result = await api.loginWithGoogle(
        email: email,
        name: name,
        googleId: googleId,
        idToken: idToken,
      );

      if (!mounted) return;
      setState(() => _isSubmitting = false);

      if (result['success'] == true) {
        navigator.pushAndRemoveUntil(
          MaterialPageRoute(builder: (_) => const MainNavigationScreen()),
          (route) => false,
        );
      } else {
        if (overlay.mounted) {
          MountainSnackbar.error(
            overlay.context,
            result['message'] ?? 'Google Login Gagal',
          );
        }
      }
    } catch (e) {
      if (mounted) setState(() => _isSubmitting = false);
      if (overlay.mounted) {
        MountainSnackbar.error(
          overlay.context,
          'Gagal masuk dengan Google. Periksa koneksi internet Anda lalu coba lagi.',
        );
      }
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
                    Colors.black.withValues(alpha: 0.35),
                    Colors.black.withValues(alpha: 0.8),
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
                            // Header
                            Row(
                              children: [
                                Container(
                                  width: 4,
                                  height: 24,
                                  decoration: BoxDecoration(
                                    color: GedeTrekColors.primary,
                                    borderRadius: BorderRadius.circular(2),
                                  ),
                                ),
                                const SizedBox(width: AppSpacing.sm),
                                Text(
                                  'MASUK AKUN',
                                  style: AppTypography.headlineMedium.copyWith(
                                    color: GedeTrekColors.primary,
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.sm),
                            Text(
                              'Silakan masuk untuk melanjutkan pemesanan tiket pendakian.',
                              style: AppTypography.bodySmall.copyWith(
                                color: GedeTrekColors.onSurfaceVariant,
                              ),
                            ),
                            const SizedBox(height: AppSpacing.xl2),

                            // Email Field
                            AppEmailField(
                              controller: _emailController,
                              label: 'Alamat Email',
                              textInputAction: TextInputAction.next,
                              validator: (value) {
                                if (value == null || value.isEmpty) {
                                  return 'Email wajib diisi';
                                }
                                if (!RegExp(r'^[\w-\.]+@([\w-]+\.)+[\w-]{2,4}$').hasMatch(value)) {
                                  return 'Format email tidak valid';
                                }
                                return null;
                              },
                            ),
                            const SizedBox(height: AppSpacing.formFieldGap),

                            // Password Field
                            AppPasswordField(
                              controller: _passwordController,
                              label: 'Kata Sandi',
                              textInputAction: TextInputAction.done,
                              onSubmitted: (_) => _handleLogin(),
                              validator: (value) {
                                if (value == null || value.isEmpty) {
                                  return 'Kata sandi wajib diisi';
                                }
                                return null;
                              },
                            ),
                            
                            // Forgot Password Link
                            Align(
                              alignment: Alignment.centerRight,
                              child: Padding(
                                padding: const EdgeInsets.only(top: AppSpacing.sm),
                                child: AppTextButton(
                                  text: 'Lupa Kata Sandi?',
                                  onPressed: () {
                                    Navigator.push(
                                      context,
                                      MaterialPageRoute(builder: (_) => const ForgotPasswordScreen()),
                                    );
                                  },
                                ),
                              ),
                            ),
                            const SizedBox(height: AppSpacing.lg),

                            // Login Button
                            AppPrimaryButton(
                              text: 'Masuk Sekarang',
                              onPressed: _handleLogin,
                              isLoading: _isSubmitting,
                            ),

                            // OR Divider
                            const SizedBox(height: AppSpacing.lg),
                            Row(
                              children: [
                                const Expanded(child: Divider(color: Color(0xFFE8EAED))),
                                Padding(
                                  padding: const EdgeInsets.symmetric(horizontal: AppSpacing.md),
                                  child: Text(
                                    'atau',
                                    style: AppTypography.labelSmall.copyWith(
                                      color: const Color(0xFF9AA0A6),
                                    ),
                                  ),
                                ),
                                const Expanded(child: Divider(color: Color(0xFFE8EAED))),
                              ],
                            ),
                            const SizedBox(height: AppSpacing.lg),

                            // Google Sign-In Button
                            Consumer<ApiService>(
                              builder: (context, api, _) {
                                return GoogleSignInButton(
                                  onPressed: () => _handleGoogleLogin(context, api),
                                  isLoading: _isSubmitting,
                                );
                              },
                            ),

                            const SizedBox(height: AppSpacing.xl),
                            Row(
                              mainAxisAlignment: MainAxisAlignment.center,
                              children: [
                                Text(
                                  'Belum punya akun? ',
                                  style: AppTypography.bodySmall.copyWith(
                                    color: GedeTrekColors.onSurfaceVariant,
                                  ),
                                ),
                                AppTextButton(
                                  text: 'Daftar Sekarang',
                                  onPressed: () {
                                    Navigator.pushReplacement(
                                      context,
                                      MaterialPageRoute(builder: (_) => const RegisterScreen()),
                                    );
                                  },
                                ),
                              ],
                            ),
                          ],
                        ),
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
