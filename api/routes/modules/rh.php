<?php

declare(strict_types=1);

/**
 * Routes RH — modules 1-7 complets.
 * APV L.08 — Un module = un route group Laravel.
 *
 * Namespaces migrés vers App\Modules\* (nouvelle architecture modulaire).
 */

// ── Modules migrés ─────────────────────────────────────────────────────────────
use App\Core\Tenant\Interfaces\Api\V1\Controllers\ResourceCatalogController;
use App\Modules\Attendance\Interfaces\Api\V1\Controllers\AttendanceController;
use App\Modules\Attendance\Interfaces\Api\V1\Controllers\BiometricEnrollmentController;
use App\Modules\Attendance\Interfaces\Api\V1\Controllers\KioskController;
use App\Modules\Attendance\Interfaces\Api\V1\Controllers\KioskEnrollmentController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\CareerEventController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\DepartmentController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\DepartureController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\DepartureNoticeController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\EmployeeController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\EmployeeImportController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\EmployeeModuleGrantController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\EmployeeResourceAssignmentController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\EmployeeVerticalPermissionController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\EvaluationController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\InvitationController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\MeController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\OnboardingQrController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\PositionController;
use App\Modules\HR\Interfaces\Api\V1\Controllers\SiteController;
use App\Modules\Notification\Interfaces\Api\V1\Controllers\AnnouncementController;
use App\Modules\Notification\Interfaces\Api\V1\Controllers\ConversationController;
use App\Modules\Notification\Interfaces\Api\V1\Controllers\ConversationModerationController;
use App\Modules\Notification\Interfaces\Api\V1\Controllers\NotificationController;
use App\Modules\Notification\Interfaces\Api\V1\Controllers\PublicConversationInboxController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\EndOfContractController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\EstimationController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\LedgerController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\PayrollController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\PayrollCycleController;
use App\Modules\Payroll\Interfaces\Api\V1\Controllers\SalaryAdvanceController;
use App\Modules\Planning\Interfaces\Api\V1\Controllers\ProjectController;
use App\Modules\Planning\Interfaces\Api\V1\Controllers\ScheduleController;
use App\Modules\Planning\Interfaces\Api\V1\Controllers\TaskController;
use App\Support\Routing\ModuleRoutes;
use Illuminate\Support\Facades\Route;

