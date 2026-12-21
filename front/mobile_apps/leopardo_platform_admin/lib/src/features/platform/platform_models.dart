class PlatformAdminUser {
  const PlatformAdminUser({
    required this.id,
    required this.name,
    required this.email,
    required this.twoFactorEnabled,
  });

  final int id;
  final String name;
  final String email;
  final bool twoFactorEnabled;

  factory PlatformAdminUser.fromJson(Map<String, dynamic> json) {
    return PlatformAdminUser(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? 'Super admin',
      email: json['email']?.toString() ?? '',
      twoFactorEnabled: json['two_fa_enabled'] == true,
    );
  }
}

class PlatformCompany {
  const PlatformCompany({
    required this.id,
    required this.name,
    required this.status,
    required this.country,
    required this.currency,
    required this.plan,
    required this.createdAt,
  });

  final String id;
  final String name;
  final String status;
  final String country;
  final String currency;
  final String plan;
  final String createdAt;

  factory PlatformCompany.fromJson(Map<String, dynamic> json) {
    final data = (json['company'] as Map?)?.cast<String, dynamic>() ?? json;
    final planValue = data['plan'];
    final planName = data['plan_name'];

    return PlatformCompany(
      id: data['id']?.toString() ?? '',
      name: data['name']?.toString() ?? data['company_name']?.toString() ?? '-',
      status: data['status']?.toString() ?? 'unknown',
      country: data['country']?.toString() ?? '--',
      currency: data['currency']?.toString() ?? '--',
      plan: planValue is Map
          ? planValue['name']?.toString() ?? 'Plan'
          : planName?.toString() ?? planValue?.toString() ?? 'Plan',
      createdAt: data['created_at']?.toString() ?? '',
    );
  }

  factory PlatformCompany.fromProvisioningResponse(Map<String, dynamic> json) {
    final data = (json['data'] as Map?)?.cast<String, dynamic>() ?? json;
    final company = (data['company'] as Map?)?.cast<String, dynamic>() ?? data;
    final planValue = company['plan'];

    return PlatformCompany(
      id: company['id']?.toString() ?? '',
      name:
          company['name']?.toString() ??
          company['company_name']?.toString() ??
          '-',
      status: company['status']?.toString() ?? 'unknown',
      country: company['country']?.toString() ?? '--',
      currency: company['currency']?.toString() ?? '--',
      plan: planValue is Map
          ? planValue['name']?.toString() ?? 'Plan'
          : company['plan_name']?.toString() ??
                company['plan']?.toString() ??
                'Plan',
      createdAt: company['created_at']?.toString() ?? '',
    );
  }
}

class PlatformCountryDefault {
  const PlatformCountryDefault({
    required this.country,
    required this.label,
    required this.language,
    required this.currency,
    required this.timezone,
  });

  final String country;
  final String label;
  final String language;
  final String currency;
  final String timezone;

  factory PlatformCountryDefault.fromJson(Map<String, dynamic> json) {
    return PlatformCountryDefault(
      country: json['country']?.toString().toUpperCase() ?? 'DZ',
      label: json['label']?.toString() ?? 'Algerie',
      language: json['language']?.toString() ?? 'fr',
      currency: json['currency']?.toString() ?? '--',
      timezone: json['timezone']?.toString() ?? '--',
    );
  }
}

class PlatformCompanyHealth {
  const PlatformCompanyHealth({
    required this.companyName,
    required this.status,
    required this.country,
    required this.timezone,
    required this.planName,
    required this.healthScore,
    required this.riskLevel,
    required this.activeEmployees,
    required this.totalEmployees,
    required this.attendanceLogs30d,
    required this.criticalAnomalies30d,
    required this.onboardingProgress,
    required this.nextActions,
  });

  final String companyName;
  final String status;
  final String country;
  final String timezone;
  final String planName;
  final int healthScore;
  final String riskLevel;
  final int activeEmployees;
  final int totalEmployees;
  final int attendanceLogs30d;
  final int criticalAnomalies30d;
  final int onboardingProgress;
  final List<String> nextActions;

