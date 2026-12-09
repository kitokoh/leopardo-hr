import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/core/api/api_payload.dart';

class OrgNode {
  final int id;
  final String name;
  final String? position;
  final String? department;
  final String? photoUrl;
  final int? parentId;
  final List<OrgNode> children;

  OrgNode({
    required this.id,
    required this.name,
    this.position,
    this.department,
    this.photoUrl,
    this.parentId,
    this.children = const [],
  });

  factory OrgNode.fromJson(Map<String, dynamic> json) {
    final childrenJson = json['children'] as List? ?? [];
    // #10453 : `json['name'] ?? '${first} ${last}'` ne se declenche que si
    // `name` est ABSENT — un `name` present mais vide (`""` ou `"   "`)
    // restait vide et l'avatar affichait silencieusement `'?'`. On rogne
    // d'abord, puis on compose a partir de first_name/last_name si le
    // resultat est vide, afin de ne jamais perdre un nom disponible.
    final candidate = (json['name'] ?? '').toString().trim();
    final composed =
        '${json['first_name'] ?? ''} ${json['last_name'] ?? ''}'.trim();
    return OrgNode(
      id: json['id'] as int,
      name: candidate.isNotEmpty ? candidate : composed,
      position: json['position']?.toString(),
      department: json['department']?.toString(),
      photoUrl: json['photo_url']?.toString(),
      parentId: json['parent_id'] as int?,
      children: childrenJson
          .map((c) => OrgNode.fromJson(c as Map<String, dynamic>))
          .toList(),
    );
  }
}

class OrganigrammeRepository {
  final ApiClient apiClient;

  OrganigrammeRepository(this.apiClient);

  Future<List<OrgNode>> getOrgChart() async {
    final response = await apiClient.requestWithRetry(
      '/org-chart',
      timeoutOverride: const Duration(seconds: 10),
    );
    final items = extractDataList(response.data);
    return items
        .whereType<Map>()
        .map((e) => OrgNode.fromJson(e.cast<String, dynamic>()))
        .toList();
  }

  Future<List<OrgNode>> getDepartmentHierarchy(int departmentId) async {
    final response = await apiClient.requestWithRetry(
      '/departments/$departmentId/hierarchy',
      timeoutOverride: const Duration(seconds: 10),
    );
    final items = extractDataList(response.data);
    return items
        .whereType<Map>()
        .map((e) => OrgNode.fromJson(e.cast<String, dynamic>()))
        .toList();
  }
}
