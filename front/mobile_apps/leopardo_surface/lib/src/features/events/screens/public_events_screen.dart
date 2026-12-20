import 'dart:ui' as ui show TextDirection;

import 'package:flutter/services.dart';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import 'package:go_router/go_router.dart';
import 'package:intl/intl.dart';
import 'package:material_ui/material_ui.dart';

import '../../../core/i18n/app_strings.dart';
import '../../../core/providers/app_providers.dart';
import '../../journeys/domain/journey_models.dart';
import '../../journeys/widgets/journey_widgets.dart';
import '../data/public_events_gateway.dart';
import '../domain/public_event.dart';
import '../providers/public_events_providers.dart';

/// Annuaire et fiche publiques d'événements.
///
/// Les commandes restent des réservations : pour un billet payant, le serveur
/// indique que le règlement est à effectuer auprès de l'organisateur.
class PublicEventsScreen extends ConsumerStatefulWidget {
  const PublicEventsScreen({super.key, this.slug});

  final String? slug;

  @override
  ConsumerState<PublicEventsScreen> createState() => _PublicEventsScreenState();
}

class _PublicEventsScreenState extends ConsumerState<PublicEventsScreen> {
  final TextEditingController _search = TextEditingController();
  final TextEditingController _buyerName = TextEditingController();
  final TextEditingController _buyerEmail = TextEditingController();
  final TextEditingController _buyerPhone = TextEditingController();

  bool _loading = true;
  bool _submitting = false;
  Object? _error;
  List<PublicEventSummary> _events = const [];
  PublicEventProfile? _event;
  PublicEventOrderConfirmation? _order;
  int? _ticketKey;
  int _quantity = 1;
  String? _idempotencyKey;

  bool get _isDetail => widget.slug != null;

  @override
  void initState() {
    super.initState();
    Future.microtask(_load);
  }

