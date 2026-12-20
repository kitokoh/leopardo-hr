import 'package:flutter_riverpod/flutter_riverpod.dart';

import '../../journeys/providers/journey_providers.dart';
import '../data/public_fundraising_gateway.dart';

final publicFundraisingGatewayProvider = Provider<PublicFundraisingGateway>(
  (ref) => PublicFundraisingGateway(ref.watch(journeyApiProvider)),
);