  factory PlatformCompanyHealth.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map?)?.cast<String, dynamic>() ?? json;
    final company = (data['company'] as Map?)?.cast<String, dynamic>() ?? {};
    final plan = (data['plan'] as Map?)?.cast<String, dynamic>() ?? {};
    final adoption = (data['adoption'] as Map?)?.cast<String, dynamic>() ?? {};
    final employees =
        (adoption['employees'] as Map?)?.cast<String, dynamic>() ?? {};
    final attendance =
        (adoption['attendance'] as Map?)?.cast<String, dynamic>() ?? {};
    final anomalies =
        (adoption['anomalies'] as Map?)?.cast<String, dynamic>() ?? {};
    final onboarding =
        (adoption['onboarding'] as Map?)?.cast<String, dynamic>() ?? {};
    final actions = data['next_actions'];

    return PlatformCompanyHealth(
      companyName: company['name']?.toString() ?? 'Client',
      status: company['status']?.toString() ?? 'unknown',
      country: company['country']?.toString() ?? '--',
      timezone: company['timezone']?.toString() ?? '--',
      planName: plan['name']?.toString() ?? 'Plan',
      healthScore: (adoption['health_score'] as num?)?.toInt() ?? 0,
      riskLevel: adoption['risk_level']?.toString() ?? 'unknown',
      activeEmployees: (employees['active'] as num?)?.toInt() ?? 0,
      totalEmployees: (employees['total'] as num?)?.toInt() ?? 0,
      attendanceLogs30d: (attendance['logs_30d'] as num?)?.toInt() ?? 0,
      criticalAnomalies30d: (anomalies['critical_30d'] as num?)?.toInt() ?? 0,
      onboardingProgress:
          (onboarding['progress_percent'] as num?)?.toInt() ?? 0,
      nextActions: actions is List
          ? actions
                .whereType<Map>()
                .map((item) => item['label']?.toString() ?? '')
                .where((label) => label.isNotEmpty)
                .toList()
          : const [],
    );
  }
}

class PlatformCompanySubscription {
  const PlatformCompanySubscription({
    required this.planId,
    required this.status,
    required this.planName,
    required this.currency,
    required this.monthlyPrice,
    required this.maxEmployees,
    required this.subscriptionEnd,
  });

  final int planId;
  final String status;
  final String planName;
  final String currency;
  final num monthlyPrice;
  final int? maxEmployees;
  final String? subscriptionEnd;

  factory PlatformCompanySubscription.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map?)?.cast<String, dynamic>() ?? json;
    final plan = (data['plan'] as Map?)?.cast<String, dynamic>() ?? {};

    return PlatformCompanySubscription(
      planId: (plan['id'] as num?)?.toInt() ?? 0,
      status: data['status']?.toString() ?? 'unknown',
      planName: plan['name']?.toString() ?? 'Plan',
      currency: data['currency']?.toString() ?? '--',
      monthlyPrice: plan['price_monthly'] as num? ?? 0,
      maxEmployees: (plan['max_employees'] as num?)?.toInt(),
      subscriptionEnd: data['subscription_end']?.toString(),
    );
  }
}

class PlatformPlan {
  const PlatformPlan({
    required this.id,
    required this.name,
    required this.monthlyPrice,
    required this.yearlyPrice,
    required this.maxEmployees,
    required this.isActive,
  });

  final int id;
  final String name;
  final num monthlyPrice;
  final num yearlyPrice;
  final int? maxEmployees;
  final bool isActive;

  factory PlatformPlan.fromJson(Map<String, dynamic> json) {
    return PlatformPlan(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: json['name']?.toString() ?? 'Plan',
      monthlyPrice: json['price_monthly'] as num? ?? 0,
      yearlyPrice: json['price_yearly'] as num? ?? 0,
      maxEmployees: (json['max_employees'] as num?)?.toInt(),
      isActive: json['is_active'] == true,
    );
  }
}

class PlatformCompanyFeatures {
  const PlatformCompanyFeatures({
    required this.active,
    required this.knownModules,
  });

  final Map<String, bool> active;
  final List<String> knownModules;