ModuleRoutes::tenantModule('', function (): void {

    // ── Employees ─────────────────────────────────────────────────────────────
    Route::get('/employees', [EmployeeController::class, 'index']);
    // Famille `/stats` homogène (cf. /absences/stats, /expense/stats) :
    // déclarée AVANT `/employees/{employee}` pour ne pas être capturée par le
    // binding `whereNumber` (qui renverrait 404 sur « stats »).
    Route::get('/employees/stats', [EmployeeController::class, 'stats']);
    // MULTI-PAYS (#1867) : création/modification d'employé refusées si le pays
    // légal du tenant est absent ou non supporté.
    Route::post('/employees', [EmployeeController::class, 'store'])->middleware(['api.manager', 'tenant.country']);
    Route::get('/employees/{employee}', [EmployeeController::class, 'show'])->whereNumber('employee');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->whereNumber('employee')->middleware('tenant.country');

    // Issue #7598 (R1 de l'épique #7597) — accès RESSOURCE d'un collaborateur :
    // « Moussa → restaurant Almadies (manage), Plateau (view) ». `PUT` remplace
    // le jeu complet (seule forme qui rende la révocation possible en un geste) ;
    // réservé au principal du tenant par la policy `EmployeePolicy`.
    Route::get('/employees/{employee}/resource-assignments', [EmployeeResourceAssignmentController::class, 'index'])->whereNumber('employee');
    Route::put('/employees/{employee}/resource-assignments', [EmployeeResourceAssignmentController::class, 'update'])->whereNumber('employee');

    // Issue #7761 (spec MISSION_ESPACE_CLIENT §3.1) — accès MODULE d'un
    // collaborateur : « Moussa → marketing + comptabilité + tickets »,
    // composable (registre fermé ModuleKey). `PUT` remplace le jeu complet
    // (seule forme qui rende la révocation possible en un geste) ; réservé au
    // principal du tenant par la policy `EmployeePolicy::manageModuleGrants`.
    Route::get('/employees/{employee}/module-grants', [EmployeeModuleGrantController::class, 'index'])->whereNumber('employee');
    Route::put('/employees/{employee}/module-grants', [EmployeeModuleGrantController::class, 'update'])->whereNumber('employee');

    // #EVAL — permissions VERTICALES d'un collaborateur (travel.agent,
    // travel.checkin, …). Surface DISTINCTE de `module-grants` : le registre
    // n'est pas `ModuleKey` (fermé, horizontal) mais le catalogue DYNAMIQUE des
    // permissions des solutions ACTIVES du tenant. Même doctrine : `PUT`
    // remplace le jeu complet, réservé au principal par la policy
    // `EmployeePolicy::manageModuleGrants`.
    Route::get('/employees/{employee}/vertical-permissions', [EmployeeVerticalPermissionController::class, 'index'])->whereNumber('employee');
    Route::put('/employees/{employee}/vertical-permissions', [EmployeeVerticalPermissionController::class, 'update'])->whereNumber('employee');

    // Catalogue des ressources assignables (le sélecteur du responsable) :
    // filtré par ce que l'acteur voit du type, fail-closed sur un type inconnu.
    Route::get('/resources/{type}', [ResourceCatalogController::class, 'index']);

    // Issue #7601 (R4 de l'épique #7597) — vue inverse « qui a accès à CETTE
    // ressource ? » et rapport d'audit des accès (JSON, ou export CSV avec
    // `?format=csv`). Réservés au principal du tenant.
    Route::get('/resources/{type}/{resourceId}/access', [ResourceCatalogController::class, 'access'])->whereNumber('resourceId');
    Route::get('/resource-access/audit', [ResourceCatalogController::class, 'audit']);
    Route::patch('/employees/{employee}', [EmployeeController::class, 'update'])->whereNumber('employee')->middleware('tenant.country');
    Route::post('/employees/{employee}/archive', [EmployeeController::class, 'archive'])->whereNumber('employee');

    // ── Départ (offboarding, issue #5324) ─────────────────────────────────
    // Enregistrement HR (statut `departed` + révocation d'accès) ; le solde
    // de tout compte et l'attestation restent Payroll (endpoints ci-dessus).
    Route::post('/employees/{employee}/departure', [DepartureController::class, 'store'])->whereNumber('employee');
    Route::get('/employees/{employee}/departure', [DepartureController::class, 'show'])->whereNumber('employee');
    Route::get('/me/departure', [DepartureController::class, 'myDeparture']);
    Route::get('/employees/{employee}/end-of-contract', [EndOfContractController::class, 'settlement'])->whereNumber('employee');
    Route::get('/employees/{employee}/certificate-of-employment', [EndOfContractController::class, 'certificate'])->whereNumber('employee');
    // G2 (#5325) — récapitulatif du préavis légal par pays/ancienneté (lecture, règle Payroll consommée)
    Route::get('/employees/{employee}/departure/notice', [DepartureNoticeController::class, 'show'])->whereNumber('employee');
    // MULTI-PAYS (#1952) : l'import d'employés crée des écritures RH — même
    // garde pays que store/update (#1867).
    Route::post('/employees/import', [EmployeeImportController::class, 'import'])->middleware(['api.manager', 'tenant.country']);
    Route::get('/employees/import-template', [EmployeeImportController::class, 'template']);
    Route::get('/me/qr-profile', [OnboardingQrController::class, 'employeeProfile']);
    Route::get('/company/qr-onboarding', [OnboardingQrController::class, 'companyOnboarding']);
    Route::post('/company/qr-onboarding/scan-employee', [OnboardingQrController::class, 'scanEmployee']);
    // MULTI-PAYS (#1952) : le QR onboarding crée un employé — même garde pays.
    Route::post('/company/qr-onboarding/create-employee', [OnboardingQrController::class, 'createEmployeeFromQr'])->middleware('tenant.country');
    Route::post('/me/company-qr/scan', [OnboardingQrController::class, 'scanCompany']);

    // ── Estimations ───────────────────────────────────────────────────────────
    Route::get('/employees/{employee}/balance', [PayrollCycleController::class, 'employeeBalance'])->whereNumber('employee'); // Plan 61
    Route::get('/employees/{employee}/ledger', [LedgerController::class, 'employeeLedger'])->whereNumber('employee'); // PA2-PAY-007
    Route::get('/employees/{employee}/daily-summary', [EstimationController::class, 'dailySummary'])->whereNumber('employee');
    Route::get('/employees/{employee}/quick-estimate', [EstimationController::class, 'quickEstimate'])->whereNumber('employee');
    Route::get('/employees/{employee}/receipt', [EstimationController::class, 'receipt'])->whereNumber('employee');

    // ── Self-service ──────────────────────────────────────────────────────────
    Route::get('/me/daily-summary', [MeController::class, 'dailySummary']);
    Route::get('/me/quick-estimate', [MeController::class, 'quickEstimate']);
    Route::get('/me/monthly-summary', [MeController::class, 'monthlySummary']);
    Route::get('/me/attendance-anomalies', [MeController::class, 'attendanceAnomalies']); // PA2-ATT-004
    Route::get('/me/balance', [PayrollCycleController::class, 'myBalance']);
    Route::get('/me/ledger', [LedgerController::class, 'myLedger']); // PA2-PAY-007

    // ── Attendance ────────────────────────────────────────────────────────────
    Route::post('/attendance/check-in', [AttendanceController::class, 'checkIn']);
    Route::post('/attendance/check-out', [AttendanceController::class, 'checkOut']);
    Route::get('/attendance/today', [AttendanceController::class, 'today']);
    Route::get('/attendance/anomalies', [AttendanceController::class, 'anomalies']);
    Route::get('/attendance/regularity', [AttendanceController::class, 'regularity']);
    Route::get('/attendance/monthly-report', [AttendanceController::class, 'report']);
    Route::get('/attendance', [AttendanceController::class, 'index']);
    Route::post('/attendance/corrections', [AttendanceController::class, 'requestCorrection']);
    Route::get('/attendance/corrections', [AttendanceController::class, 'corrections']);
    Route::post('/attendance/corrections/{correction}/approve', [AttendanceController::class, 'approveCorrection'])->whereNumber('correction')->middleware('api.manager');
    Route::put('/attendance/corrections/{correction}/approve', [AttendanceController::class, 'approveCorrection'])->whereNumber('correction')->middleware('api.manager'); // déprécié #4930
    Route::post('/attendance/corrections/{correction}/reject', [AttendanceController::class, 'rejectCorrection'])->whereNumber('correction')->middleware('api.manager');
    Route::put('/attendance/corrections/{correction}/reject', [AttendanceController::class, 'rejectCorrection'])->whereNumber('correction')->middleware('api.manager'); // déprécié #4930
    Route::get('/attendance/corrections/{correction}/proof', [AttendanceController::class, 'downloadProofCorrection'])->whereNumber('correction')->name('attendance.corrections.proof');
    Route::put('/attendance/{attendanceLog}', [AttendanceController::class, 'update'])->whereNumber('attendanceLog')->middleware('api.manager');
    // #5538 — URL canonique (désambiguïsée redocly, #5525).
    Route::get('/attendance/attendance-logs/{attendanceLog}/punch-photo', [AttendanceController::class, 'punchPhoto'])->whereNumber('attendanceLog')->name('attendance.punch-photo');

    // #5538 — alias DÉPRÉCIÉ de l'ancien chemin /attendance/{attendanceLog}/punch-photo
    // (clients en circulation). À supprimer après la fenêtre de compat.
    Route::get('/attendance/{attendanceLog}/punch-photo', [AttendanceController::class, 'punchPhoto'])->whereNumber('attendanceLog');

    // ── Invitations ───────────────────────────────────────────────────────────
    Route::get('/invitations', [InvitationController::class, 'index']);
    Route::post('/invitations/{invitation}/resend', [InvitationController::class, 'resend']);
    // #7762 — révocation d'une invitation en attente (gate manageInvitations) :
    // suppression de la ligne → token inutilisable immédiatement (accept 404).
    Route::delete('/invitations/{invitation}', [InvitationController::class, 'destroy']);

    // ── Biometrics & Kiosks ───────────────────────────────────────────────────
    Route::get('/biometric-enrollment-requests', [BiometricEnrollmentController::class, 'index']);
    Route::post('/biometric-enrollment-requests/{id}/approve', [BiometricEnrollmentController::class, 'approve'])->middleware('api.manager');
    Route::post('/biometric-enrollment-requests/{id}/reject', [BiometricEnrollmentController::class, 'reject'])->middleware('api.manager');
    Route::post('/kiosks', [KioskController::class, 'register'])->middleware('api.manager');
    // BIO-005 (#6766) — cycle de vie manager : revocation + rotation de secret.
    // Les methodes du controleur existaient sans etre exposees (#8241).
    Route::post('/kiosks/{kiosk}/revoke', [KioskController::class, 'revoke'])->middleware('api.manager')->whereNumber('kiosk');
    Route::post('/kiosks/{kiosk}/rotate-token', [KioskController::class, 'rotateToken'])->middleware('api.manager')->whereNumber('kiosk');

    // ── Module 1 — Absences ───────────────────────────────────────────────────
    // PA2-ARCH-011 : les routes /absences/* sont la source unique dans
    // routes/modules/absence.php (plus complet : inclut aussi /proof).
    // Ce bloc dupliquait exactement les memes routes -> AbsenceController.
    // Voir issue #1414.

    // ── Module 2 — Salary Advances ────────────────────────────────────────────
    Route::get('/salary-advances', [SalaryAdvanceController::class, 'index']);
    Route::post('/salary-advances', [SalaryAdvanceController::class, 'store']);
    Route::get('/salary-advances/{salaryAdvance}', [SalaryAdvanceController::class, 'show'])->whereNumber('salaryAdvance');
    // PA2-MOB-006: download the supporting document attached to a request.
    Route::get('/salary-advances/{salaryAdvance}/proof', [SalaryAdvanceController::class, 'downloadProof'])->whereNumber('salaryAdvance');
    Route::post('/salary-advances/{salaryAdvance}/approve', [SalaryAdvanceController::class, 'approve'])->whereNumber('salaryAdvance');
    Route::put('/salary-advances/{salaryAdvance}/approve', [SalaryAdvanceController::class, 'approve'])->whereNumber('salaryAdvance'); // déprécié #4930
    Route::post('/salary-advances/{salaryAdvance}/reject', [SalaryAdvanceController::class, 'reject'])->whereNumber('salaryAdvance');
    Route::put('/salary-advances/{salaryAdvance}/reject', [SalaryAdvanceController::class, 'reject'])->whereNumber('salaryAdvance'); // déprécié #4930
    Route::delete('/salary-advances/{salaryAdvance}', [SalaryAdvanceController::class, 'destroy'])->whereNumber('salaryAdvance');
    // Plan 60 — double validation workflow
    Route::post('/salary-advances/{salaryAdvance}/manager-approve', [SalaryAdvanceController::class, 'managerApprove'])->whereNumber('salaryAdvance');
    Route::put('/salary-advances/{salaryAdvance}/manager-approve', [SalaryAdvanceController::class, 'managerApprove'])->whereNumber('salaryAdvance'); // déprécié #4930
    Route::put('/salary-advances/{salaryAdvance}/mark-paid', [SalaryAdvanceController::class, 'markPaid'])->whereNumber('salaryAdvance');
    Route::put('/salary-advances/{salaryAdvance}/confirm-received', [SalaryAdvanceController::class, 'confirmReceived'])->whereNumber('salaryAdvance');
    // PA2-PAY-015 — employee dispute ("reclamation") instead of confirming reception
    Route::put('/salary-advances/{salaryAdvance}/dispute', [SalaryAdvanceController::class, 'dispute'])->whereNumber('salaryAdvance');
    Route::put('/salary-advances/{salaryAdvance}/resolve-dispute', [SalaryAdvanceController::class, 'resolveDispute'])->whereNumber('salaryAdvance');

    // ── Module 3 — Payrolls ───────────────────────────────────────────────────
    Route::get('/payrolls', [PayrollController::class, 'index']);
    Route::post('/payrolls', [PayrollController::class, 'store'])->middleware('api.manager');
    Route::get('/payrolls/{payroll}', [PayrollController::class, 'show'])->whereNumber('payroll');
    Route::put('/payrolls/{payroll}', [PayrollController::class, 'update'])->whereNumber('payroll');
    Route::patch('/payrolls/{payroll}', [PayrollController::class, 'update'])->whereNumber('payroll');
    Route::post('/payrolls/{payroll}/validate', [PayrollController::class, 'validatePayroll'])->whereNumber('payroll');
    Route::put('/payrolls/{payroll}/validate', [PayrollController::class, 'validatePayroll'])->whereNumber('payroll'); // déprécié #4930
    Route::delete('/payrolls/{payroll}', [PayrollController::class, 'destroy'])->whereNumber('payroll');

    // ── Module 4 — HR Referentials ────────────────────────────────────────────
    Route::get('/departments', [DepartmentController::class, 'index']);
    // #eval-2026-11-23 — la création d'un département est réservée aux rôles
    // `principal` et `rh` (aligné sur DepartmentPolicy::create). Sans liste de
    // rôles, `api.manager` laissait passer comptable/superviseur (201).
    Route::post('/departments', [DepartmentController::class, 'store'])
        ->middleware('api.manager:principal,rh');
    Route::get('/departments/{department}/hierarchy', [DepartmentController::class, 'hierarchy'])->whereNumber('department');
    Route::get('/departments/{department}', [DepartmentController::class, 'show'])->whereNumber('department');
    Route::put('/departments/{department}', [DepartmentController::class, 'update'])->whereNumber('department');
    Route::patch('/departments/{department}', [DepartmentController::class, 'update'])->whereNumber('department');
    Route::delete('/departments/{department}', [DepartmentController::class, 'destroy'])->whereNumber('department');

    Route::get('/positions', [PositionController::class, 'index']);
    Route::post('/positions', [PositionController::class, 'store'])->middleware('api.manager');
    Route::get('/positions/{position}', [PositionController::class, 'show'])->whereNumber('position');
    Route::put('/positions/{position}', [PositionController::class, 'update'])->whereNumber('position');
    Route::patch('/positions/{position}', [PositionController::class, 'update'])->whereNumber('position');
    Route::delete('/positions/{position}', [PositionController::class, 'destroy'])->whereNumber('position');

    Route::get('/sites', [SiteController::class, 'index']);
    Route::post('/sites', [SiteController::class, 'store'])->middleware('api.manager');
    Route::get('/sites/{site}', [SiteController::class, 'show'])->whereNumber('site');
    Route::put('/sites/{site}', [SiteController::class, 'update'])->whereNumber('site');
    Route::patch('/sites/{site}', [SiteController::class, 'update'])->whereNumber('site');
    Route::delete('/sites/{site}', [SiteController::class, 'destroy'])->whereNumber('site');

    Route::get('/schedules', [ScheduleController::class, 'index']);
    Route::post('/schedules', [ScheduleController::class, 'store'])->middleware('api.manager');
    Route::get('/schedules/{schedule}', [ScheduleController::class, 'show'])->whereNumber('schedule');
    Route::put('/schedules/{schedule}', [ScheduleController::class, 'update'])->whereNumber('schedule');
    Route::patch('/schedules/{schedule}', [ScheduleController::class, 'update'])->whereNumber('schedule');
    Route::post('/schedules/{schedule}/assign-employees', [ScheduleController::class, 'assignEmployees'])->whereNumber('schedule');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->whereNumber('schedule');

    // ── Module 5 — Notifications ──────────────────────────────────────────────
    // PA2-ARCH-011 : GET /notifications est deja source unique dans
    // routes/modules/dashboard.php (meme controller NotificationController::index).
    // Voir issue #1414.
    // Issue #2674 — verbes canoniques alignés sur dashboard.php :
    // POST mark-all-read / PATCH {id}/read. Ces chemins alias restent pour
    // rétro-compat (anciens clients mobile), mêmes verbes que le canonique.
    // (Un PR antérieur a tenté PUT et a été rejeté — ne pas réintroduire PUT.)
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
    Route::patch('/notifications/{notification}/read', [NotificationController::class, 'markRead'])->whereNumber('notification');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])->whereNumber('notification');
    // #9540 : purge des notifications anciennes (lues uniquement).
    Route::delete('/notifications/purge-old', [NotificationController::class, 'purgeOld']);
    // #7481 — le flux SSE (`/notifications/stream` + `/notifications/sse-token`)
    // est RETIRÉ : aucun client ne le consommait (`0 EventSource` dans
    // `front/web-surfaces/web-tenant-showcase` et `front/mobile_apps`, le mobile polle toutes les 30 s), et
    // une surface morte coûte de la maintenance et trompe les audits de
    // sécurité. La boîte de réception est servie par `GET /notifications`
    // (mêmes données, store canonique). Le temps réel est un lot produit à
    // part entière s'il revient : il faudra un client, pas seulement un
    // contrôleur.

    // ── Module 5 (complement) — Conversations employé/manager (PA2-COMM-002) ──
    Route::get('/conversations', [ConversationController::class, 'index']);

    // ── #8750 [BOS-CHAT] — Modération ────────────────────────────────────────
    // Déclarées AVANT `/conversations/{thread}` : `blocks`, `reports` et
    // `moderation` sont des segments littéraux, sinon capturés par `{thread}`
    // (contraint `whereNumber`, donc 404 déroutant au lieu du bon handler).
    Route::get('/conversations/blocks', [ConversationModerationController::class, 'indexBlocks']);
    Route::post('/conversations/blocks', [ConversationModerationController::class, 'storeBlock']);
    Route::delete('/conversations/blocks/{employee}', [ConversationModerationController::class, 'destroyBlock'])
        ->whereNumber('employee');
    Route::get('/conversations/reports', [ConversationModerationController::class, 'indexOwnReports']);
    Route::post('/conversations/reports', [ConversationModerationController::class, 'storeAccountReport'])
        ->middleware('throttle:chat-send');
    // File de modération : `ConversationModerationService` refuse tout acteur
    // qui n'est pas `manager` du tenant (aucun nouveau rôle plateforme).
    Route::get('/conversations/moderation/reports', [ConversationModerationController::class, 'indexModerationQueue']);
    Route::post('/conversations/moderation/reports/{report}/resolve', [ConversationModerationController::class, 'resolveReport'])
        ->whereNumber('report');

    Route::post('/conversations', [ConversationController::class, 'store'])->middleware('throttle:chat-create');

    // ── #8760 [BOS-CHAT] — Boîte de réception des demandes publiques ──────────
    // Déclarées AVANT `/conversations/{thread}` : `public` est un segment
    // littéral, sinon capturé par `{thread}` (contraint `whereNumber`, donc 404
    // déroutant au lieu du bon handler).
    //
    // Accès : managers du tenant cible uniquement (`hasParticipant()`). Un
    // simple employé, même du bon tenant, reçoit 404 — les échanges
    // commerciaux avec les clients ne sont pas dans son périmètre.
    Route::get('/conversations/public', [PublicConversationInboxController::class, 'index']);
    Route::get('/conversations/public/{thread}', [PublicConversationInboxController::class, 'show'])
        ->whereNumber('thread');
    Route::get('/conversations/public/{thread}/messages', [PublicConversationInboxController::class, 'messages'])
        ->whereNumber('thread');
    Route::post('/conversations/public/{thread}/messages', [PublicConversationInboxController::class, 'storeMessage'])
        ->whereNumber('thread')->middleware('throttle:chat-send');
    // #8746 [BOS-CHAT] — déclaré AVANT `/conversations/{thread}` : sans cela,
    // `groups` serait capté par le `{thread}` contraint à `whereNumber` puis
    // renverrait 404 de façon déroutante.
    Route::post('/conversations/groups', [ConversationController::class, 'storeGroup'])->middleware('throttle:chat-create');
    Route::get('/conversations/{thread}', [ConversationController::class, 'show'])->whereNumber('thread');

    // ── #8747 [BOS-CHAT] — Historique paginé par curseur `seq` ───────────────
    // `before_seq` remonte l'historique, `after_seq` rattrape ce qui est arrivé
    // pendant une déconnexion (#8749). Déclaré AVANT la route `messages/{message}`
    // pour que `messages` seul ne soit jamais capturé par le paramètre.
    Route::get('/conversations/{thread}/messages', [ConversationController::class, 'messages'])->whereNumber('thread');
    Route::post('/conversations/{thread}/messages', [ConversationController::class, 'storeMessage'])
        ->whereNumber('thread')->middleware('throttle:chat-send');
    // #8750 — signalement d'un message : même bucket que l'écriture, un
    // signalement en boucle est aussi coûteux qu'un message en boucle.
    Route::post('/conversations/{thread}/reports', [ConversationModerationController::class, 'storeMessageReport'])
        ->whereNumber('thread')->middleware('throttle:chat-send');
    // Autorisation côté serveur : auteur du message uniquement (édition), et
    // auteur ou admin du groupe (suppression). Un non-participant reçoit 404.
    Route::patch('/conversations/{thread}/messages/{message}', [ConversationController::class, 'updateMessage'])
        ->whereNumber('thread')->whereNumber('message');
    Route::delete('/conversations/{thread}/messages/{message}', [ConversationController::class, 'destroyMessage'])
        ->whereNumber('thread')->whereNumber('message');
    Route::get('/conversations/{thread}/messages/{message}/attachment', [ConversationController::class, 'downloadAttachment'])
        ->whereNumber('thread')->whereNumber('message')->name('conversations.messages.attachment');

    // ── #8746 [BOS-CHAT] — Groupes : membres et rôles ──────────────────────
    // L'autorisation est entièrement serveur (ConversationService +
    // ConversationParticipantPolicy) : un non-participant reçoit 404.
    Route::get('/conversations/{thread}/participants', [ConversationController::class, 'participants'])->whereNumber('thread');
    Route::post('/conversations/{thread}/participants', [ConversationController::class, 'addParticipant'])->whereNumber('thread');
    Route::delete('/conversations/{thread}/participants/{employee}', [ConversationController::class, 'removeParticipant'])
        ->whereNumber('thread')->whereNumber('employee');
    Route::post('/conversations/{thread}/leave', [ConversationController::class, 'leave'])->whereNumber('thread');

    // ── Module 5 (complement) — Company announcements (PA2-COMM-004) ──────────
    // PA2-COMM-011 — Moderation: publish/cancel a draft or scheduled announcement.
    Route::get('/announcements', [AnnouncementController::class, 'index']);
    Route::post('/announcements', [AnnouncementController::class, 'store'])->middleware('api.manager');
    Route::post('/announcements/{announcement}/publish', [AnnouncementController::class, 'publish'])->whereNumber('announcement');
    Route::post('/announcements/{announcement}/cancel', [AnnouncementController::class, 'cancel'])->whereNumber('announcement');
    Route::delete('/announcements/{announcement}', [AnnouncementController::class, 'destroy'])->whereNumber('announcement');

    // ── Module 7 — Projects & Tasks ───────────────────────────────────────────
    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->whereNumber('project');
    Route::put('/projects/{project}', [ProjectController::class, 'update'])->whereNumber('project');
    Route::patch('/projects/{project}', [ProjectController::class, 'update'])->whereNumber('project');
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy'])->whereNumber('project');

    Route::get('/tasks', [TaskController::class, 'index']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::get('/tasks/today', [TaskController::class, 'today']);
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->whereNumber('task');
    Route::put('/tasks/{task}', [TaskController::class, 'update'])->whereNumber('task');
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->whereNumber('task');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task');
    Route::get('/tasks/{task}/comments', [TaskController::class, 'listComments'])->whereNumber('task');
    Route::post('/tasks/{task}/comments', [TaskController::class, 'addComment'])->whereNumber('task');

    // ── Module 7 (complément) — Evaluations ──────────────────────────────────
    Route::get('/evaluations', [EvaluationController::class, 'index']);
    Route::post('/evaluations', [EvaluationController::class, 'store'])->middleware('api.manager');
    Route::get('/evaluations/{evaluation}', [EvaluationController::class, 'show'])->whereNumber('evaluation');
    Route::put('/evaluations/{evaluation}', [EvaluationController::class, 'update'])->whereNumber('evaluation');
    Route::patch('/evaluations/{evaluation}', [EvaluationController::class, 'update'])->whereNumber('evaluation');
    Route::put('/evaluations/{evaluation}/submit', [EvaluationController::class, 'submit'])->whereNumber('evaluation');
    Route::put('/evaluations/{evaluation}/acknowledge', [EvaluationController::class, 'acknowledge'])->whereNumber('evaluation');
    Route::delete('/evaluations/{evaluation}', [EvaluationController::class, 'destroy'])->whereNumber('evaluation');

    // ── Module 7 (complément) — Plans de carrière (issue #5259) ─────────────
    // Événements de carrière : promotion, augmentation, transfert, changement
    // de poste. Workflow pending → approved → applied (ou rejected). `apply`
    // met à jour l'employé (position/département/salaire de base) — impact
    // paie sans intervention manuelle (spec ISSUE_5259_CAREER_PLANS.md).
    Route::get('/career-events', [CareerEventController::class, 'index']);
    Route::post('/career-events', [CareerEventController::class, 'store'])->middleware('api.manager');
    Route::get('/career-events/{careerEvent}', [CareerEventController::class, 'show'])->whereNumber('careerEvent');
    Route::put('/career-events/{careerEvent}', [CareerEventController::class, 'update'])->whereNumber('careerEvent');
    Route::patch('/career-events/{careerEvent}', [CareerEventController::class, 'update'])->whereNumber('careerEvent');
    Route::put('/career-events/{careerEvent}/approve', [CareerEventController::class, 'approve'])->whereNumber('careerEvent');
    Route::put('/career-events/{careerEvent}/reject', [CareerEventController::class, 'reject'])->whereNumber('careerEvent');
    Route::put('/career-events/{careerEvent}/apply', [CareerEventController::class, 'apply'])->whereNumber('careerEvent');
    Route::delete('/career-events/{careerEvent}', [CareerEventController::class, 'destroy'])->whereNumber('careerEvent');
});

