import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/api/api_payload.dart';
import 'package:leopardo_core/models/contract.dart';

class ContractRepository {
  final ApiClient apiClient;

  ContractRepository(this.apiClient);

  static const _readTimeout = Duration(seconds: 8);
  static const _perPage = 50;

  Future<List<Contract>> getMyContracts() async {
    final firstPage = await _requestPage(1);
    final firstMeta = _pageMeta(firstPage);

    // Older API versions return the complete collection without pagination
    // metadata. Keep that response compatible while new servers serve pages.
    if (firstMeta == null) return _contractsFrom(firstPage);

    final total = _requiredMetaInt(firstMeta, 'total');
    final lastPage = _requiredMetaInt(firstMeta, 'last_page');
    if (total < 0 ||
        lastPage < 1 ||
        _requiredMetaInt(firstMeta, 'current_page') != 1) {
      throw const FormatException('Invalid contract pagination metadata');
    }

    final contracts = <Contract>[];
    final seenIds = <int>{};
    for (var page = 1; page <= lastPage; page++) {
      final payload = page == 1 ? firstPage : await _requestPage(page);
      final meta = _pageMeta(payload);
      if (meta == null ||
          _requiredMetaInt(meta, 'current_page') != page ||
          _requiredMetaInt(meta, 'last_page') != lastPage ||
          _requiredMetaInt(meta, 'total') != total) {
        throw const FormatException(
          'Contract collection changed during pagination',
        );
      }

      for (final contract in _contractsFrom(payload)) {
        if (!seenIds.add(contract.id)) {
          throw const FormatException('Duplicate contract across pages');
        }
        contracts.add(contract);
      }
    }

    if (contracts.length != total) {
      throw const FormatException('Incomplete contract collection');
    }

    return contracts;
  }

  Future<dynamic> _requestPage(int page) async {
    final response = await apiClient.requestWithRetry<dynamic>(
      '/me/contracts',
      queryParameters: {'page': page, 'per_page': _perPage},
      maxRetriesOverride: 0,
      timeoutOverride: _readTimeout,
    );
    return response.data;
  }

  Map<String, dynamic>? _pageMeta(dynamic payload) {
    if (payload is! Map || payload['meta'] == null) return null;
    final meta = payload['meta'];
    if (meta is! Map) {
      throw const FormatException('Invalid contract pagination metadata');
    }
    return meta.cast<String, dynamic>();
  }

  int _requiredMetaInt(Map<String, dynamic> meta, String key) {
    final value = meta[key];
    if (value is! int) {
      throw const FormatException('Invalid contract pagination metadata');
    }
    return value;
  }

  List<Contract> _contractsFrom(dynamic payload) {
    return extractDataList(payload)
        .map((item) {
          if (item is! Map) throw const FormatException('Invalid contract row');
          return Contract.fromJson(item.cast<String, dynamic>());
        })
        .toList(growable: false);
  }
}
