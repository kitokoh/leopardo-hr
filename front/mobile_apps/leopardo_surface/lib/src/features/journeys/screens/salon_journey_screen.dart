import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/i18n/app_strings.dart';
import '../../../core/providers/app_providers.dart';
import '../data/salon_gateway.dart';
import '../providers/journey_providers.dart';

/// Public salon page and appointment journey, opened by the salon's web link
/// or QR code (`/coiffure/{slug}`). It calls the same unauthenticated API as
/// the web storefront and never asks for tenant/company identifiers.
class SalonJourneyScreen extends ConsumerStatefulWidget {
  const SalonJourneyScreen({super.key, this.initialSlug});

  final String? initialSlug;

  @override
  ConsumerState<SalonJourneyScreen> createState() => _SalonJourneyScreenState();
}

class _SalonJourneyScreenState extends ConsumerState<SalonJourneyScreen> {
  final _slug = TextEditingController();
  final _name = TextEditingController();
  final _phone = TextEditingController();
  final _email = TextEditingController();
  SalonPublicData? _salon;
  List<SalonSlotData> _slots = const [];
  int? _serviceId;
  int? _staffId;
  DateTime _date = DateTime.now();
  SalonSlotData? _selectedSlot;
  bool _loading = false;
  bool _booking = false;
  String? _error;
  String? _success;

  @override
  void initState() {
    super.initState();
    final slug = widget.initialSlug?.trim() ?? '';
    _slug.text = slug;
    if (slug.isNotEmpty)
      WidgetsBinding.instance.addPostFrameCallback((_) => _loadSalon());
  }

  @override
  void dispose() {
    _slug.dispose();
    _name.dispose();
    _phone.dispose();
    _email.dispose();
    super.dispose();
  }

  Future<void> _loadSalon() async {
    final slug = _slug.text.trim();
    if (slug.isEmpty) return;
    setState(() {
      _loading = true;
      _error = null;
      _success = null;
      _salon = null;
      _slots = const [];
      _selectedSlot = null;
      _staffId = null;
    });
    try {
      final salon = await ref.read(salonGatewayProvider).load(slug);
      if (!mounted) return;
      setState(() {
        _salon = salon;
        _serviceId = salon.services.isEmpty ? null : salon.services.first.id;
        if (salon.localDate.isNotEmpty) _date = DateTime.parse(salon.localDate);
      });
      await _loadAvailability();
    } catch (_) {
      if (mounted) setState(() => _error = 'salonLoadError');
    } finally {
      if (mounted) setState(() => _loading = false);
    }
  }

  Future<void> _loadAvailability() async {
    final salon = _salon;
    final serviceId = _serviceId;
    if (salon == null || serviceId == null) return;
    try {
      final slots = await ref
          .read(salonGatewayProvider)
          .availability(
            slug: salon.slug,
            serviceId: serviceId,
            date: _date,
            staffId: _staffId,
          );
      if (!mounted) return;
      setState(() {
        _slots = slots;
        _selectedSlot = null;
      });
    } catch (_) {
      if (mounted) setState(() => _error = 'stateErrorBody');
    }
  }

  Future<void> _chooseDate(AppStrings strings) async {
    final today = DateUtils.dateOnly(DateTime.now());
    final selected = await showDatePicker(
      context: context,
      initialDate: _date.isBefore(today) ? today : _date,
      firstDate: today,
      lastDate: today.add(const Duration(days: 60)),
      helpText: strings.t('salonPickDate'),
    );
    if (selected == null) return;
    setState(() => _date = selected);
    await _loadAvailability();
  }