  factory PlatformCompanyFeatures.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map?)?.cast<String, dynamic>() ?? json;
    final features = (data['features'] as Map?)?.cast<String, dynamic>() ?? {};
    final modules = data['known_modules'];

    return PlatformCompanyFeatures(
      active: features.map((key, value) => MapEntry(key, value == true)),
      knownModules: modules is List
          ? modules.map((item) => item.toString()).toList()
          : features.keys.toList(),
    );
  }
}

class PlatformCompanyRequest {
  const PlatformCompanyRequest({
    required this.id,
    required this.companyName,
    required this.status,
    required this.country,
    required this.city,
    required this.email,
  });

  final int id;
  final String companyName;
  final String status;
  final String country;
  final String city;
  final String email;

  factory PlatformCompanyRequest.fromJson(Map<String, dynamic> json) {
    return PlatformCompanyRequest(
      id: (json['id'] as num?)?.toInt() ?? 0,
      companyName: json['company_name']?.toString() ?? '-',
      status: json['status']?.toString() ?? 'pending',
      country: json['country']?.toString() ?? '--',
      city: json['city']?.toString() ?? '',
      email: json['email']?.toString() ?? '',
    );
  }
}

class PlatformMetrics {
  const PlatformMetrics({
    required this.totalCompanies,
    required this.activeCompanies,
    required this.trialCompanies,
    required this.mrr,
    required this.arr,
  });

  final int totalCompanies;
  final int activeCompanies;
  final int trialCompanies;
  final num mrr;
  final num arr;

  factory PlatformMetrics.fromJson(Map<String, dynamic> json) {
    final companies =
        (json['companies'] as Map?)?.cast<String, dynamic>() ?? {};
    final revenue = (json['revenue'] as Map?)?.cast<String, dynamic>() ?? {};
    return PlatformMetrics(
      totalCompanies: (companies['total'] as num?)?.toInt() ?? 0,
      activeCompanies: (companies['active'] as num?)?.toInt() ?? 0,
      trialCompanies: (companies['trial'] as num?)?.toInt() ?? 0,
      mrr: revenue['mrr'] as num? ?? 0,
      arr: revenue['arr'] as num? ?? 0,
    );
  }
}

// ---------------------------------------------------------------------------
// Support Tickets (#3912)
// ---------------------------------------------------------------------------

class PlatformSupportTicket {
  const PlatformSupportTicket({
    required this.id,
    required this.subject,
    required this.status,
    required this.priority,
    required this.companyName,
    required this.messagesCount,
    required this.lastMessageAt,
    required this.createdAt,
    this.assignedTo,
  });

  final int id;
  final String subject;
  final String status;
  final String priority;
  final String companyName;
  final int messagesCount;
  final String lastMessageAt;
  final String createdAt;
  final String? assignedTo;

  factory PlatformSupportTicket.fromJson(Map<String, dynamic> json) {
    final company = (json['company'] as Map?)?.cast<String, dynamic>() ?? {};
    final assigned = (json['assigned_super_admin'] as Map?)
        ?.cast<String, dynamic>();
    return PlatformSupportTicket(
      id: (json['id'] as num?)?.toInt() ?? 0,
      subject: json['subject']?.toString() ?? '-',
      status: json['status']?.toString() ?? 'open',
      priority: json['priority']?.toString() ?? 'normal',
      companyName:
          company['name']?.toString() ?? json['company_id']?.toString() ?? '-',
      messagesCount: (json['messages_count'] as num?)?.toInt() ?? 0,
      lastMessageAt:
          json['last_message_at']?.toString() ??
          json['created_at']?.toString() ??
          '',
      createdAt: json['created_at']?.toString() ?? '',
      assignedTo: assigned?['name']?.toString(),
    );
  }
}

class PlatformSupportTicketDetail {
  const PlatformSupportTicketDetail({
    required this.ticket,
    required this.messages,
  });

  final PlatformSupportTicket ticket;
  final List<PlatformTicketMessage> messages;

  factory PlatformSupportTicketDetail.fromJson(Map<String, dynamic> json) {
    final data = (json['data'] as Map?)?.cast<String, dynamic>() ?? json;
    final ticket = PlatformSupportTicket.fromJson(data);
    final msgs = data['messages'];
    return PlatformSupportTicketDetail(
      ticket: ticket,
      messages: msgs is List
          ? msgs
                .whereType<Map>()
                .map(
                  (m) =>
                      PlatformTicketMessage.fromJson(m.cast<String, dynamic>()),
                )
                .toList()
          : const [],
    );
  }
}

