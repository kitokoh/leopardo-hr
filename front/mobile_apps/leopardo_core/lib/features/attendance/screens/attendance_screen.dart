import 'dart:async';

import 'package:material_ui/material_ui.dart';
import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:local_auth/local_auth.dart';
import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/widgets/pulse_button.dart';
import 'package:leopardo_core/l10n/l10n.dart';
import 'package:leopardo_core/features/attendance/providers/attendance_provider.dart';
import 'package:leopardo_core/features/auth/providers/auth_provider.dart';
import 'package:leopardo_core/models/attendance_log.dart';
import 'package:leopardo_core/core/utils/currency_format.dart';
import 'package:leopardo_core/core/i18n/device_locale.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';

DateTime attendanceHistoryMonthKey(DateTime value) {
  return DateTime(value.year, value.month);
}

class AttendanceScreen extends ConsumerStatefulWidget {
  const AttendanceScreen({super.key});

  @override
  ConsumerState<AttendanceScreen> createState() => _AttendanceScreenState();
}

class _AttendanceScreenState extends ConsumerState<AttendanceScreen> {
  static const Color _bg = AppColors.mobileDarkBg;
  static const Color _card = AppColors.mobileDarkSurface;
  static const Color _text = AppColors.mobileDarkText;
  static const Color _muted = AppColors.mobileDarkMuted;
  static const Color _secondary = AppColors.mobileDarkSecondary;
  static const Color _border = AppColors.mobileDarkBorder;
  static const Color _soft = AppColors.mobileDarkDisabled;

  late Timer _clockTimer;
  DateTime _now = DateTime.now();
  bool _fingerprintAvailable = false;
  bool _fingerprintEnabled = true;

  @override
  void initState() {
    super.initState();
    _clockTimer = Timer.periodic(
      const Duration(seconds: 1),
      (_) => setState(() => _now = DateTime.now()),
    );
    _loadFingerprintAvailability();
  }

  @override
  void dispose() {
    _clockTimer.cancel();
    super.dispose();
  }

