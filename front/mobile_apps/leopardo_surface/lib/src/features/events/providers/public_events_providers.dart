import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../journeys/providers/journey_providers.dart';
import '../data/public_events_gateway.dart';

final publicEventsGatewayProvider = Provider<PublicEventsGateway>(
  (ref) => PublicEventsGateway(ref.watch(journeyApiProvider)),
);