class PlatformTicketMessage {
  const PlatformTicketMessage({
    required this.id,
    required this.body,
    required this.authorName,
    required this.authorType,
    required this.createdAt,
  });

  final int id;
  final String body;
  final String authorName;
  final String authorType;
  final String createdAt;

  bool get isSuperAdmin => authorType == 'super_admin';

  factory PlatformTicketMessage.fromJson(Map<String, dynamic> json) {
    final author = (json['author'] as Map?)?.cast<String, dynamic>() ?? {};
    return PlatformTicketMessage(
      id: (json['id'] as num?)?.toInt() ?? 0,
      body: json['body']?.toString() ?? '',
      authorName:
          author['name']?.toString() ??
          '${author['first_name'] ?? ''} ${author['last_name'] ?? ''}'.trim(),
      authorType: json['author_type']?.toString() ?? 'employee',
      createdAt: json['created_at']?.toString() ?? '',
    );
  }
}

// ---------------------------------------------------------------------------
// Edge Nodes (#3912)
// ---------------------------------------------------------------------------

class PlatformEdgeNode {
  const PlatformEdgeNode({
    required this.id,
    required this.companyName,
    required this.status,
    required this.version,
    required this.lastSyncAt,
    required this.employeesCount,
  });

  final String id;
  final String companyName;
  final String status;
  final String version;
  final String lastSyncAt;
  final int employeesCount;

  bool get isOnline => status == 'online' || status == 'active';

  factory PlatformEdgeNode.fromJson(Map<String, dynamic> json) {
    final company = (json['company'] as Map?)?.cast<String, dynamic>() ?? {};
    return PlatformEdgeNode(
      id: json['node_id']?.toString() ?? json['id']?.toString() ?? '-',
      companyName:
          company['name']?.toString() ?? json['company_id']?.toString() ?? '-',
      status: json['status']?.toString() ?? 'unknown',
      version: json['version']?.toString() ?? '-',
      lastSyncAt:
          json['last_sync_at']?.toString() ??
          json['updated_at']?.toString() ??
          '',
      employeesCount: (json['employees_count'] as num?)?.toInt() ?? 0,
    );
  }
}

// ---------------------------------------------------------------------------
// Payment gateways and platform connectors
// ---------------------------------------------------------------------------

class PlatformSecretStatus {
  const PlatformSecretStatus({required this.configured, this.mask});

  final bool configured;
  final String? mask;

  factory PlatformSecretStatus.fromJson(dynamic value) {
    final json = value is Map
        ? value.cast<String, dynamic>()
        : <String, dynamic>{};
    return PlatformSecretStatus(
      configured: json['configured'] == true || json['configured'] == 1,
      mask: json['mask']?.toString(),
    );
  }
}

class PlatformPaymentGateway {
  const PlatformPaymentGateway({
    required this.gateway,
    required this.mode,
    required this.isActive,
    required this.source,
    required this.config,
    required this.secrets,
  });

  final String gateway;
  final String mode;
  final bool isActive;
  final String source;
  final Map<String, dynamic> config;
  final Map<String, PlatformSecretStatus> secrets;

  factory PlatformPaymentGateway.fromJson(Map<String, dynamic> json) {
    final configValue = json['config'];
    final secretsValue = json['secrets'];
    final secretMap = secretsValue is Map
        ? secretsValue.cast<String, dynamic>()
        : <String, dynamic>{};

    return PlatformPaymentGateway(
      gateway: json['gateway']?.toString() ?? '',
      mode: json['mode']?.toString() ?? 'test',
      isActive: json['is_active'] == true || json['is_active'] == 1,
      source: json['source']?.toString() ?? 'none',
      config: configValue is Map
          ? configValue.cast<String, dynamic>()
          : <String, dynamic>{},
      secrets: secretMap.map(
        (key, value) => MapEntry(key, PlatformSecretStatus.fromJson(value)),
      ),
    );
  }
}