// ── Kiosk — auth par X-Kiosk-Token ────────────────────────────────────────────
// #3367 : bucket dédié par device_code (kiosk-punch).
Route::middleware(['throttle:kiosk-punch', 'kiosk.search_path'])->group(function (): void {
    Route::get('/kiosks/{deviceCode}/roster', [KioskController::class, 'roster']);
    Route::post('/kiosks/{deviceCode}/punch', [KioskController::class, 'punch']);
    Route::post('/kiosks/{deviceCode}/verify-face', [KioskController::class, 'verifyFace']);
    Route::post('/kiosks/{deviceCode}/sync', [KioskController::class, 'sync']);

    // ── ATT-004 (#6769) : surface kiosque versionnée ─────────────────────────
    // `kiosk.device` authentifie l'appareil (X-Kiosk-Token) et pose
    // `kiosk_device` ; `kiosk.idempotency` exige l'Idempotency-Key sur les
    // écritures d'enrôlement (rejeu 24 h à l'identique).
    Route::middleware(['kiosk.device'])->group(function (): void {
        // BIO-007 (#6772) : état de synchronisation visible (compteur
        // acquitté, heure serveur, politique offline).
        Route::get('/kiosks/{deviceCode}/sync-status', [KioskController::class, 'syncStatus']);

        Route::middleware(['kiosk.idempotency'])->group(function (): void {
            Route::post('/kiosks/{deviceCode}/enrollments', [KioskEnrollmentController::class, 'start']);
            Route::post('/kiosks/{deviceCode}/enrollments/{enrollment}/activate', [KioskEnrollmentController::class, 'activate'])->whereNumber('enrollment');
            Route::post('/kiosks/{deviceCode}/enrollments/{enrollment}/revoke', [KioskEnrollmentController::class, 'revoke'])->whereNumber('enrollment');
        });

        Route::get('/kiosks/{deviceCode}/enrollments/status', [KioskEnrollmentController::class, 'status']);
    });
});
