import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/models/production.dart';

void main() {
  group('ProductionWorkOrder model', () {
    test('fromJson maps the resource fields', () {
      final order = ProductionWorkOrder.fromJson({
        'id': 12,
        'reference': 'OF-2026-000012',
        'product_label': 'Table chene 120cm',
        'quantity': 4,
        'status': 'in_progress',
        'status_label': 'En production',
        'progress': {'required_total': 5, 'required_done': 2, 'percent': 40},
        'materials_covered': true,
        'quality_passed': false,
        'allowed_transitions': ['release'],
        'tasks': [
          {
            'id': 90,
            'work_order_id': 12,
            'label': 'Decoupe',
            'kind': 'preparation',
            'status': 'todo',
            'is_required': true,
            'is_mine': true,
          },
        ],
        'material_requirements': [
          {
            'id': 3,
            'material_label': 'Chene massif',
            'quantity_required': 8,
            'quantity_available': 10,
            'quantity_covered': 8,
            'shortfall': 0,
            'status': 'covered',
          },
        ],
      });

      expect(order.id, 12);
      expect(order.reference, 'OF-2026-000012');
      expect(order.productLabel, 'Table chene 120cm');
      expect(order.quantity, 4);
      expect(order.status, ProductionWorkOrderStatus.inProgress);
      expect(order.progress?.percent, 40);
      expect(order.materialsCovered, isTrue);
      expect(order.qualityPassed, isFalse);
      expect(order.allowedTransitions, ['release']);
      expect(order.tasks, hasLength(1));
      expect(order.tasks.first.isMine, isTrue);
      expect(order.materialRequirements.first.isCovered, isTrue);
    });

    test('myOpenTasks keeps only mine and not done', () {
      final order = ProductionWorkOrder.fromJson({
        'id': 1,
        'reference': 'OF-1',
        'product_label': 'P',
        'quantity': 1,
        'status': 'planned',
        'tasks': [
          {
            'id': 1,
            'work_order_id': 1,
            'label': 'A',
            'kind': 'x',
            'status': 'todo',
            'is_required': true,
            'is_mine': true,
          },
          {
            'id': 2,
            'work_order_id': 1,
            'label': 'B',
            'kind': 'x',
            'status': 'done',
            'is_required': true,
            'is_mine': true,
          },
          {
            'id': 3,
            'work_order_id': 1,
            'label': 'C',
            'kind': 'x',
            'status': 'todo',
            'is_required': true,
            'is_mine': false,
          },
        ],
      });

      expect(order.myOpenTasks.map((t) => t.id), [1]);
    });

    test('unknown status is not silently mapped to a real one', () {
      final order = ProductionWorkOrder.fromJson({
        'id': 1,
        'reference': 'OF-1',
        'product_label': 'P',
        'quantity': 1,
        'status': 'something_new',
      });

      expect(order.status, ProductionWorkOrderStatus.unknown);
    });

    test('canStart / canRelease follow allowed_transitions', () {
      final order = ProductionWorkOrder.fromJson({
        'id': 1,
        'reference': 'OF-1',
        'product_label': 'P',
        'quantity': 1,
        'status': 'planned',
        'allowed_transitions': ['start'],
      });

      expect(order.canStart, isTrue);
      expect(order.canRelease, isFalse);
    });
  });

  group('ProductionProducerState', () {
    test('is_producer false is a normal state, not an error', () {
      final state = ProductionProducerState.fromJson({'is_producer': false});
      expect(state.isProducer, isFalse);
    });
  });

  group('ProductionAvailability', () {
    test('parses shortages', () {
      final availability = ProductionAvailability.fromJson({
        'availability': 'make_to_order_awaiting_materials',
        'requires_work_order': true,
        'requires_purchasing': true,
        'reason': 'Matiere manquante',
        'shortages': [
          {
            'material': 'Chene',
            'required': 8,
            'available': 3,
            'shortfall': 5,
            'unit': 'm2',
          },
        ],
      });

      expect(availability.requiresPurchasing, isTrue);
      expect(availability.shortages.single.shortfall, 5);
    });
  });
}