class PlatformConnectorField {
  const PlatformConnectorField({
    required this.key,
    required this.label,
    required this.type,
    required this.required,
    required this.secret,
    required this.options,
    required this.optionLabels,
    this.placeholder,
    this.help,
  });

  final String key;
  final String label;
  final String type;
  final bool required;
  final bool secret;
  final List<String> options;
  final Map<String, String> optionLabels;
  final String? placeholder;
  final String? help;

  factory PlatformConnectorField.fromJson(Map<String, dynamic> json) {
    final rawOptions = json['options'];
    final options = <String>[];
    final optionLabels = <String, String>{};
    if (rawOptions is List) {
      for (final rawOption in rawOptions) {
        if (rawOption is Map) {
          final item = rawOption.cast<String, dynamic>();
          final value = (item['value'] ?? item['key'] ?? item['label'] ?? '')
              .toString();
          if (value.isNotEmpty) {
            options.add(value);
            optionLabels[value] = (item['label'] ?? value).toString();
          }
        } else if (rawOption.toString().isNotEmpty) {
          final value = rawOption.toString();
          options.add(value);
          optionLabels[value] = value;
        }
      }
    }

    return PlatformConnectorField(
      key: json['key']?.toString() ?? '',
      label: json['label']?.toString() ?? json['key']?.toString() ?? '',
      type: json['type']?.toString() ?? 'text',
      required: json['required'] == true || json['required'] == 1,
      secret: json['secret'] == true || json['secret'] == 1,
      options: options,
      optionLabels: optionLabels,
      placeholder: json['placeholder']?.toString(),
      help: json['help']?.toString(),
    );
  }
}

class PlatformConnectorType {
  const PlatformConnectorType({
    required this.key,
    required this.label,
    required this.category,
    required this.provider,
    required this.docsUrl,
    required this.fields,
  });

  final String key;
  final String label;
  final String category;
  final String provider;
  final String? docsUrl;
  final List<PlatformConnectorField> fields;

  factory PlatformConnectorType.fromJson(Map<String, dynamic> json) {
    final rawFields = json['fields'];
    return PlatformConnectorType(
      key: json['key']?.toString() ?? '',
      label: json['label']?.toString() ?? json['key']?.toString() ?? '',
      category: json['category']?.toString() ?? '',
      provider: json['provider']?.toString() ?? '',
      docsUrl: json['docs_url']?.toString(),
      fields: rawFields is List
          ? rawFields
                .whereType<Map>()
                .map(
                  (field) => PlatformConnectorField.fromJson(
                    field.cast<String, dynamic>(),
                  ),
                )
                .toList()
          : const [],
    );
  }
}

class PlatformConnectorConnection {
  const PlatformConnectorConnection({
    required this.id,
    required this.catalogKey,
    required this.label,
    required this.status,
    required this.config,
    required this.secrets,
    required this.isDefault,
    this.lastCheckStatus,
    this.lastCheckedAt,
  });

  final int id;
  final String catalogKey;
  final String label;
  final String status;
  final Map<String, dynamic> config;
  final Map<String, PlatformSecretStatus> secrets;
  final bool isDefault;
  final String? lastCheckStatus;
  final String? lastCheckedAt;

  factory PlatformConnectorConnection.fromJson(Map<String, dynamic> json) {
    final configValue = json['config'];
    final secretValue = json['secrets'];
    final secretMap = secretValue is Map
        ? secretValue.cast<String, dynamic>()
        : <String, dynamic>{};

    return PlatformConnectorConnection(
      id: (json['id'] as num?)?.toInt() ?? 0,
      catalogKey: json['catalog_key']?.toString() ?? '',
      label: json['label']?.toString() ?? '',
      status: json['status']?.toString() ?? 'draft',
      config: configValue is Map
          ? configValue.cast<String, dynamic>()
          : <String, dynamic>{},
      secrets: secretMap.map(
        (key, value) => MapEntry(key, PlatformSecretStatus.fromJson(value)),
      ),
      isDefault: json['is_default'] == true || json['is_default'] == 1,
      lastCheckStatus: json['last_check_status']?.toString(),
      lastCheckedAt: json['last_checked_at']?.toString(),
    );
  }
}