  @override
  void didUpdateWidget(covariant PublicEventsScreen oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.slug != widget.slug) {
      _event = null;
      _ticketKey = null;
      _quantity = 1;
      _resetOrderKey();
      Future.microtask(_load);
    }
  }

  @override
  void dispose() {
    _search.dispose();
    _buyerName.dispose();
    _buyerEmail.dispose();
    _buyerPhone.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });

    try {
      if (_isDetail) {
        final event = await ref
            .read(publicEventsGatewayProvider)
            .profile(widget.slug!);
        if (!mounted) return;
        final availableTickets =
            event?.ticketTypes.where((ticket) => ticket.isAvailable).toList() ??
            const <PublicEventTicketType>[];
        setState(() {
          _event = event;
          _ticketKey ??=
              availableTickets.isEmpty ? null : availableTickets.first.key;
          if (availableTickets.isNotEmpty) {
            _quantity = availableTickets.first.minPerOrder;
          }
          _loading = false;
        });
      } else {
        final events = await ref
            .read(publicEventsGatewayProvider)
            .directory(search: _search.text);
        if (!mounted) return;
        setState(() {
          _events = events;
          _loading = false;
        });
      }
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _loading = false;
      });
    }
  }

  void _resetOrderKey() {
    _idempotencyKey = null;
    _order = null;
  }

  Future<void> _placeOrder(PublicEventTicketType ticket) async {
    if (_buyerName.text.trim().isEmpty) {
      setState(() => _error = const EventOrderInputFailure());
      return;
    }

    setState(() {
      _submitting = true;
      _error = null;
    });
    // Keep this key after a timeout or connection loss. A retry of the same
    // visible order must resolve to the first server-side reservation.
    _idempotencyKey ??= newJourneyIdempotencyKey();

    try {
      final order = await ref
          .read(publicEventsGatewayProvider)
          .order(
            slug: widget.slug!,
            ticketTypeKey: ticket.key,
            quantity: _quantity,
            buyerName: _buyerName.text,
            buyerEmail: _buyerEmail.text,
            buyerPhone: _buyerPhone.text,
            idempotencyKey: _idempotencyKey!,
          );
      if (!mounted) return;
      setState(() {
        _order = order;
        _submitting = false;
      });
    } on EventOrderInputFailure catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _submitting = false;
      });
    } catch (error) {
      if (!mounted) return;
      setState(() {
        _error = error;
        _submitting = false;
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final strings = ref.watch(appStringsProvider);
    return Directionality(
      textDirection:
          strings.isRtl ? ui.TextDirection.rtl : ui.TextDirection.ltr,
      child: Scaffold(
        appBar: AppBar(
          title: Text(strings.t('eventsTitle')),
          leading: IconButton(
            tooltip: strings.t('commonBack'),
            icon: const Icon(Icons.arrow_back),
            onPressed: () {
              if (context.canPop()) {
                context.pop();
              } else {
                context.go('/evenements');
              }
            },
          ),
        ),
        body: SafeArea(
          child:
              _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null && (!_isDetail || _event == null)
                  ? _errorState(strings)
                  : _isDetail
                  ? _detail(strings)
                  : _directory(strings),
        ),
      ),
    );
  }

  Widget _errorState(AppStrings strings) => Center(
    child: Padding(
      padding: const EdgeInsets.all(24),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(strings.t('eventsLoadError'), textAlign: TextAlign.center),
          const SizedBox(height: 12),
          FilledButton.tonal(
            onPressed: _load,
            child: Text(strings.t('stateRetry')),
          ),
        ],
      ),
    ),
  );

  Widget _directory(AppStrings strings) {
    if (_events.isEmpty) {
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              labelText: strings.t('eventsSearch'),
              suffixIcon: IconButton(
                tooltip: strings.t('eventsSearch'),
                icon: const Icon(Icons.search),
                onPressed: _load,
              ),
            ),
            onSubmitted: (_) => _load(),
          ),
          const SizedBox(height: 20),
          Center(child: Text(strings.t('eventsEmpty'))),
        ],
      );
    }

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          TextField(
            controller: _search,
            textInputAction: TextInputAction.search,
            decoration: InputDecoration(
              labelText: strings.t('eventsSearch'),
              suffixIcon: IconButton(
                tooltip: strings.t('eventsSearch'),
                icon: const Icon(Icons.search),
                onPressed: _load,
              ),
            ),
            onSubmitted: (_) => _load(),
          ),
          const SizedBox(height: 12),
          for (final event in _events)
            Card(
              clipBehavior: Clip.antiAlias,
              child: ListTile(
                contentPadding: const EdgeInsets.symmetric(
                  horizontal: 16,
                  vertical: 8,
                ),
                leading: const CircleAvatar(
                  child: Icon(Icons.event_available_outlined),
                ),
                title: Text(event.title),
                subtitle: Padding(
                  padding: const EdgeInsets.only(top: 4),
                  child: Text(
                    [
                          _eventDateLabel(
                            event.startsAt,
                            event.timezone,
                            strings,
                          ),
                          event.venueName,
                          event.city,
                        ]
                        .whereType<String>()
                        .where((part) => part.isNotEmpty)
                        .join(' · '),
                  ),
                ),
                trailing: Icon(
                  event.isSoldOut ? Icons.event_busy : Icons.chevron_right,
                ),
                onTap:
                    () => context.push(
                      '/evenements/${Uri.encodeComponent(event.slug)}',
                    ),
              ),
            ),
        ],
      ),
    );
  }

  Widget _detail(AppStrings strings) {
    final event = _event;
    if (event == null) {
      return Center(child: Text(strings.t('eventNotFound')));
    }
    final availableTickets =
        event.ticketTypes.where((ticket) => ticket.isAvailable).toList();
    final matchingTickets =
        availableTickets.where((ticket) => ticket.key == _ticketKey).toList();
    final selectedTicket =
        matchingTickets.isEmpty ? null : matchingTickets.first;

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 28),
      children: [
        Card(
          child: Padding(
            padding: const EdgeInsets.all(18),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (event.typeLabel != null)
                  Text(
                    event.typeLabel!,
                    style: Theme.of(context).textTheme.labelLarge,
                  ),
                const SizedBox(height: 8),
                Text(
                  event.title,
                  style: Theme.of(context).textTheme.headlineSmall,
                ),
                const SizedBox(height: 12),
                _detailLine(
                  Icons.schedule,
                  _eventDateLabel(event.startsAt, event.timezone, strings) ??
                      strings.t('eventDateUnknown'),
                ),
                if (event.venueName != null || event.city != null)
                  _detailLine(
                    Icons.place_outlined,
                    [event.venueName, event.venueAddress, event.city]
                        .whereType<String>()
                        .where((part) => part.isNotEmpty)
                        .join(', '),
                  ),
                if (event.organizer != null)
                  _detailLine(Icons.groups_outlined, event.organizer!),
                if (event.description != null) ...[
                  const SizedBox(height: 16),
                  Text(event.description!),
                ],
                if (event.program != null) ...[
                  const SizedBox(height: 16),
                  Text(
                    strings.t('eventProgram'),
                    style: Theme.of(context).textTheme.titleMedium,
                  ),
                  const SizedBox(height: 6),
                  Text(event.program!),
                ],
              ],
            ),
          ),
        ),
        if (event.ticketingMode != 'rsvp' && event.ticketTypes.isNotEmpty)
          _ticketPanel(strings, availableTickets, selectedTicket),
        if (event.rsvpEnabled)
          Card(
            child: Padding(
              padding: const EdgeInsets.all(16),
              child: Text(strings.t('eventRsvpInviteOnly')),
            ),
          ),
      ],
    );
  }

  Widget _ticketPanel(
    AppStrings strings,
    List<PublicEventTicketType> availableTickets,
    PublicEventTicketType? selectedTicket,
  ) {
    final order = _order;
    return Card(
      margin: const EdgeInsets.only(top: 12),
      child: Padding(
        padding: const EdgeInsets.all(16),
        child:
            order != null
                ? Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      strings.t('eventOrderSaved'),
                      style: Theme.of(context).textTheme.titleMedium,
                    ),
                    const SizedBox(height: 8),
                    SelectableText(
                      '${strings.t('eventOrderReference')}: ${order.reference}',
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                    Text(
                      '${order.ticketsCount} · ${order.statusLabel} · ${formatMinorPrice(order.totalMinor, order.currency)}',
                    ),
                    if (order.paymentInstructions != null) ...[
                      const SizedBox(height: 8),
                      Text(order.paymentInstructions!),
                    ],
                    const SizedBox(height: 10),
                    TextButton.icon(
                      onPressed:
                          () => Clipboard.setData(
                            ClipboardData(text: order.reference),
                          ),
                      icon: const Icon(Icons.copy),
                      label: Text(strings.t('eventCopyReference')),
                    ),
                  ],
                )
                : availableTickets.isEmpty
                ? Text(strings.t('eventTicketsUnavailable'))
                : Column(
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    Text(
                      strings.t('eventTickets'),
                      style: Theme.of(context).textTheme.titleLarge,
                    ),
                    const SizedBox(height: 12),
                    DropdownButtonFormField<int>(
                      value: selectedTicket?.key,
                      decoration: InputDecoration(
                        labelText: strings.t('eventTicketType'),
                      ),
                      items: [
                        for (final ticket in availableTickets)
                          DropdownMenuItem<int>(
                            value: ticket.key,
                            child: Text(
                              '${ticket.name} · ${ticket.isFree ? strings.t('eventFree') : formatMinorPrice(ticket.priceMinor, ticket.currency)}',
                              overflow: TextOverflow.ellipsis,
                            ),
                          ),
                      ],
                      onChanged:
                          (key) => setState(() {
                            _ticketKey = key;
                            final selected =
                                availableTickets
                                    .where((ticket) => ticket.key == key)
                                    .toList();
                            _quantity =
                                selected.isEmpty
                                    ? 1
                                    : selected.first.minPerOrder;
                            _resetOrderKey();
                          }),
                    ),
                    const SizedBox(height: 10),
                    if (selectedTicket != null)
                      Row(
                        children: [
                          Text(strings.t('eventQuantity')),
                          const Spacer(),
                          IconButton(
                            onPressed:
                                _quantity <= selectedTicket.minPerOrder
                                    ? null
                                    : () => setState(() {
                                      _quantity--;
                                      _resetOrderKey();
                                    }),
                            icon: const Icon(Icons.remove_circle_outline),
                          ),
                          Text('$_quantity'),
                          IconButton(
                            onPressed:
                                _quantity >= selectedTicket.maxPerOrder ||
                                        (selectedTicket.remaining != null &&
                                            _quantity >=
                                                selectedTicket.remaining!)
                                    ? null
                                    : () => setState(() {
                                      _quantity++;
                                      _resetOrderKey();
                                    }),
                            icon: const Icon(Icons.add_circle_outline),
                          ),
                        ],
                      ),
                    TextField(
                      controller: _buyerName,
                      textInputAction: TextInputAction.next,
                      decoration: InputDecoration(
                        labelText: strings.t('eventBuyerName'),
                      ),
                      onChanged: (_) => _resetOrderKey(),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _buyerEmail,
                      keyboardType: TextInputType.emailAddress,
                      textInputAction: TextInputAction.next,
                      decoration: InputDecoration(
                        labelText: strings.t('eventBuyerEmail'),
                      ),
                      onChanged: (_) => _resetOrderKey(),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: _buyerPhone,
                      keyboardType: TextInputType.phone,
                      decoration: InputDecoration(
                        labelText: strings.t('eventBuyerPhone'),
                      ),
                      onChanged: (_) => _resetOrderKey(),
                    ),
                    if (_error != null) ...[
                      const SizedBox(height: 8),
                      Text(
                        _error is EventOrderInputFailure
                            ? strings.t('eventBuyerNameRequired')
                            : strings.t('eventsOrderError'),
                        style: TextStyle(
                          color: Theme.of(context).colorScheme.error,
                        ),
                      ),
                    ],
                    const SizedBox(height: 12),
                    FilledButton(
                      onPressed:
                          selectedTicket == null || _submitting
                              ? null
                              : () => _placeOrder(selectedTicket),
                      child:
                          _submitting
                              ? const SizedBox.square(
                                dimension: 20,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                ),
                              )
                              : Text(strings.t('eventOrderButton')),
                    ),
                    const SizedBox(height: 8),
                    Text(
                      strings.t('eventManualPaymentNotice'),
                      style: Theme.of(context).textTheme.bodySmall,
                    ),
                  ],
                ),
      ),
    );
  }

  Widget _detailLine(IconData icon, String text) => Padding(
    padding: const EdgeInsets.only(top: 6),
    child: Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, size: 18),
        const SizedBox(width: 8),
        Expanded(child: Text(text)),
      ],
    ),
  );

  String? _eventDateLabel(String? raw, String? timezone, AppStrings strings) {
    if (raw == null) return null;
    final dateParts = RegExp(r'^(\d{4})-(\d{2})-(\d{2})T').firstMatch(raw);
    if (dateParts == null) return raw;
    final year = int.tryParse(dateParts.group(1)!);
    final month = int.tryParse(dateParts.group(2)!);
    final day = int.tryParse(dateParts.group(3)!);
    if (year == null || month == null || day == null) return raw;
    // Format the event's own calendar date; DateTime.parse would convert the
    // offset to the visitor's device timezone and could display the prior day.
    final localDate = DateTime.utc(year, month, day);
    final date = DateFormat.yMMMd(strings.locale).format(localDate);
    final time = RegExp(r'T(\d{2}:\d{2})').firstMatch(raw)?.group(1);
    final offset = RegExp(r'(Z|[+-]\d{2}:\d{2})$').firstMatch(raw)?.group(1);
    final timeLabel = [
      time,
      if (offset == 'Z') 'UTC' else if (offset != null) 'UTC$offset',
      timezone,
    ].whereType<String>().where((part) => part.isNotEmpty).join(' · ');
    return timeLabel.isEmpty ? date : '$date · $timeLabel';
  }
}
