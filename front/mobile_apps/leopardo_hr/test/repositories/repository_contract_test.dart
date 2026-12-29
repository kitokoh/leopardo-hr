import 'package:dio/dio.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:leopardo_core/core/api/api_client.dart';
import 'package:leopardo_core/features/absences/data/absence_repository.dart';
import 'package:leopardo_hr/features/contracts/data/contract_repository.dart';
import 'package:leopardo_core/features/evaluations/data/evaluation_repository.dart';
import 'package:leopardo_core/features/notifications/data/notification_repository.dart';
import 'package:leopardo_core/features/onboarding/data/onboarding_repository.dart';
import 'package:leopardo_core/features/payrolls/data/payroll_repository.dart';
import 'package:leopardo_core/features/salary_advances/data/salary_advance_repository.dart';
import 'package:leopardo_core/features/team/data/employee_repository.dart';

import '../helpers/mobile_test_harness.dart';

class RecordingInterceptor extends Interceptor {
  final requests = <String>[];
  final options = <RequestOptions>[];

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    this.options.add(options);
    requests.add('${options.method} ${options.path}');
    final responseData = options.method == 'POST' &&
            options.path == '/employees'
        ? {
            'data': {
              'id': 44,
              'first_name': 'Amina',
              'last_name': 'Benali',
              'email': 'amina@example.test',
              'status': 'active',
            },
          }
        : options.method == 'POST' && options.path == '/salary-advances'
            ? {
                'data': {
                  'id': 12,
                  'employee_id': 44,
                  'status': 'pending',
                  'amount': 30000,
                  'reason': 'Besoin familial',
                  'repayment_months': 3,
                },
              }
            : options.method == 'DELETE' &&
                    options.path == '/salary-advances/12'
                ? {
                    'data': {
                      'id': 12,
                      'employee_id': 44,
                      'status': 'cancelled',
                      'amount': 30000,
                    },
                  }
                : options.method == 'DELETE' && options.path == '/absences/33'
                    ? {
                        'data': {
                          'id': 33,
                          'employee_id': 44,
                          'absence_type_id': 2,
                          'start_date': '2026-05-26',
                          'end_date': '2026-05-26',
                          'days_count': 1,
                          'status': 'cancelled',
                        },
                      }
                    : options.method == 'PUT' &&
                            options.path == '/absences/33/approve'
                        ? {
                            'data': {
                              'id': 33,
                              'employee_id': 44,
                              'absence_type_id': 2,
                              'start_date': '2026-05-26',
                              'end_date': '2026-05-26',
                              'days_count': 1,
                              'status': 'approved',
                            },
                          }
                        : options.method == 'PUT' &&
                                options.path == '/absences/33/reject'
                            ? {
                                'data': {
                                  'id': 33,
                                  'employee_id': 44,
                                  'absence_type_id': 2,
                                  'start_date': '2026-05-26',
                                  'end_date': '2026-05-26',
                                  'days_count': 1,
                                  'status': 'rejected',
                                  'rejected_reason': 'Solde insuffisant',
                                },
                              }
                            : options.method == 'PUT' &&
                                    options.path ==
                                        '/salary-advances/12/approve'
                                ? {
                                    'data': {
                                      'id': 12,
                                      'employee_id': 44,
                                      'status': 'approved',
                                      'amount': 30000,
                                      'repayment_months': 3,
                                    },
                                  }
                                : options.method == 'PUT' &&
                                        options.path ==
                                            '/salary-advances/12/reject'
                                    ? {
                                        'data': {
                                          'id': 12,
                                          'employee_id': 44,
                                          'status': 'rejected',
                                          'amount': 30000,
                                          'decision_comment':
                                              'Hors politique interne',
                                        },
                                      }
                                    : {'data': <dynamic>[]};
    handler.resolve(
      Response(requestOptions: options, statusCode: 200, data: responseData),
    );
  }
}

class PaginatedContractsInterceptor extends Interceptor {
  final int reportedTotal;
  final options = <RequestOptions>[];

  PaginatedContractsInterceptor({this.reportedTotal = 51});

  @override
  void onRequest(RequestOptions options, RequestInterceptorHandler handler) {
    this.options.add(options);
    final page = int.parse(options.uri.queryParameters['page'] ?? '1');
    final contracts = page == 1
        ? List.generate(50, (index) => _contractJson(index + 1))
        : <Map<String, dynamic>>[_contractJson(51)];
    handler.resolve(
      Response(
        requestOptions: options,
        statusCode: 200,
        data: {
          'data': contracts,
          'meta': {
            'current_page': page,
            'last_page': (reportedTotal / 50).ceil(),
            'per_page': 50,
            'total': reportedTotal,
          },
        },
      ),
    );
  }

  static Map<String, dynamic> _contractJson(int id) => {
        'id': id,
        'employee_id': 44,
        'reference': 'CONTRACT-$id',
        'type': 'cdi',
        'start_date': DateTime.now().toIso8601String().substring(0, 10),
        'base_salary': 55000,
        'currency': 'TRY',
        'status': 'active',
      };
}

ApiClient recordingClient(RecordingInterceptor recorder) {
  final client = ApiClient(FakeSecureStorage(), FakeAppPreferences());
  client.dio.interceptors.insert(0, recorder);
  return client;
}