  Future<void> _loadFingerprintAvailability() async {
    try {
      final auth = LocalAuthentication();
      final canCheck = await auth.canCheckBiometrics;
      final supported = await auth.isDeviceSupported();
      final methods = await auth.getAvailableBiometrics();
      if (!mounted) return;
      setState(() {
        _fingerprintAvailable = supported &&
            canCheck &&
            methods.any((type) => type == BiometricType.fingerprint);
      });
    } catch (_) {
      if (mounted) setState(() => _fingerprintAvailable = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final authState = ref.watch(authProvider);
    final attState = ref.watch(attendanceProvider);
    final historyMonth = attendanceHistoryMonthKey(_now);
    final weekAsync = ref.watch(historyProvider(historyMonth));
    final weekLogs = weekAsync.maybeWhen(
      data: (value) => value,
      orElse: () => const <AttendanceLog>[],
    );
    final week = _buildWeekSummaries(weekLogs);
    final employee = authState.employee;
    final isCheckedIn = attState.todayLog?.checkIn != null &&
        attState.todayLog?.checkOut == null;
    final canDirectEdit =
        employee?.isPrincipal == true || employee?.isHr == true;

    return Scaffold(
      backgroundColor: _bg,
      body: SafeArea(
        child: RefreshIndicator(
          color: AppColors.rh,
          backgroundColor: _card,
          onRefresh: () async {
            ref.invalidate(historyProvider(historyMonth));
            await ref.read(attendanceProvider.notifier).loadTodayData();
          },
          child: ListView(
            padding: const EdgeInsets.fromLTRB(20, 18, 20, 28),
            children: [
              _buildHeader(
                firstName: employee?.firstName ?? 'Leo',
                roleLabel: _roleLabel(employee?.role, employee?.managerRole),
                canDirectEdit: canDirectEdit,
              ),
              const SizedBox(height: 22),
              _buildLiveClock(),
              const SizedBox(height: 28),
              _buildPunchButton(
                isCheckedIn: isCheckedIn,
                isLoading: attState.isPunching,
                onTap: () => _handlePunch(isCheckedIn),
              ),
              const SizedBox(height: 22),
              _buildTodayGlassCard(attState),
              if (attState.error != null) ...[
                const SizedBox(height: 12),
                _buildNoticeGlassCard(attState.error!, AppColors.danger),
              ] else if (attState.notice != null) ...[
                const SizedBox(height: 12),
                _buildNoticeGlassCard(attState.notice!, AppColors.warning),
              ],
              const SizedBox(height: 24),
              _buildSectionTitle(context.l10n.attendanceThisWeek),
              const SizedBox(height: 10),
              if (weekAsync.hasError)
                _buildNoticeGlassCard(
                  context.l10n.attendanceWeekUnavailable,
                  AppColors.warning,
                ),
              ...week.map(
                (day) => _buildDayRow(
                  day,
                  canDirectEdit: canDirectEdit,
                  currency: attState.summary?.currency ?? '',
                ),
              ),
              const SizedBox(height: 10),
              _buildWeekSummary(
                week,
                currency: attState.summary?.currency ?? '',
              ),
            ],
          ),
        ),
      ),
    );
  }

  Future<void> _handlePunch(bool isCheckedIn) async {
    if (ref.read(attendanceProvider).isPunching) return;
    HapticFeedback.mediumImpact();
    ScaffoldMessenger.of(context).clearSnackBars();
    final messenger = ScaffoldMessenger.of(context);
    final l10n = context.l10n;
    messenger.showSnackBar(
      SnackBar(
        content: Text(
          isCheckedIn
              ? l10n.attendanceCheckoutSending
              : l10n.attendanceCheckinSending,
        ),
        duration: const Duration(seconds: 2),
        backgroundColor: AppColors.rhDark,
      ),
    );

    final success = isCheckedIn
        ? await ref.read(attendanceProvider.notifier).checkOut()
        : await ref.read(attendanceProvider.notifier).checkIn();
    if (!mounted) return;
    messenger.clearSnackBars();
    if (isCheckedIn) {
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            success
                ? l10n.attendanceCheckoutSuccess
                : ref.read(attendanceProvider).error ??
                    l10n.attendanceCheckoutFailure,
          ),
          backgroundColor: success ? AppColors.rh : AppColors.danger,
        ),
      );
    } else {
      messenger.showSnackBar(
        SnackBar(
          content: Text(
            success
                ? l10n.attendanceCheckinSuccess
                : ref.read(attendanceProvider).error ??
                    l10n.attendanceCheckinFailure,
          ),
          backgroundColor: success ? AppColors.rh : AppColors.danger,
        ),
      );
    }
    if (success) {
      ref.invalidate(historyProvider(attendanceHistoryMonthKey(_now)));
    }
  }

  Widget _buildHeader({
    required String firstName,
    required String roleLabel,
    required bool canDirectEdit,
  }) {
    final initial = firstName.trim().isEmpty
        ? 'L'
        : firstName.trim().characters.first.toUpperCase();

    return Row(
      children: [
        Container(
          width: 46,
          height: 46,
          decoration: BoxDecoration(
            color: AppColors.rh.withValues(alpha: 0.16),
            shape: BoxShape.circle,
            border: Border.all(color: AppColors.rh.withValues(alpha: 0.35)),
          ),
          child: Center(
            child: Text(
              initial,
              style: const TextStyle(
                color: AppColors.rh,
                fontSize: AppTypography.sizeSubtitle,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                firstName,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  color: _text,
                  fontSize: AppTypography.sizeSubtitle,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 2),
              Text(
                roleLabel,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                    color: _secondary,
                    fontSize: AppTypography.sizeCaptionLarge),
              ),
            ],
          ),
        ),
        PopupMenuButton<String>(
          icon: Column(
            mainAxisSize: MainAxisSize.min,
            children: List.generate(
              3,
              (_) => Container(
                width: 3,
                height: 3,
                margin: const EdgeInsets.symmetric(vertical: 1.5),
                decoration: const BoxDecoration(
                  color: _muted,
                  shape: BoxShape.circle,
                ),
              ),
            ),
          ),
          color: _card,
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(12),
          ),
          onSelected: (value) {
            switch (value) {
              case 'correction':
                _showCorrectionSheet(
                  context,
                  canDirectEdit: canDirectEdit,
                  logId: ref.read(attendanceProvider).todayLog?.id,
                );
                break;
              case 'monthly':
                context.push('/me/monthly');
                break;
              case 'profile':
                context.push('/settings');
                break;
            }
          },
          itemBuilder: (ctx) => [
            PopupMenuItem(
              value: 'correction',
              child: _MenuItem(
                icon: Icons.edit_calendar_outlined,
                label: ctx.l10n.attendanceMenuEdit,
              ),
            ),
            PopupMenuItem(
              value: 'monthly',
              child: _MenuItem(
                icon: Icons.calendar_month_outlined,
                label: ctx.l10n.attendanceMenuMonthly,
              ),
            ),
            PopupMenuItem(
              value: 'profile',
              child: _MenuItem(
                icon: Icons.person_outline,
                label: ctx.l10n.attendanceMenuProfile,
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _buildLiveClock() {
    return Column(
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.baseline,
          textBaseline: TextBaseline.alphabetic,
          children: [
            Text(
              DateFormat('HH:mm').format(_now),
              style: const TextStyle(
                fontSize: AppTypography.sizeTimer,
                fontWeight: FontWeight.w200,
                color: _text,
                letterSpacing: -2,
                fontFeatures: [FontFeature.tabularFigures()],
              ),
            ),
            Text(
              ':${_now.second.toString().padLeft(2, '0')}',
              style: const TextStyle(
                fontSize: AppTypography.sizeHeadline,
                fontWeight: FontWeight.w200,
                color: _muted,
                fontFeatures: [FontFeature.tabularFigures()],
              ),
            ),
          ],
        ),
        Text(
          DateFormat('EEEE d MMMM yyyy', deviceIntlDateLocale).format(_now),
          style: const TextStyle(
              fontSize: AppTypography.sizeCaptionLarge, color: _muted),
        ),
      ],
    );
  }

  Widget _buildPunchButton({
    required bool isCheckedIn,
    required bool isLoading,
    required VoidCallback onTap,
  }) {
    return Column(
      children: [
        PulseButton(
          isCheckedIn: isCheckedIn,
          isLoading: isLoading,
          onTap: onTap,
          size: 184,
        ),
        const SizedBox(height: 12),
        Text(
          isLoading
              ? context.l10n.attendanceSaving
              : isCheckedIn
                  ? context.l10n.attendancePressToCheckout
                  : context.l10n.attendancePressToCheckin,
          style: const TextStyle(
              color: _secondary, fontSize: AppTypography.sizeCaptionLarge),
          textAlign: TextAlign.center,
        ),
        const SizedBox(height: 8),
        if (_fingerprintAvailable)
          GestureDetector(
            onTap: () =>
                setState(() => _fingerprintEnabled = !_fingerprintEnabled),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                Icon(
                  Icons.fingerprint,
                  size: 13,
                  color: _fingerprintEnabled ? AppColors.rhDark : _soft,
                ),
                const SizedBox(width: 5),
                Text(
                  _fingerprintEnabled
                      ? context.l10n.attendanceFingerprintEnabled
                      : context.l10n.attendanceFingerprintEnable,
                  style: TextStyle(
                    fontSize: AppTypography.sizeCaption,
                    color: _fingerprintEnabled
                        ? _soft
                        : AppColors.mobileDarkFieldAlt,
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }

  Widget _buildTodayGlassCard(AttendanceState state) {
    final log = state.todayLog;
    final checkIn = _formatTime(log?.checkIn);
    final checkOut = _formatTime(log?.checkOut);
    final statusLabel = _statusLabel(log);
    final statusColor = _statusColor(log);
    final gain = state.summary?.totalEstimated ??
        _estimatedEarnings(log?.workedHours ?? 0);
    final currency = state.summary?.currency ?? '';

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: _card,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: _border),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Text(
                context.l10n.attendanceToday,
                style: TextStyle(
                  color: _secondary,
                  fontSize: AppTypography.sizeCaptionLarge,
                  fontWeight: FontWeight.w700,
                  letterSpacing: 0.5,
                ),
              ),
              const Spacer(),
              _StatusBadge(label: statusLabel, color: statusColor),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Expanded(
                child: _TimeChip(
                  label: context.l10n.attendanceCheckinLabel,
                  value: checkIn,
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: _TimeChip(
                  label: context.l10n.attendanceCheckoutLabel,
                  value: checkOut,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          const Divider(color: _border, height: 1),
          const SizedBox(height: 14),
          Row(
            children: [
              Text(
                context.l10n.attendanceDailyEstimate,
                style: const TextStyle(
                    color: _muted, fontSize: AppTypography.sizeCaptionLarge),
              ),
              const Spacer(),
              Text(
                '${gain.toStringAsFixed(0)}${currencySuffix(currency)}',
                style: const TextStyle(
                  color: AppColors.rh,
                  fontSize: AppTypography.sizeBody,
                  fontWeight: FontWeight.w700,
                  fontFeatures: [FontFeature.tabularFigures()],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildSectionTitle(String label) {
    return Text(
      label,
      style: const TextStyle(
        color: _secondary,
        fontSize: AppTypography.sizeCaptionLarge,
        fontWeight: FontWeight.w800,
        letterSpacing: 0.8,
      ),
    );
  }

  Widget _buildDayRow(
    AttendanceDaySummary day, {
    required bool canDirectEdit,
    required String currency,
  }) {
    final barColor = day.isAbsent
        ? _soft
        : day.lateMinutes > 0
            ? AppColors.warning
            : AppColors.rh;

    return Container(
      margin: const EdgeInsets.only(bottom: 6),
      decoration: BoxDecoration(
        color: _card,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(color: _border),
      ),
      child: Row(
        children: [
          Container(
            width: 3,
            height: 54,
            decoration: BoxDecoration(
              color: barColor,
              borderRadius: const BorderRadius.only(
                topLeft: Radius.circular(10),
                bottomLeft: Radius.circular(10),
              ),
            ),
          ),
          Expanded(
            child: Padding(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
              child: Row(
                children: [
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          day.dayLabel,
                          style: const TextStyle(
                            fontSize: AppTypography.sizeCaptionLarge,
                            fontWeight: FontWeight.w500,
                            color: _secondary,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          day.isAbsent
                              ? context.l10n.attendanceAbsent
                              : '${context.l10n.attendanceSessionRange(day.checkInFormatted, day.checkOutFormatted)}'
                                  '${day.lateMinutes > 0 ? ' · +${day.lateMinutes} min' : ''}',
                          style: const TextStyle(
                              fontSize: AppTypography.sizeTiny, color: _soft),
                        ),
                      ],
                    ),
                  ),
                  Column(
                    crossAxisAlignment: CrossAxisAlignment.end,
                    children: [
                      Text(
                        day.isAbsent ? '--' : day.hoursFormatted,
                        style: TextStyle(
                          fontSize: AppTypography.sizeCaptionLarge,
                          fontFeatures: const [FontFeature.tabularFigures()],
                          color: day.isAbsent
                              ? _soft
                              : AppColors.mobileDarkTextSoft,
                        ),
                      ),
                      const SizedBox(height: 2),
                      Text(
                        day.isAbsent
                            ? '0${currencySuffix(currency)}'
                            : '${day.estimatedEarnings.toStringAsFixed(0)}${currencySuffix(currency)}',
                        style: TextStyle(
                          fontSize: AppTypography.sizeTiny,
                          color: day.isAbsent ? _soft : AppColors.rh,
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
          ),
          GestureDetector(
            onTap: () => _showCorrectionSheet(
              context,
              forDate: day.date,
              canDirectEdit: canDirectEdit,
              logId: day.logId,
            ),
            child: Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 18),
              decoration: const BoxDecoration(
                border: Border(left: BorderSide(color: _border, width: 0.5)),
              ),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: List.generate(
                  3,
                  (_) => Container(
                    width: 2.5,
                    height: 2.5,
                    margin: const EdgeInsets.symmetric(vertical: 1.5),
                    decoration: const BoxDecoration(
                      color: _soft,
                      shape: BoxShape.circle,
                    ),
                  ),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildWeekSummary(
    List<AttendanceDaySummary> week, {
    required String currency,
  }) {
    final totalMinutes = week
        .where((day) => !day.isAbsent)
        .fold<int>(0, (sum, day) => sum + day.workedMinutes);
    final totalEarnings = week
        .where((day) => !day.isAbsent)
        .fold<double>(0, (sum, day) => sum + day.estimatedEarnings);
    final totalLate = week.fold<int>(0, (sum, day) => sum + day.lateMinutes);
    final hours = totalMinutes ~/ 60;
    final mins = totalMinutes % 60;

    return Container(
      padding: const EdgeInsets.symmetric(vertical: 14, horizontal: 12),
      decoration: BoxDecoration(
        color: _card,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: _border),
      ),
      child: Row(
        mainAxisAlignment: MainAxisAlignment.spaceAround,
        children: [
          _WeekStat(
            value: '${hours}h${mins.toString().padLeft(2, '0')}',
            label: context.l10n.attendanceWeekHours,
            color: AppColors.mobileDarkTextSoft,
          ),
          _WeekStat(
            value:
                '${NumberFormat.decimalPattern(deviceIntlNumberLocale).format(totalEarnings)}${currencySuffix(currency)}',
            label: context.l10n.attendanceWeekEarnings,
            color: AppColors.rh,
          ),
          _WeekStat(
            value: totalLate > 0
                ? context.l10n.attendanceLateMinutes(totalLate)
                : context.l10n.attendanceNone,
            label: context.l10n.attendanceWeekLate,
            color: totalLate > 0 ? AppColors.warning : AppColors.rh,
          ),
        ],
      ),
    );
  }

  Widget _buildNoticeGlassCard(String message, Color color) {
    return Container(
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.34)),
      ),
      child: Text(message, style: const TextStyle(color: _secondary)),
    );
  }

  void _showCorrectionSheet(
    BuildContext context, {
    DateTime? forDate,
    required bool canDirectEdit,
    int? logId,
  }) {
    final targetDate = forDate ?? DateTime.now();
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      backgroundColor: _card,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _CorrectionSheet(
        targetDate: targetDate,
        canDirectEdit: canDirectEdit,
        logId: logId,
      ),
    );
  }

  List<AttendanceDaySummary> _buildWeekSummaries(List<AttendanceLog> logs) {
    final today = DateTime(_now.year, _now.month, _now.day);
    final byDay = <String, AttendanceLog>{};
    for (final log in logs) {
      final key = _dateKey(log.date);
      byDay[key] = log;
    }

    return List.generate(5, (index) {
      final date = today.subtract(Duration(days: index));
      final log = byDay[_dateKey(date)];
      final labelPrefix = index == 0
          ? context.l10n.attendanceDayToday
          : index == 1
              ? context.l10n.attendanceDayYesterday
              : _capitalize(
                  DateFormat('EEE', deviceIntlDateLocale).format(date));
      final label =
          '$labelPrefix - ${DateFormat('d MMM', deviceIntlDateLocale).format(date)}';
      return AttendanceDaySummary.fromLog(
        date: date,
        dayLabel: label,
        log: log,
      );
    });
  }

  static String _dateKey(DateTime date) =>
      '${date.year}-${date.month.toString().padLeft(2, '0')}-${date.day.toString().padLeft(2, '0')}';

  static String _formatTime(DateTime? date) =>
      date == null ? '--:--' : DateFormat('HH:mm').format(date);

  static double _estimatedEarnings(double hours) => hours * 550;

  String _roleLabel(String? role, String? managerRole) {
    if (role == 'manager') {
      return switch (managerRole) {
        'principal' => context.l10n.attendanceRolePrincipal,
        'rh' => context.l10n.attendanceRoleHr,
        'finance' => context.l10n.attendanceRoleFinance,
        _ => context.l10n.attendanceRoleManager,
      };
    }
    return context.l10n.attendanceRoleEmployee2;
  }

  String _statusLabel(AttendanceLog? log) {
    if (log == null || log.checkIn == null) {
      return context.l10n.attendanceStatusPointer;
    }
    if (log.checkOut == null) return context.l10n.attendanceStatusInProgress;
    if ((log.lateMinutes ?? 0) > 0) return context.l10n.attendanceStatusLate;
    return context.l10n.attendanceStatusComplete;
  }

  static Color _statusColor(AttendanceLog? log) {
    if (log == null || log.checkIn == null) return _soft;
    if ((log.lateMinutes ?? 0) > 0) return AppColors.warning;
    return AppColors.rh;
  }

  static String _capitalize(String value) {
    if (value.isEmpty) return value;
    return value[0].toUpperCase() + value.substring(1);
  }
}

class _CorrectionSheet extends ConsumerStatefulWidget {
  final DateTime targetDate;
  final bool canDirectEdit;
  final int? logId;

  const _CorrectionSheet({
    required this.targetDate,
    required this.canDirectEdit,
    this.logId,
  });

  @override
  ConsumerState<_CorrectionSheet> createState() => _CorrectionSheetState();
}

class _CorrectionSheetState extends ConsumerState<_CorrectionSheet> {
  final _formKey = GlobalKey<FormState>();
  final _reasonCtrl = TextEditingController();
  TimeOfDay? _checkIn;
  TimeOfDay? _checkOut;
  bool _submitting = false;

  @override
  void dispose() {
    _reasonCtrl.dispose();
    super.dispose();
  }

  bool _isTimeFuture(TimeOfDay time) {
    final now = DateTime.now();
    final isToday = widget.targetDate.day == now.day &&
        widget.targetDate.month == now.month &&
        widget.targetDate.year == now.year;
    if (!isToday) return false;
    final candidate = DateTime(
      now.year,
      now.month,
      now.day,
      time.hour,
      time.minute,
    );
    return candidate.isAfter(now);
  }

  Future<void> _pickTime({required bool isCheckIn}) async {
    final picked = await showTimePicker(
      context: context,
      initialTime: TimeOfDay.now(),
      helpText: isCheckIn
          ? context.l10n.attendanceCorrectionCheckinTime
          : context.l10n.attendanceCorrectionCheckoutTime,
      builder: (context, child) => MediaQuery(
        data: MediaQuery.of(context).copyWith(alwaysUse24HourFormat: true),
        child: child!,
      ),
    );
    if (picked == null) return;

    if (_isTimeFuture(picked)) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(context.l10n.attendanceFutureTimeError),
          backgroundColor: AppColors.danger,
        ),
      );
      return;
    }

    setState(() => isCheckIn ? _checkIn = picked : _checkOut = picked);
  }

  Future<void> _submit() async {
    if (!_formKey.currentState!.validate()) return;
    if (_checkIn == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(context.l10n.attendanceCorrectionCheckinRequired),
        ),
      );
      return;
    }

    if (widget.canDirectEdit && widget.logId == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(context.l10n.attendanceCorrectionNoLogWarning),
          backgroundColor: AppColors.warning,
        ),
      );
      return;
    }

    setState(() => _submitting = true);
    var success = true;
    if (widget.canDirectEdit) {
      success = await ref.read(attendanceProvider.notifier).updateCorrection(
            logId: widget.logId!,
            checkIn: _asDateTime(widget.targetDate, _checkIn!),
            checkOut: _checkOut == null
                ? null
                : _asDateTime(widget.targetDate, _checkOut!),
            notes: _reasonCtrl.text.trim(),
          );
    } else {
      success = await ref.read(attendanceProvider.notifier).requestCorrection(
            logId: widget.logId,
            date: widget.targetDate,
            checkIn: _asDateTime(widget.targetDate, _checkIn!),
            checkOut: _checkOut == null
                ? null
                : _asDateTime(widget.targetDate, _checkOut!),
            reason: _reasonCtrl.text.trim(),
          );
    }

    if (!mounted) return;
    setState(() => _submitting = false);
    if (!success) {
      final message = ref.read(attendanceProvider).error ??
          context.l10n.attendanceCorrectionSubmitError;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(message), backgroundColor: AppColors.danger),
      );
      return;
    }
    Navigator.pop(context);
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text(
          widget.canDirectEdit
              ? context.l10n.attendanceCorrectionDirectSnack(
                  DateFormat(
                    'd MMM',
                    deviceIntlDateLocale,
                  ).format(widget.targetDate),
                )
              : context.l10n.attendanceCorrectionRequestSnack(
                  DateFormat(
                    'd MMM',
                    deviceIntlDateLocale,
                  ).format(widget.targetDate),
                ),
        ),
        backgroundColor: AppColors.rh,
        duration: const Duration(seconds: 4),
      ),
    );
  }

  DateTime _asDateTime(DateTime date, TimeOfDay time) {
    return DateTime(date.year, date.month, date.day, time.hour, time.minute);
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.fromLTRB(
        20,
        20,
        20,
        MediaQuery.of(context).viewInsets.bottom + 24,
      ),
      child: Form(
        key: _formKey,
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Center(
              child: Container(
                width: 36,
                height: 4,
                decoration: BoxDecoration(
                  color: AppColors.mobileDarkSurfaceAlt,
                  borderRadius: BorderRadius.circular(2),
                ),
              ),
            ),
            const SizedBox(height: 16),
            Text(
              '${context.l10n.attendanceCorrectionTitle} ${DateFormat('EEEE d MMMM', deviceIntlDateLocale).format(widget.targetDate)}',
              style: const TextStyle(
                fontSize: AppTypography.sizeBody,
                fontWeight: FontWeight.w600,
                color: AppColors.mobileDarkText,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              widget.canDirectEdit
                  ? context.l10n.attendanceCorrectionDirectHint
                  : context.l10n.attendanceCorrectionRequestHint,
              style: const TextStyle(
                fontSize: AppTypography.sizeCaptionLarge,
                color: AppColors.mobileDarkMuted,
              ),
            ),
            const SizedBox(height: 18),
            Row(
              children: [
                Expanded(
                  child: _TimeTile(
                    label: context.l10n.attendanceCorrectionCheckinLabel,
                    value: _checkIn,
                    onTap: () => _pickTime(isCheckIn: true),
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _TimeTile(
                    label: context.l10n.attendanceCorrectionCheckoutLabel,
                    value: _checkOut,
                    onTap: () => _pickTime(isCheckIn: false),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _reasonCtrl,
              maxLines: 2,
              maxLength: 200,
              style: const TextStyle(
                fontSize: AppTypography.sizeBodyCompact,
                color: AppColors.mobileDarkText,
              ),
              decoration: InputDecoration(
                hintText: context.l10n.attendanceCorrectionReasonHint,
                hintStyle: const TextStyle(
                  fontSize: AppTypography.sizeBodyCompact,
                  color: AppColors.mobileDarkMuted,
                ),
                filled: true,
                fillColor: AppColors.mobileDarkField,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: const BorderSide(
                    color: AppColors.mobileDarkBorder,
                  ),
                ),
                enabledBorder: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(10),
                  borderSide: const BorderSide(
                    color: AppColors.mobileDarkBorder,
                  ),
                ),
              ),
              validator: (value) => value == null || value.trim().isEmpty
                  ? context.l10n.attendanceCorrectionReasonRequired
                  : null,
            ),
            const SizedBox(height: 16),
            SizedBox(
              width: double.infinity,
              child: ElevatedButton(
                onPressed: _submitting ? null : _submit,
                style: ElevatedButton.styleFrom(
                  backgroundColor: AppColors.rh,
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(vertical: 14),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(10),
                  ),
                ),
                child: _submitting
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2,
                          color: Colors.white,
                        ),
                      )
                    : Text(
                        widget.canDirectEdit
                            ? context.l10n.attendanceCorrectionSubmitDirect
                            : context.l10n.attendanceCorrectionSubmitRequest,
                        style: const TextStyle(fontWeight: FontWeight.w600),
                      ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _TimeTile extends StatelessWidget {
  final String label;
  final TimeOfDay? value;
  final VoidCallback onTap;

  const _TimeTile({
    required this.label,
    required this.value,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return GestureDetector(
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 10),
        decoration: BoxDecoration(
          color: AppColors.mobileDarkField,
          borderRadius: BorderRadius.circular(10),
          border: Border.all(color: AppColors.mobileDarkBorder),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              label,
              style: const TextStyle(
                fontSize: AppTypography.sizeTiny,
                color: AppColors.mobileDarkMuted,
              ),
            ),
            const SizedBox(height: 4),
            Text(
              value != null
                  ? '${value!.hour.toString().padLeft(2, '0')}:${value!.minute.toString().padLeft(2, '0')}'
                  : '--:--',
              style: TextStyle(
                fontSize: AppTypography.sizeSubtitle,
                fontWeight: FontWeight.w600,
                color:
                    value != null ? AppColors.rh : AppColors.mobileDarkDisabled,
                fontFeatures: const [FontFeature.tabularFigures()],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _TimeChip extends StatelessWidget {
  final String label;
  final String value;

  const _TimeChip({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 11),
      decoration: BoxDecoration(
        color: AppColors.mobileDarkField,
        borderRadius: BorderRadius.circular(11),
        border: Border.all(color: AppColors.mobileDarkBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(
              fontSize: AppTypography.sizeTiny,
              color: AppColors.mobileDarkMuted,
            ),
          ),
          const SizedBox(height: 4),
          Text(
            value,
            style: const TextStyle(
              fontSize: AppTypography.sizeSubtitle,
              color: AppColors.mobileDarkText,
              fontWeight: FontWeight.w600,
              fontFeatures: [FontFeature.tabularFigures()],
            ),
          ),
        ],
      ),
    );
  }
}

class _StatusBadge extends StatelessWidget {
  final String label;
  final Color color;

  const _StatusBadge({required this.label, required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 5),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(999),
        border: Border.all(color: color.withValues(alpha: 0.34)),
      ),
      child: Text(
        label,
        style: TextStyle(
          color: color,
          fontSize: AppTypography.sizeTiny,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }
}

class _MenuItem extends StatelessWidget {
  final IconData icon;
  final String label;

  const _MenuItem({required this.icon, required this.label});

  @override
  Widget build(BuildContext context) {
    return Row(
      children: [
        Icon(icon, size: 16, color: AppColors.mobileDarkMuted),
        const SizedBox(width: 10),
        Text(
          label,
          style: const TextStyle(
              fontSize: AppTypography.sizeBodyCompact,
              color: AppColors.mobileDarkText),
        ),
      ],
    );
  }
}

class _WeekStat extends StatelessWidget {
  final String value;
  final String label;
  final Color color;

  const _WeekStat({
    required this.value,
    required this.label,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(
          value,
          style: TextStyle(
            fontSize: AppTypography.sizeBodyMedium,
            fontWeight: FontWeight.w500,
            color: color,
            fontFeatures: const [FontFeature.tabularFigures()],
          ),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: const TextStyle(
            fontSize: AppTypography.sizeTiny,
            color: AppColors.mobileDarkDisabled,
          ),
        ),
      ],
    );
  }
}

class AttendanceDaySummary {
  final DateTime date;
  final String dayLabel;
  final int? logId;
  final bool isAbsent;
  final int workedMinutes;
  final int lateMinutes;
  final double estimatedEarnings;
  final String checkInFormatted;
  final String checkOutFormatted;

  const AttendanceDaySummary({
    required this.date,
    required this.dayLabel,
    this.logId,
    required this.isAbsent,
    required this.workedMinutes,
    required this.lateMinutes,
    required this.estimatedEarnings,
    required this.checkInFormatted,
    required this.checkOutFormatted,
  });

  factory AttendanceDaySummary.fromLog({
    required DateTime date,
    required String dayLabel,
    required AttendanceLog? log,
  }) {
    final hours = log?.workedHours ?? 0;
    final workedMinutes = (hours * 60).round();
    return AttendanceDaySummary(
      date: date,
      dayLabel: dayLabel,
      logId: log?.id == 0 ? null : log?.id,
      isAbsent: log == null || log.checkIn == null,
      workedMinutes: workedMinutes,
      lateMinutes: log?.lateMinutes ?? 0,
      estimatedEarnings: hours * 550,
      checkInFormatted: _AttendanceScreenState._formatTime(log?.checkIn),
      checkOutFormatted: _AttendanceScreenState._formatTime(log?.checkOut),
    );
  }

  String get hoursFormatted {
    final hours = workedMinutes ~/ 60;
    final mins = workedMinutes % 60;
    return '${hours}h${mins.toString().padLeft(2, '0')}';
  }
}
