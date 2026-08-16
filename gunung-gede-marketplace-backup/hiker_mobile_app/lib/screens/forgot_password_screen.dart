import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'dart:async';
import '../core/theme/gede_trek_colors.dart';
import '../core/theme/app_typography.dart';
import '../core/theme/app_spacing.dart';
import '../core/widgets/app_text_field.dart';
import '../core/widgets/app_button.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';
import 'login_screen.dart';

class ForgotPasswordScreen extends StatefulWidget {
  const ForgotPasswordScreen({super.key});

  @override
  State<ForgotPasswordScreen> createState() => _ForgotPasswordScreenState();
}

class _ForgotPasswordScreenState extends State<ForgotPasswordScreen> {
  int _currentStep = 0; // 0: Email, 1: OTP, 2: New Password
  
  final _emailController = TextEditingController();
  final List<TextEditingController> _otpControllers = List.generate(6, (_) => TextEditingController());
  final List<FocusNode> _otpFocusNodes = List.generate(6, (_) => FocusNode());
  final _passwordController = TextEditingController();
  final _confirmPasswordController = TextEditingController();
  
  final _formKey = GlobalKey<FormState>();
  
  bool _isSubmitting = false;
  bool _isResending = false;
  int _cooldown = 0;
  Timer? _timer;
  String? _resetToken;

  @override
  void dispose() {
    _emailController.dispose();
    for (var controller in _otpControllers) {
      controller.dispose();
    }
    for (var node in _otpFocusNodes) {
      node.dispose();
    }
    _passwordController.dispose();
    _confirmPasswordController.dispose();
    _timer?.cancel();
    super.dispose();
  }

  String get _otpCode {
    return _otpControllers.map((c) => c.text).join();
  }

  void _startCooldown() {
    _timer?.cancel();
    _timer = Timer.periodic(const Duration(seconds: 1), (timer) {
      if (!mounted) {
        timer.cancel();
        return;
      }
      setState(() {
        if (_cooldown > 0) {
          _cooldown--;
        } else {
          timer.cancel();
        }
      });
    });
  }

  void _onOtpChanged(int index, String value) {
    if (value.isEmpty && index > 0) {
      _otpFocusNodes[index - 1].requestFocus();
    } else if (value.isNotEmpty && index < 5) {
      _otpFocusNodes[index + 1].requestFocus();
    } else if (value.isNotEmpty && index == 5) {
      _otpFocusNodes[index].unfocus();
    }
  }