void main() {
  test('read repositories call the documented mobile API endpoints', () async {
    final recorder = RecordingInterceptor();
    final client = recordingClient(recorder);

    await AbsenceRepository(client).getMyAbsences();
    await PayrollRepository(client).getMyPaySlips();
    await NotificationRepository(client).getMyNotifications();
    await EvaluationRepository(client).getMyEvaluations();
    await ContractRepository(client).getMyContracts();
    await OnboardingRepository(client).getChecklist();
    await PayrollRepository(client).getPaymentDocumentsForPayrollRun(99);

    expect(recorder.requests, [
      'GET /absences',
      'GET /me/pay-slips',
      'GET /notifications',
      'GET /evaluations',
      'GET /me/contracts',
      'GET /onboarding-setup/checklist',
      'GET /payments/99/documents',
    ]);
  });

  test(
    'contract repository reads every page and keeps the server order',
    () async {
      final recorder = PaginatedContractsInterceptor();
      final client = ApiClient(FakeSecureStorage(), FakeAppPreferences());
      client.dio.interceptors.insert(0, recorder);

      final contracts = await ContractRepository(client).getMyContracts();

      expect(
        contracts.map((contract) => contract.id).toList(),
        List<int>.generate(51, (index) => index + 1),
      );
      expect(
        recorder.options
            .map((options) => options.uri.queryParameters['page'])
            .toList(),
        ['1', '2'],
      );
      expect(
        recorder.options.every(
          (options) => options.uri.queryParameters['per_page'] == '50',
        ),
        isTrue,
      );
    },
  );

  test(
    'contract repository rejects a collection whose total is incomplete',
    () async {
      final recorder = PaginatedContractsInterceptor(reportedTotal: 52);
      final client = ApiClient(FakeSecureStorage(), FakeAppPreferences());
      client.dio.interceptors.insert(0, recorder);

      await expectLater(
        ContractRepository(client).getMyContracts(),
        throwsA(isA<FormatException>()),
      );
    },
  );

  test('write repositories keep mutation routes scoped and explicit', () async {
    final recorder = RecordingInterceptor();
    final client = recordingClient(recorder);

    await NotificationRepository(client).markAllAsRead();
    await NotificationRepository(client).markAsRead(7);
    await OnboardingRepository(client).completeStep('first_employee');
    await OnboardingRepository(client).skipStep('company_branding');

    expect(recorder.requests, [
      'POST /notifications/read-all',
      'PATCH /notifications/7/read',
      'PATCH /onboarding-setup/first_employee/complete',
      'PATCH /onboarding-setup/company_branding/skip',
    ]);
  });

  test('employee creation sends HR contract and salary fields', () async {
    final recorder = RecordingInterceptor();
    final client = recordingClient(recorder);

    await EmployeeRepository(client).create(
      firstName: 'Amina',
      lastName: 'Benali',
      email: 'amina@example.test',
      phone: '+213555000111',
      matricule: 'EMP-2026-01',
      contractStart: '2026-05-25',
      salaryType: 'fixed',
      salaryBase: 85000,
      department: 'Operations',
      jobTitle: 'Responsable RH',
      workLocation: 'Alger',
      sendInvitation: true,
    );

    final request = recorder.options.single;
    final data = (request.data as Map).cast<String, dynamic>();
    final extra = (data['extra_data'] as Map).cast<String, dynamic>();

    expect(recorder.requests, ['POST /employees']);
    expect(data['contract_start'], '2026-05-25');
    expect(data['salary_type'], 'fixed');
    expect(data['salary_base'], 85000);
    expect(data['matricule'], 'EMP-2026-01');
    expect(extra['department'], 'Operations');
    expect(extra['job_title'], 'Responsable RH');
    expect(extra['work_location'], 'Alger');
  });

  test('salary advance request posts repayment plan fields', () async {
    final recorder = RecordingInterceptor();
    final client = recordingClient(recorder);

    await SalaryAdvanceRepository(client).requestAdvance(
      amount: 30000,
      repaymentMonths: 3,
      reason: 'Besoin familial',
    );

    final data = (recorder.options.single.data as Map).cast<String, dynamic>();
    expect(recorder.requests, ['POST /salary-advances']);
    expect(data['amount'], 30000);
    expect(data['repayment_months'], 3);
    expect(data['reason'], 'Besoin familial');
  });

  test('employee self-service cancellation routes stay explicit', () async {
    final recorder = RecordingInterceptor();
    final client = recordingClient(recorder);

    await AbsenceRepository(client).cancelAbsence(33);
    await SalaryAdvanceRepository(client).cancelAdvance(12);

    expect(recorder.requests, [
      'DELETE /absences/33',
      'DELETE /salary-advances/12',
    ]);
  });

  test(
    'manager decision routes for absences and advances stay explicit',
    () async {
      final recorder = RecordingInterceptor();
      final client = recordingClient(recorder);

      await AbsenceRepository(client).approveAbsence(33);
      await AbsenceRepository(
        client,
      ).rejectAbsence(absenceId: 33, reason: 'Solde insuffisant');
      await SalaryAdvanceRepository(
        client,
      ).approveAdvance(advanceId: 12, repaymentMonths: 3);
      await SalaryAdvanceRepository(
        client,
      ).rejectAdvance(advanceId: 12, comment: 'Hors politique interne');

      expect(recorder.requests, [
        'PUT /absences/33/approve',
        'PUT /absences/33/reject',
        'PUT /salary-advances/12/manager-approve',
        'PUT /salary-advances/12/reject',
      ]);

      expect(recorder.options[1].data, {
        'rejected_reason': 'Solde insuffisant',
      });
      expect(recorder.options[2].data, {'repayment_months': 3});
      expect(recorder.options[3].data, {
        'decision_comment': 'Hors politique interne',
      });
    },
  );
}
