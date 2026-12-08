import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/models/farm.dart';

void main() {
  group('FarmDashboard', () {
    test('reads section counters from the real payload shape', () {
      final dashboard = FarmDashboard.fromJson({
        'generated_at': '2026-12-08T10:00:00Z',
        'enabled_capabilities': ['livestock', 'crops'],
        'sections': {
          'livestock': {
            'batches': 3,
            'present_head': 120,
            'health_reminders_due': 2,
            'state': 'ok',
          },
          'today_operations': {'count': 4},
          'late_operations': {'count': 1},
          'parcels': {'count': 7},
        },
      });

      expect(dashboard.livestockBatches, 3);
      expect(dashboard.presentHead, 120);
      expect(dashboard.healthRemindersDue, 2);
      expect(dashboard.todayOperations, 4);
      expect(dashboard.lateOperations, 1);
      expect(dashboard.parcels, 7);
      expect(dashboard.enabledCapabilities, ['livestock', 'crops']);
    });

    test('missing sections stay null instead of a fake zero', () {
      final dashboard = FarmDashboard.fromJson({'generated_at': 'x'});
      expect(dashboard.livestockBatches, isNull);
      expect(dashboard.todayOperations, isNull);
    });

    test('empty_state is surfaced', () {
      final dashboard = FarmDashboard.fromJson({
        'empty_state': {'code': 'no_farm', 'next_action': 'Creer une parcelle'},
      });
      expect(dashboard.emptyStateCode, 'no_farm');
      expect(dashboard.emptyStateNextAction, 'Creer une parcelle');
    });
  });

  group('FarmLivestockSummary', () {
    test('partial costs are never reported as complete', () {
      final summary = FarmLivestockSummary.fromJson({
        'present_head_count_by_species': {'bovin': 40, 'ovin': 12},
        'costs': {'total_known': '1200.00', 'is_complete': false},
      });

      expect(summary.presentHeadBySpecies['bovin'], 40);
      expect(summary.costsComplete, isFalse);
    });

    test('absent costs block is unknown, not complete', () {
      final summary = FarmLivestockSummary.fromJson({});
      expect(summary.costsComplete, isNull);
    });
  });

  group('FarmOperation / FarmParcel', () {
    test('parse operation fields', () {
      final op = FarmOperation.fromJson({
        'id': 5,
        'title': 'Traite du matin',
        'op_type': 'milking',
        'priority': 'high',
      });
      expect(op.title, 'Traite du matin');
      expect(op.priority, 'high');
    });

    test('parse parcel fields', () {
      final parcel = FarmParcel.fromJson({'id': 2, 'name': 'Parcelle Nord'});
      expect(parcel.name, 'Parcelle Nord');
    });
  });
}