  Future<void> _handleEmailSubmit() async {
    if (!_formKey.currentState!.validate()) return;

    setState(() => _isSubmitting = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.forgotPassword(email: _emailController.text.trim());

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    if (result['success'] == true) {
      MountainSnackbar.success(context, result['message'] ?? 'Kode OTP telah dikirim');
      setState(() {
        _currentStep = 1;
        _cooldown = 60;
      });
      _startCooldown();
    } else {
      MountainSnackbar.error(context, result['message'] ?? 'Gagal mengirim OTP');
    }
  }

  Future<void> _handleOtpSubmit() async {
    final otp = _otpCode;
    if (otp.length != 6) {
      MountainSnackbar.error(context, 'Kode OTP harus 6 digit');
      return;
    }

    setState(() => _isSubmitting = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.verifyResetOtp(
      email: _emailController.text.trim(),
      otp: otp,
    );

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    if (result['success'] == true) {
      _resetToken = result['reset_token'];
      setState(() => _currentStep = 2);
    } else {
      MountainSnackbar.error(context, result['message'] ?? 'Kode OTP tidak valid');
      for (var controller in _otpControllers) {
        controller.clear();
      }
      _otpFocusNodes[0].requestFocus();
    }
  }

  Future<void> _handlePasswordSubmit() async {
    if (!_formKey.currentState!.validate()) return;
    
    if (_resetToken == null) {
      MountainSnackbar.error(context, 'Token reset tidak valid. Silakan mulai lagi.');
      return;
    }

    setState(() => _isSubmitting = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.resetPassword(
      email: _emailController.text.trim(),
      resetToken: _resetToken!,
      password: _passwordController.text,
      passwordConfirmation: _confirmPasswordController.text,
    );

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    if (result['success'] == true) {
      MountainSnackbar.success(context, result['message'] ?? 'Kata sandi berhasil direset');
      Navigator.pushReplacement(
        context,
        MaterialPageRoute(builder: (_) => const LoginScreen()),
      );
    } else {
      MountainSnackbar.error(context, result['message'] ?? 'Gagal mereset kata sandi');
    }
  }

  Future<void> _handleResendOtp() async {
    setState(() => _isResending = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.resendResetOtp(email: _emailController.text.trim());

    if (!mounted) return;
    setState(() => _isResending = false);

    if (result['success'] == true) {
      MountainSnackbar.success(context, result['message'] ?? 'Kode OTP telah dikirim ulang');
      setState(() => _cooldown = 60);
      _startCooldown();
    } else {
      MountainSnackbar.error(context, result['message'] ?? 'Gagal mengirim ulang OTP');
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF012D1D),
      body: Stack(
        children: [
          Positioned.fill(
            child: Image.asset('assets/backgrounds/gede_bg.png', fit: BoxFit.cover),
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
          SafeArea(
            child: Column(
              children: [
                // Back Button
                Padding(
                  padding: const EdgeInsets.all(AppSpacing.lg),
                  child: Row(
                    children: [
                      AppIconButton(
                        icon: Icons.arrow_back,
                        color: Colors.white,
                        onPressed: () {
                          if (_currentStep > 0) {
                            setState(() => _currentStep--);
                          } else {
                            Navigator.pop(context);
                          }
                        },
                      ),
                      const SizedBox(width: AppSpacing.md),
                      Text(
                        'Lupa Kata Sandi',
                        style: AppTypography.headlineMedium.copyWith(
                          color: Colors.white,
                        ),
                      ),
                    ],
                  ),
                ),
                // Content
                Expanded(
                  child: Center(
                    child: SingleChildScrollView(
                      padding: EdgeInsets.only(
                        left: AppSpacing.screenHorizontal,
                        right: AppSpacing.screenHorizontal,
                        top: AppSpacing.screenVertical,
                        bottom: MediaQuery.of(context).viewInsets.bottom + AppSpacing.screenVertical,
                      ),
                      child: Container(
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
                          child: _currentStep == 0
                              ? _buildEmailStep()
                              : _currentStep == 1
                                  ? _buildOtpStep()
                                  : _buildPasswordStep(),
                        ),
                      ),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildEmailStep() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        // Icon
        Container(
          width: 64,
          height: 64,
          decoration: BoxDecoration(
            color: GedeTrekColors.primary.withValues(alpha: 0.1),
            shape: BoxShape.circle,
          ),
          child: Icon(
            Icons.lock_reset,
            size: 32,
            color: GedeTrekColors.primary,
          ),
        ),
        const SizedBox(height: AppSpacing.lg),

        // Title
        Text(
          'Reset Kata Sandi',
          style: AppTypography.headlineMedium.copyWith(
            color: GedeTrekColors.primary,
          ),
        ),
        const SizedBox(height: AppSpacing.sm),

        // Description
        Text(
          'Masukkan email Anda. Kami akan mengirim kode OTP ke WhatsApp Anda.',
          textAlign: TextAlign.center,
          style: AppTypography.bodySmall.copyWith(
            color: GedeTrekColors.onSurfaceVariant,
          ),
        ),
        const SizedBox(height: AppSpacing.xl2),

        // Email Field
        AppEmailField(
          controller: _emailController,
          label: 'Alamat Email',
          autofocus: true,
          textInputAction: TextInputAction.done,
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
        const SizedBox(height: AppSpacing.xl2),

        // Submit Button
        AppPrimaryButton(
          text: 'Kirim Kode OTP',
          onPressed: _handleEmailSubmit,
          isLoading: _isSubmitting,
        ),
        const SizedBox(height: AppSpacing.lg),

        // Back to Login
        AppTextButton(
          text: 'Kembali ke Login',
          onPressed: () => Navigator.pop(context),
        ),
      ],
    );
  }

  Widget _buildOtpStep() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        // Icon
        Container(
          width: 64,
          height: 64,
          decoration: BoxDecoration(
            color: GedeTrekColors.successContainer,
            shape: BoxShape.circle,
          ),
          child: Icon(
            Icons.verified,
            size: 32,
            color: GedeTrekColors.success,
          ),
        ),
        const SizedBox(height: AppSpacing.lg),

        // Title
        Text(
          'Masukkan Kode OTP',
          style: AppTypography.headlineMedium.copyWith(
            color: GedeTrekColors.primary,
          ),
        ),
        const SizedBox(height: AppSpacing.sm),

        // Description
        Text(
          'Kode OTP telah dikirim ke WhatsApp Anda',
          textAlign: TextAlign.center,
          style: AppTypography.bodySmall.copyWith(
            color: GedeTrekColors.onSurfaceVariant,
          ),
        ),
        const SizedBox(height: AppSpacing.xs),
        Text(
          _emailController.text,
          textAlign: TextAlign.center,
          style: AppTypography.labelMedium.copyWith(
            color: GedeTrekColors.primary,
          ),
        ),
        const SizedBox(height: AppSpacing.xl3),

        // OTP Input Boxes
        FittedBox(
          fit: BoxFit.scaleDown,
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: List.generate(6, (index) {
              return Container(
                margin: EdgeInsets.symmetric(
                  horizontal: index == 2 ? AppSpacing.md : AppSpacing.xs,
                ),
                child: _OtpBox(
                  controller: _otpControllers[index],
                  focusNode: _otpFocusNodes[index],
                  onChanged: (value) => _onOtpChanged(index, value),
                  autoFocus: index == 0,
                ),
              );
            }),
          ),
        ),
        const SizedBox(height: AppSpacing.xl3),

        // Verify Button
        AppPrimaryButton(
          text: 'Verifikasi',
          onPressed: _handleOtpSubmit,
          isLoading: _isSubmitting,
        ),
        const SizedBox(height: AppSpacing.lg),

        // Resend OTP
        if (_cooldown > 0)
          Text(
            'Kirim ulang dalam $_cooldown detik',
            style: AppTypography.captionMedium.copyWith(
              color: GedeTrekColors.onSurfaceVariant,
            ),
          )
        else
          _isResending
              ? const SizedBox(
                  width: 20,
                  height: 20,
                  child: CircularProgressIndicator(
                    strokeWidth: 2,
                    valueColor: AlwaysStoppedAnimation<Color>(
                      GedeTrekColors.primary,
                    ),
                  ),
                )
              : AppTextButton(
                  text: 'Kirim ulang kode OTP',
                  onPressed: _handleResendOtp,
                ),
      ],
    );
  }

  Widget _buildPasswordStep() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.center,
      children: [
        // Icon
        Container(
          width: 64,
          height: 64,
          decoration: BoxDecoration(
            color: GedeTrekColors.successContainer,
            shape: BoxShape.circle,
          ),
          child: Icon(
            Icons.check_circle,
            size: 32,
            color: GedeTrekColors.success,
          ),
        ),
        const SizedBox(height: AppSpacing.lg),

        // Title
        Text(
          'Buat Kata Sandi Baru',
          style: AppTypography.headlineMedium.copyWith(
            color: GedeTrekColors.primary,
          ),
        ),
        const SizedBox(height: AppSpacing.sm),

        // Description
        Text(
          'Masukkan kata sandi baru Anda',
          textAlign: TextAlign.center,
          style: AppTypography.bodySmall.copyWith(
            color: GedeTrekColors.onSurfaceVariant,
          ),
        ),
        const SizedBox(height: AppSpacing.xl2),

        // Password Field
        AppPasswordField(
          controller: _passwordController,
          label: 'Kata Sandi Baru',
          hintText: 'Minimal 8 karakter',
          textInputAction: TextInputAction.next,
          autofocus: true,
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'Kata sandi wajib diisi';
            }
            if (value.length < 8) {
              return 'Kata sandi minimal 8 karakter';
            }
            return null;
          },
        ),
        const SizedBox(height: AppSpacing.formFieldGap),

        // Confirm Password Field
        AppPasswordField(
          controller: _confirmPasswordController,
          label: 'Konfirmasi Kata Sandi',
          hintText: 'Ulangi kata sandi',
          textInputAction: TextInputAction.done,
          onSubmitted: (_) => _handlePasswordSubmit(),
          validator: (value) {
            if (value == null || value.isEmpty) {
              return 'Konfirmasi kata sandi wajib diisi';
            }
            if (value != _passwordController.text) {
              return 'Kata sandi tidak cocok';
            }
            return null;
          },
        ),
        const SizedBox(height: AppSpacing.xl2),

        // Submit Button
        AppPrimaryButton(
          text: 'Reset Kata Sandi',
          icon: Icons.check,
          onPressed: _handlePasswordSubmit,
          isLoading: _isSubmitting,
        ),
      ],
    );
  }
}

/// Single OTP digit input box
class _OtpBox extends StatelessWidget {
  final TextEditingController controller;
  final FocusNode focusNode;
  final void Function(String) onChanged;
  final bool autoFocus;

  const _OtpBox({
    required this.controller,
    required this.focusNode,
    required this.onChanged,
    this.autoFocus = false,
  });

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      width: AppSizes.otpBoxSize,
      height: AppSizes.otpBoxSize,
      child: TextFormField(
        controller: controller,
        focusNode: focusNode,
        autofocus: autoFocus,
        textAlign: TextAlign.center,
        maxLength: 1,
        keyboardType: TextInputType.number,
        inputFormatters: [FilteringTextInputFormatter.digitsOnly],
        style: AppTypography.displayMedium.copyWith(
          color: GedeTrekColors.onSurface,
          fontWeight: FontWeight.w900,
        ),
        decoration: InputDecoration(
          counterText: '',
          contentPadding: EdgeInsets.zero,
          filled: true,
          fillColor: GedeTrekColors.surfaceContainerLow,
          border: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppRadius.lg),
            borderSide: const BorderSide(
              color: GedeTrekColors.outlineVariant,
              width: 1.5,
            ),
          ),
          enabledBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppRadius.lg),
            borderSide: const BorderSide(
              color: GedeTrekColors.outlineVariant,
              width: 1.5,
            ),
          ),
          focusedBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppRadius.lg),
            borderSide: const BorderSide(
              color: GedeTrekColors.primary,
              width: 2,
            ),
          ),
          errorBorder: OutlineInputBorder(
            borderRadius: BorderRadius.circular(AppRadius.lg),
            borderSide: const BorderSide(
              color: GedeTrekColors.error,
              width: 1.5,
            ),
          ),
        ),
        onChanged: onChanged,
      ),
    );
  }
}
