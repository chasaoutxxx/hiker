import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:provider/provider.dart';
import 'dart:async';
import '../core/theme/gede_trek_colors.dart';
import '../core/theme/app_typography.dart';
import '../core/theme/app_spacing.dart';
import '../core/widgets/app_button.dart';
import '../core/widgets/mountain_snackbar.dart';
import '../services/api_service.dart';
import 'main_navigation_screen.dart';

class VerifyPhoneScreen extends StatefulWidget {
  final String email;

  const VerifyPhoneScreen({super.key, required this.email});

  @override
  State<VerifyPhoneScreen> createState() => _VerifyPhoneScreenState();
}

class _VerifyPhoneScreenState extends State<VerifyPhoneScreen> {
  final List<TextEditingController> _otpControllers = List.generate(
    6,
    (_) => TextEditingController(),
  );
  final List<FocusNode> _focusNodes = List.generate(6, (_) => FocusNode());
  
  bool _isSubmitting = false;
  bool _isResending = false;
  int _cooldown = 0;
  Timer? _timer;

  @override
  void dispose() {
    for (var controller in _otpControllers) {
      controller.dispose();
    }
    for (var node in _focusNodes) {
      node.dispose();
    }
    _timer?.cancel();
    super.dispose();
  }

  String get _otpCode {
    return _otpControllers.map((c) => c.text).join();
  }

  Future<void> _handleVerify() async {
    final otp = _otpCode;
    if (otp.length != 6) {
      MountainSnackbar.error(context, 'Kode OTP harus 6 digit');
      return;
    }

    setState(() => _isSubmitting = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.verifyPhone(email: widget.email, otp: otp);

    if (!mounted) return;
    setState(() => _isSubmitting = false);

    if (result['success'] == true) {
      MountainSnackbar.success(context, 'Nomor WhatsApp berhasil diverifikasi!');
      Navigator.pushAndRemoveUntil(
        context,
        MaterialPageRoute(builder: (_) => const MainNavigationScreen()),
        (route) => false,
      );
    } else {
      MountainSnackbar.error(context, result['message'] ?? 'Kode OTP tidak valid');
      // Clear OTP inputs
      for (var controller in _otpControllers) {
        controller.clear();
      }
      _focusNodes[0].requestFocus();
    }
  }

  Future<void> _handleResend() async {
    setState(() => _isResending = true);

    final api = Provider.of<ApiService>(context, listen: false);
    final result = await api.resendPhoneOtp(email: widget.email);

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
      // Backspace: move to previous box
      _focusNodes[index - 1].requestFocus();
    } else if (value.isNotEmpty && index < 5) {
      // Move to next box
      _focusNodes[index + 1].requestFocus();
    } else if (value.isNotEmpty && index == 5) {
      // Last digit entered, auto-submit
      _focusNodes[index].unfocus();
      _handleVerify();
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
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.center,
                    mainAxisSize: MainAxisSize.min,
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
                        'Verifikasi WhatsApp',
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
                                focusNode: _focusNodes[index],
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
                        onPressed: _handleVerify,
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
                                onPressed: _handleResend,
                              ),
                    ],
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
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