  Future<void> _book(AppStrings strings) async {
    final salon = _salon;
    final slot = _selectedSlot;
    final serviceId = _serviceId;
    if (salon == null ||
        slot == null ||
        serviceId == null ||
        _name.text.trim().isEmpty) {
      setState(() => _error = 'salonRequiredFields');
      return;
    }
    setState(() {
      _booking = true;
      _error = null;
      _success = null;
    });
    try {
      await ref
          .read(salonGatewayProvider)
          .book(
            slug: salon.slug,
            serviceId: serviceId,
            slot: slot,
            clientName: _name.text,
            phone: _phone.text,
            email: _email.text,
          );
      if (mounted) setState(() => _success = strings.t('salonBookingDone'));
      await _loadAvailability();
    } catch (_) {
      if (mounted) setState(() => _error = strings.t('stateErrorBody'));
    } finally {
      if (mounted) setState(() => _booking = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = ref.watch(appStringsProvider);
    final salon = _salon;
    SalonCardData? service;
    if (salon != null && _serviceId != null) {
      for (final item in salon.services) {
        if (item.id == _serviceId) {
          service = item;
          break;
        }
      }
    }

    return Directionality(
      textDirection: strings.isRtl ? TextDirection.rtl : TextDirection.ltr,
      child: Scaffold(
        appBar: AppBar(
          title: Text(salon?.name ?? strings.t('journeyVerticalSalon')),
        ),
        body: SafeArea(
          child: ListView(
            padding: const EdgeInsets.all(20),
            children: [
              if (salon == null) ...[
                Text(
                  strings.t('salonEnterSlug'),
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                const SizedBox(height: 8),
              ],
              TextField(
                controller: _slug,
                textInputAction: TextInputAction.go,
                onSubmitted: (_) => _loadSalon(),
                decoration: InputDecoration(
                  labelText: strings.t('salonSlugHint'),
                  suffixIcon: IconButton(
                    icon: const Icon(Icons.search),
                    onPressed: _loadSalon,
                  ),
                ),
              ),
              if (_loading)
                const Padding(
                  padding: EdgeInsets.all(24),
                  child: Center(child: CircularProgressIndicator()),
                ),
              if (_error != null)
                _Notice(text: strings.t(_error!), isError: true),
              if (_success != null) _Notice(text: _success!),
              if (salon != null) ...[
                const SizedBox(height: 18),
                Text(
                  salon.name,
                  style: Theme.of(context).textTheme.headlineMedium,
                ),
                if (salon.description?.isNotEmpty == true)
                  Text(salon.description!),
                if (salon.address?.isNotEmpty == true)
                  ListTile(
                    leading: const Icon(Icons.place_outlined),
                    title: Text(salon.address!),
                  ),
                if (salon.phone?.isNotEmpty == true)
                  ListTile(
                    leading: const Icon(Icons.phone_outlined),
                    title: Text(salon.phone!),
                  ),
                const SizedBox(height: 12),
                Text(
                  strings.t('salonServices'),
                  style: Theme.of(context).textTheme.titleLarge,
                ),
                if (salon.services.isEmpty)
                  Text(strings.t('stateNotAvailable'))
                else ...[
                  DropdownButtonFormField<int>(
                    value: _serviceId,
                    items:
                        salon.services
                            .map(
                              (item) => DropdownMenuItem(
                                value: item.id,
                                child: Text(
                                  '${item.name} · ${item.durationMin} min · ${(item.priceCents / 100).toStringAsFixed(2)} ${salon.currency}',
                                ),
                              ),
                            )
                            .toList(),
                    onChanged: (value) {
                      setState(() => _serviceId = value);
                      _loadAvailability();
                    },
                  ),
                  const SizedBox(height: 12),
                  if (salon.staff.isNotEmpty)
                    DropdownButtonFormField<int?>(
                      value: _staffId,
                      decoration: InputDecoration(
                        labelText: strings.t('salonStaff'),
                      ),
                      items: [
                        DropdownMenuItem<int?>(
                          value: null,
                          child: Text(strings.t('salonStaff')),
                        ),
                        ...salon.staff.map(
                          (item) => DropdownMenuItem<int?>(
                            value: item.id,
                            child: Text(item.name),
                          ),
                        ),
                      ],
                      onChanged: (value) {
                        setState(() => _staffId = value);
                        _loadAvailability();
                      },
                    ),
                  OutlinedButton.icon(
                    onPressed: () => _chooseDate(strings),
                    icon: const Icon(Icons.calendar_month_outlined),
                    label: Text(
                      '${strings.t('salonPickDate')} · ${MaterialLocalizations.of(context).formatMediumDate(_date)}',
                    ),
                  ),
                  Text(
                    strings.t('salonAvailableSlots'),
                    style: Theme.of(context).textTheme.titleLarge,
                  ),
                  if (_slots.isEmpty) Text(strings.t('salonNoSlots')),
                  Wrap(
                    spacing: 8,
                    children:
                        _slots.map((slot) {
                          final label = MaterialLocalizations.of(
                            context,
                          ).formatTimeOfDay(
                            TimeOfDay(
                              hour: slot.venueHour,
                              minute: slot.venueMinute,
                            ),
                          );
                          return ChoiceChip(
                            label: Text(label),
                            selected: _selectedSlot == slot,
                            onSelected:
                                (_) => setState(() => _selectedSlot = slot),
                          );
                        }).toList(),
                  ),
                  const SizedBox(height: 16),
                  TextField(
                    controller: _name,
                    decoration: InputDecoration(
                      labelText: strings.t('salonClientName'),
                    ),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _phone,
                    keyboardType: TextInputType.phone,
                    decoration: InputDecoration(
                      labelText: strings.t('salonClientPhone'),
                    ),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _email,
                    keyboardType: TextInputType.emailAddress,
                    decoration: InputDecoration(
                      labelText: strings.t('salonClientEmail'),
                    ),
                  ),
                  const SizedBox(height: 16),
                  FilledButton.icon(
                    onPressed: _booking ? null : () => _book(strings),
                    icon:
                        _booking
                            ? const SizedBox.square(
                              dimension: 18,
                              child: CircularProgressIndicator(strokeWidth: 2),
                            )
                            : const Icon(Icons.event_available),
                    label: Text(strings.t('salonBook')),
                  ),
                ],
                if (service != null)
                  Padding(
                    padding: const EdgeInsets.only(top: 16),
                    child: Text(
                      '${service.name} · ${service.durationMin} min · ${(service.priceCents / 100).toStringAsFixed(2)} ${salon.currency}',
                    ),
                  ),
              ],
            ],
          ),
        ),
      ),
    );
  }
}

class _Notice extends StatelessWidget {
  const _Notice({required this.text, this.isError = false});
  final String text;
  final bool isError;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 12),
    child: Text(
      text,
      style: TextStyle(
        color:
            isError
                ? Theme.of(context).colorScheme.error
                : Theme.of(context).colorScheme.primary,
      ),
    ),
  );
}
