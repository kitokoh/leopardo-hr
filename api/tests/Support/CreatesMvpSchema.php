<?php

namespace Tests\Support;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\RefreshTenantDatabase;

trait CreatesMvpSchema
{
    protected function setUpMvpSchema(): void
    {
        // Ce trait remplace le protocole standard : il DROP le schéma
        // `shared_tenants` et charge une fixture partielle. Le fichier
        // `RefreshTenantDatabase` suivant ne doit PAS croire que la base est
        // dans l'état migré standard (RefreshDatabaseState::$migrated
        // resterait true après un fichier RefreshTenantDatabase précédent →
        // skip de la re-migration → tests sur un schéma incomplet, ex.
        // `relation "app_notifications" does not exist` — observé 2026-08-17
        // dans la suite Unit : AccrueLeaveBalancesTest + AttendanceServiceTest
        // + NotificationDispatcherTest).
        RefreshDatabaseState::$migrated = false;

        if (DB::getDriverName() === 'pgsql') {
            if (! $this->mvpFixtureReady()) {
                // Issue #6928 : la fixture (~250 tables, 25-46 s de DDL) était
                // rebuildée à CHAQUE test → suite backend > 120 min sur main.
                // Elle est désormais construite UNE FOIS par base (marqueur
                // `shared_tenants.__mvp_fixture_ready`, invalidé automatiquement
                // quand un RefreshTenantDatabase DROP le schéma) et l'isolation
                // des données entre tests est assurée par un TRUNCATE des
                // tables de la fixture (cf. resetMvpFixtureTables()).
                $this->preparePostgresSchemas();
                $this->loadPostgresFixtureDrops();
                // Snapshot APRÈS TOUS les drops de la fixture (code +
                // en-tête SQL) : ne contient que les tables publiques
                // canoniques survivantes (non gérées par la fixture) — la
                // différence post-build − ce snapshot = exactement les tables
                // créées par la fixture (public ET shared_tenants, qui vient
                // d'être recréé vide).
                $preBuildTables = $this->snapshotSchemaTables();
                $this->loadPostgresFixtureCreates();
                $this->createPostSprintModuleTables();
                $this->createVerticalParityTables();
                $this->ensureTenantConnectorConnectionsTable();
                $this->ensurePasRateRangeConstraint();
                $this->ensurePlatformPublicTables();
                $this->ensureMarketingLeadQualificationColumns();
                $this->markMvpFixtureReady($preBuildTables);
            } else {
                // Isolation : purge les lignes laissées par le test précédent
                // (la structure reste en place). Le TRUNCATE — contrairement à
                // une transaction — ne rollbacke pas les DROP/DDL que certains
                // tests font eux-mêmes dans leur tearDown (ex.
                // EstimationServiceTest supprime public.hr_model_templates).
                $this->restoreDefaultSearchPath();
                $this->resetMvpFixtureTables();
                // ATS (#9461) — la fixture est construite UNE fois puis
                // marquée prête : une base existante n'a pas les colonnes
                // ajoutées depuis. On rejoue la garde additive ici, sinon la
                // suite échoue sur `column "resume_text" does not exist`
                // jusqu'à ce que quelqu'un pense à recréer la base.
                $this->ensureApplicantResumeTextColumns();
                // #9741 — même raison : une base marquée prête avant l'ajout
                // de `failed_jobs` / `platform_support_tickets` ne les a pas.
                $this->ensurePlatformPublicTables();
                // #10102 — même raison : une base marquée prête avant #10066
                // n'a pas les colonnes de qualification des leads.
                $this->ensureMarketingLeadQualificationColumns();
                $this->ensureTenantConnectorConnectionsTable();
            }

            return;
        }

        $this->preparePostgresSchemas();
        $this->dropMvpTables();

        Schema::create('plans', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name', 50);
            $table->decimal('price_monthly', 10, 2)->default(0);
            $table->decimal('price_yearly', 10, 2)->default(0);
            $table->unsignedInteger('max_employees')->nullable();
            $table->json('features')->nullable();
            $table->unsignedSmallInteger('trial_days')->default(14);
            $table->boolean('is_active')->default(true);
        });

        Schema::create('companies', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug');
            $table->string('sector');
            $table->char('country', 2);
            $table->string('city');
            $table->string('address')->nullable();
            $table->string('email');
            $table->string('phone')->nullable();
            $table->unsignedInteger('plan_id')->nullable();
            $table->unsignedBigInteger('referrer_partner_id')->nullable();
            $table->string('schema_name', 63);
            $table->string('tenancy_type', 20)->default('shared');
            $table->string('status', 20)->default('active');
            $table->date('subscription_start')->nullable();
            $table->date('subscription_end')->nullable();
            $table->char('language', 2)->default('fr');
            $table->string('timezone', 50)->default('Africa/Algiers');
            $table->char('currency', 3)->default('DZD');
            // BOS-O-01 / #8625 — miroir de la migration
            // 2026_10_17_120100_8625_companies_market_intent : l'intention
            // Trade (marché + profil) est portée jusqu'au tenant. Sans ces
            // colonnes dans la fixture, toute création de company via le
            // modèle réel échoue en « column does not exist ».
            $table->string('market_type', 20)->nullable();
            $table->string('trade_profile', 20)->nullable();
            $table->text('notes')->nullable();
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('features')->default(DB::raw("'{}'::jsonb"));
                $table->jsonb('metadata')->default(DB::raw("'{}'::jsonb"));
            } else {
                $table->json('features')->default('{}');
                $table->json('metadata')->default('{}');
            }
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('first_name');
            $table->string('last_name');
            $table->string('email')->unique();
            $table->string('password_hash')->nullable();
            // #7975 — miroir EXACT des migrations publiques
            // 2026_05_02_100001 (création) + 2026_08_26_000003 (personal_statuses) :
            // provider default 'email' (pas 'local'), google_id UNIQUE, avatar_url.
            $table->string('provider')->default('email');
            $table->string('google_id')->nullable()->unique();
            $table->string('avatar_url')->nullable();
            $table->string('preferred_language', 2)->default('fr');
            $table->string('status')->default('active');
            $table->json('personal_statuses')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            // Compte public M2 (#9104) — miroir de la migration publique.
            $table->string('phone_e164', 16)->nullable()->unique();
            $table->timestamp('phone_verified_at')->nullable();
            $table->timestamp('deletion_requested_at')->nullable();
            $table->timestamp('purge_scheduled_at')->nullable();
            // Colonnes de gestion plateforme (issue #2269) — miroir de la
            // migration publique 2026_05_02_100001.
            $table->string('phone')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->integer('failed_login_attempts')->default(0);
            $table->timestamp('locked_until')->nullable();
            $table->timestamps();
        });

        Schema::create('public_device_tokens', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('token', 255)->unique();
            $table->string('platform', 20)->default('unknown');
            $table->string('device_name', 120)->nullable();
            $table->timestamp('last_seen_at')->nullable();
            $table->timestamps();

            $table->index('user_id', 'public_device_tokens_user_id_index');
        });

        Schema::create('user_employee_links', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('employee_id');
            $table->foreignUuid('company_id')->constrained('companies');
            $table->string('status')->default('pending');
            $table->timestamp('linked_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'company_id']);
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id');
            $table->string('referral_code')->unique();
            $table->integer('default_commission_rate')->default(1000);
            $table->integer('tax_rate')->default(0);
            $table->string('status')->default('active');
            $table->string('application_status')->default('pending');
            $table->text('payment_details')->nullable();
            $table->integer('payout_threshold')->default(5000);
            $table->string('payout_cycle')->default('monthly');
            $table->string('type')->default('individual');
            // Issue #4186 : coordonnées de candidature (alignées migration
            // 2026_08_16_000001_add_contact_fields_to_partners).
            $table->string('name', 150)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('phone', 40)->nullable();
            $table->string('website', 255)->nullable();
            $table->uuid('company_id')->nullable();
            $table->unsignedBigInteger('employee_id')->nullable();
            $table->decimal('commission_rate', 6, 4)->nullable();
            $table->timestamps();
        });

        Schema::create('commissions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('partner_id');
            $table->uuid('company_id');
            $table->unsignedBigInteger('payment_id');
            $table->integer('amount');
            $table->integer('net_amount')->nullable();
            $table->string('currency', 3)->default('DZD');
            $table->integer('applied_rate');
            $table->decimal('exchange_rate', 15, 8)->default(1.0);
            $table->integer('original_amount')->nullable();
            $table->string('original_currency', 3)->nullable();
            $table->string('status')->default('pending');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('partner_payout_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('partner_id');
            $table->integer('amount');
            $table->string('currency', 3);
            $table->string('status')->default('pending');
            $table->text('admin_notes')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('partner_referrals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('partner_id');
            $table->uuid('company_id');
            $table->timestamp('referred_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        Schema::create('partner_links', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('partner_id');
            $table->string('code');
            $table->string('name')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('partner_clicks', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('partner_link_id');
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->string('referrer_url')->nullable();
            $table->timestamp('clicked_at')->nullable();
        });

        Schema::create('partner_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('admin_id');
            $table->string('auditable_type');
            $table->string('auditable_id'); // String for UUID support
            $table->string('event');
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->text('reason')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('languages', function (Blueprint $table): void {
            $table->char('code', 2)->primary();
            $table->string('name_fr', 50);
            $table->string('name_native', 50);
            $table->boolean('is_rtl')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestampTz('created_at')->nullable();
            $table->timestampTz('updated_at')->nullable();
        });

        if (DB::getDriverName() === 'pgsql') {
            $this->setPostgresSearchPath('shared_tenants,public');
        }

        Schema::create($this->tenantTable('schedules'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            // #8450 — axe établissement du socle Rotations (NULL = tout le tenant).
            $table->unsignedInteger('site_id')->nullable();
            $table->string('name', 100);
            $table->time('start_time');
            $table->time('end_time');
            $table->unsignedSmallInteger('break_minutes')->default(60);
            $table->json('break_rules')->nullable();
            $table->json('work_days')->nullable();
            $table->json('rest_days')->nullable();
            $table->json('leave_rules')->nullable();
            $table->text('assignment_notes')->nullable();
            $table->unsignedSmallInteger('late_tolerance_minutes')->default(15);
            $table->decimal('overtime_threshold_daily', 4, 2)->default(8.00);
            $table->decimal('overtime_threshold_weekly', 5, 2)->default(40.00);
            $table->boolean('is_default')->default(false);
            $table->timestamps();
        });

        Schema::create($this->tenantTable('employees'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id');
            $table->unsignedInteger('schedule_id')->nullable();
            $table->unsignedInteger('department_id')->nullable();
            $table->unsignedInteger('position_id')->nullable();
            $table->unsignedInteger('site_id')->nullable();
            $table->string('matricule', 20)->nullable();
            $table->string('zkteco_id', 50)->nullable();
            $table->string('badge_number', 50)->nullable();
            $table->string('first_name', 100)->default('');
            $table->string('middle_name', 100)->nullable();
            $table->string('last_name', 100)->default('');
            $table->string('preferred_name', 100)->nullable();
            $table->string('email', 150);
            $table->string('personal_email', 150)->nullable();
            $table->string('recovery_email', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->string('personal_phone', 30)->nullable();
            $table->string('password_hash', 255);
            $table->date('date_of_birth')->nullable();
            $table->string('place_of_birth', 120)->nullable();
            $table->char('gender', 1)->nullable();
            $table->char('nationality', 2)->nullable();
            $table->string('marital_status', 30)->nullable();
            $table->string('address_line', 255)->nullable();
            $table->string('postal_code', 20)->nullable();
            $table->string('contract_type', 20)->default('CDI');
            $table->date('contract_start')->default(DB::raw('CURRENT_DATE'));
            $table->date('contract_end')->nullable();
            $table->string('salary_type', 20)->default('fixed');
            $table->decimal('salary_base', 10, 2)->default(0);
            $table->decimal('hourly_rate', 10, 2)->nullable();
            $table->string('payment_method', 50)->default('bank_transfer');
            $table->string('role', 20)->default('employee');
            $table->string('manager_role', 30)->nullable();
            $table->unsignedInteger('manager_id')->nullable();
            $table->decimal('leave_balance', 6, 2)->default(0);
            $table->string('status', 20)->default('active');
            $table->char('preferred_language', 2)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->string('iban', 255)->nullable();
            $table->string('bank_account', 255)->nullable();
            $table->string('national_id', 255)->nullable();
            // #7936 — taux de prelevement a la source (DSN S21.G00.50.006).
            $table->decimal('pas_rate', 5, 2)->nullable();
            $table->string('pas_identifier', 64)->nullable();
            // #8004 — resynchronisation fixture ↔ migrations (double source de
            // schéma #7975) : colonnes ajoutées post-création que la fixture
            // n'avait pas (SQLSTATE 42703 en tests, ex. google_id ×16).
            $table->string('google_id')->nullable();                    // 2026_08_31_000006_6531
            $table->unsignedBigInteger('candidate_id')->nullable();     // 2026_08_24_000001
            $table->string('two_fa_secret')->nullable();                // 2026_08_25_000006_5454
            $table->timestamp('two_fa_enabled_at')->nullable();
            $table->json('two_fa_recovery_codes')->nullable();
            $table->string('cnps_matricule', 50)->nullable();           // 2026_08_14_000006
            $table->string('cnss_ci_matricule', 50)->nullable();        // 2026_08_14_000007
            $table->string('ipres_matricule', 50)->nullable();
            $table->string('ipres_category', 20)->default('general');
            $table->string('cnss_bf_matricule', 50)->nullable();        // 2026_08_15_000001
            $table->string('inps_ml_matricule', 50)->nullable();
            $table->decimal('family_parts', 3, 1)->nullable();          // 2026_08_14_000019
            $table->boolean('biometric_face_enabled')->default(false);
            $table->boolean('biometric_fingerprint_enabled')->default(false);
            $table->string('biometric_face_reference_path', 255)->nullable();
            $table->string('biometric_fingerprint_reference_path', 255)->nullable();
            $table->timestampTz('biometric_consent_at')->nullable();
            $table->timestampTz('invitation_accepted_at')->nullable();
            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 30)->nullable();
            $table->string('emergency_contact_relation', 60)->nullable();
            $table->unsignedSmallInteger('failed_login_attempts')->default(0);
            $table->timestampTz('locked_until')->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('email_verified_at')->nullable();
            $table->timestampTz('email_bounced_at')->nullable();
            $table->string('email_bounce_reason', 255)->nullable();
            $table->json('extra_data')->nullable();
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('metadata')->default(DB::raw("'{}'::jsonb"));
            } else {
                $table->json('metadata')->default('{}');
            }
            $table->timestamps();

            $table->unique('email');
            $table->unique(['company_id', 'matricule']);
            $table->unique('google_id');    // parité 2026_08_31_000006_6531 (NULL multiples tolérés)
            $table->index('candidate_id'); // parité 2026_08_24_000001
        });

        Schema::create($this->tenantTable('attendance_logs'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->unsignedInteger('employee_id');
            $table->unsignedInteger('schedule_id')->nullable();
            $table->date('date');
            $table->smallInteger('session_number')->default(1);
            $table->timestampTz('check_in')->nullable();
            $table->timestampTz('check_out')->nullable();
            $table->string('method', 20)->default('mobile');
            $table->string('work_type', 30)->default('normal');
            $table->text('punch_note')->nullable();
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('punch_meta')->nullable();
            } else {
                $table->json('punch_meta')->nullable();
            }
            $table->string('source_device_code', 40)->nullable();
            $table->string('external_event_id', 100)->nullable()->unique();
            $table->string('biometric_type', 20)->nullable();
            $table->boolean('synced_from_offline')->default(false);
            $table->string('punch_photo_path', 255)->nullable();
            $table->string('status', 20)->default('incomplete');
            $table->decimal('hours_worked', 5, 2)->nullable();
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->unsignedSmallInteger('late_minutes')->default(0);
            $table->decimal('gps_lat', 10, 8)->nullable();
            $table->decimal('gps_lng', 11, 8)->nullable();
            $table->unsignedInteger('corrected_by')->nullable();
            $table->text('correction_note')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'date', 'session_number']);
            $table->index(['employee_id', 'date']);
        });

        Schema::create($this->tenantTable('attendance_correction_requests'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedBigInteger('attendance_log_id')->nullable()->index();
            $table->date('date')->index();
            $table->timestampTz('requested_check_in');
            $table->timestampTz('requested_check_out')->nullable();
            $table->text('reason');
            $table->string('status', 20)->default('pending')->index();
            $table->unsignedInteger('reviewed_by')->nullable();
            $table->timestampTz('reviewed_at')->nullable();
            $table->timestamps();
        });

        Schema::create($this->tenantTable('attendance_period_closures'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->date('period_start');
            $table->date('period_end');
            $table->unsignedInteger('closed_by')->nullable();
            $table->timestampTz('closed_at')->useCurrent();
            $table->unique(['company_id', 'period_start', 'period_end'], 'attendance_period_closures_unique');
        });

        Schema::create($this->tenantTable('biometric_enrollment_requests'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedInteger('approver_employee_id')->nullable()->index();
            $table->string('status', 20)->default('pending');
            $table->boolean('requested_face_enabled')->default(false);
            $table->boolean('requested_fingerprint_enabled')->default(false);
            $table->string('requested_face_reference_path', 255)->nullable();
            $table->string('requested_fingerprint_reference_path', 255)->nullable();
            $table->string('requested_fingerprint_device_id', 100)->nullable();
            $table->string('request_source', 30)->default('mobile');
            $table->text('employee_note')->nullable();
            $table->text('manager_note')->nullable();
            $table->timestampTz('submitted_at')->nullable();
            $table->timestampTz('approved_at')->nullable();
            $table->timestampTz('rejected_at')->nullable();
            $table->timestamps();
        });

        Schema::create($this->tenantTable('attendance_kiosks'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->string('name', 100);
            $table->string('location_label', 120)->nullable();
            $table->string('device_code', 64)->unique();
            $table->string('sync_token_hash', 255)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('biometric_mode', 30)->default('fingerprint');
            $table->string('trusted_device_label', 120)->nullable();
            $table->timestampTz('last_seen_at')->nullable();
            $table->timestampTz('last_sync_at')->nullable();
            $table->timestamps();
        });

        Schema::create($this->tenantTable('cameras'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->string('name', 100);
            $table->text('rtsp_url');
            $table->string('location', 200)->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('thumbnail_path', 255)->nullable();
            $table->smallInteger('sort_order')->default(0);
            $table->unsignedInteger('created_by');
            $table->string('stream_path_override', 100)->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create($this->tenantTable('camera_access_tokens'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('camera_id');
            $table->string('token', 64)->unique();
            $table->string('label', 150)->nullable();
            $table->string('granted_to_email', 150)->nullable();
            $table->string('granted_to_name', 100)->nullable();
            $table->unsignedInteger('granted_by');
            $table->json('permissions')->nullable();
            $table->timestampTz('expires_at');
            $table->timestampTz('last_used_at')->nullable();
            $table->unsignedInteger('use_count')->default(0);
            $table->boolean('is_revoked')->default(false);
            $table->json('ip_whitelist')->nullable();
            $table->timestamps();
        });

        Schema::create($this->tenantTable('camera_permissions'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('camera_id');
            $table->unsignedInteger('employee_id');
            $table->boolean('can_view')->default(true);
            $table->boolean('can_share')->default(false);
            $table->boolean('can_manage')->default(false);
            $table->unsignedInteger('granted_by');
            $table->timestampTz('granted_at')->useCurrent();
            $table->timestampTz('expires_at')->nullable();
            $table->timestamps();
            $table->unique(['camera_id', 'employee_id']);
        });

        Schema::create($this->tenantTable('camera_access_logs'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('camera_id');
            $table->unsignedInteger('employee_id')->nullable();
            $table->unsignedInteger('access_token_id')->nullable();
            $table->string('actor_type', 20);
            $table->string('action', 40);
            $table->string('reason', 60)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create($this->tenantTable('audit_logs'), function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('company_id')->nullable()->index();
            $table->unsignedInteger('user_id')->nullable();
            $table->string('action', 100);
            $table->string('module', 100)->nullable()->index();
            $table->string('request_id', 64)->nullable()->index();
            $table->string('auditable_type', 100)->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->json('metadata')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['company_id', 'created_at']);
            $table->index(['auditable_type', 'auditable_id']);
        });

        // #5439 — colonnes additives (mêmes guards que les migrations tenant).
        foreach (['module' => 'string', 'request_id' => 'string'] as $auditColumn => $auditType) {
            if (! Schema::hasColumn($this->tenantTable('audit_logs'), $auditColumn)) {
                Schema::table($this->tenantTable('audit_logs'), function (Blueprint $table) use ($auditColumn, $auditType): void {
                    $table->{$auditType}($auditColumn, $auditColumn === 'module' ? 100 : 64)->nullable()->index();
                });
            }
        }

        Schema::create('absence_types', function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->string('name', 100);
            $table->string('code', 30);
            $table->boolean('is_paid')->default(true);
            $table->boolean('deducts_leave')->default(true);
            $table->boolean('requires_proof')->default(false);
            $table->unsignedInteger('max_days_once')->nullable();
            $table->timestampTz('created_at')->nullable();
        });

        Schema::create('absences', function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedInteger('absence_type_id');
            $table->date('start_date');
            $table->date('end_date');
            $table->unsignedSmallInteger('days_count')->default(1);
            $table->string('status', 20)->default('pending');
            $table->text('reason')->nullable();
            $table->string('proof_path', 255)->nullable();
            $table->unsignedInteger('approved_by')->nullable();
            $table->text('rejected_reason')->nullable();
            $table->timestamps();
        });

        // #9077 — `leave_balances` manquait alors que la migration tenant
        // `2026_05_10_000003_create_leave_management_tables.php` la crée en
        // production. Trois tests AI (`EmployeeLeaveBalanceToolTest`) échouaient
        // en QueryException sur une table qui n'existe qu'en test. La fixture
        // doit refléter le schéma réel, pas un sous-ensemble commode.
        Schema::create('leave_balances', function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedInteger('absence_type_id')->index();
            $table->decimal('balance', 6, 2)->default(0);
            $table->decimal('used', 6, 2)->default(0);
            $table->decimal('pending', 6, 2)->default(0);
            $table->unsignedSmallInteger('year');
            $table->timestampTz('updated_at')->useCurrent();

            $table->unique(['employee_id', 'absence_type_id', 'year']);
        });

        Schema::create('leave_balance_logs', function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->decimal('delta', 8, 2);
            $table->string('reason', 60);
            $table->unsignedInteger('reference_id')->default(0);
            $table->decimal('balance_after', 8, 2);
            $table->timestampTz('created_at')->nullable();
        });

        Schema::create('salary_advances', function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->decimal('amount', 12, 2);
            // PA2-PAY-002: snapshot the tenant currency at creation time so
            // advance receipts stay historically accurate even if the
            // company's currency setting changes later.
            $table->char('currency', 3)->nullable();
            $table->text('reason')->nullable();
            // PA2-MOB-006: optional supporting document (justification,
            // quote, invoice, etc.) attached at request time.
            $table->string('proof_path', 255)->nullable();
            $table->string('status', 20)->default('pending');
            $table->unsignedInteger('approved_by')->nullable();
            $table->timestampTz('manager_approved_at')->nullable();
            $table->unsignedBigInteger('manager_approved_by')->nullable();
            $table->timestampTz('payment_declared_at')->nullable();
            $table->unsignedBigInteger('payment_declared_by')->nullable();
            $table->string('payment_reference')->nullable();
            $table->text('payment_note')->nullable();
            $table->timestampTz('employee_confirmed_at')->nullable();
            $table->text('dispute_reason')->nullable();
            $table->timestampTz('disputed_at')->nullable();
            $table->timestampTz('dispute_resolved_at')->nullable();
            $table->unsignedBigInteger('dispute_resolved_by')->nullable();
            $table->text('dispute_resolution_note')->nullable();
            $table->string('validation_status', 32)->default('pending');
            $table->text('decision_comment')->nullable();
            $table->unsignedSmallInteger('repayment_months')->default(1);
            $table->decimal('monthly_deduction', 12, 2)->nullable();
            $table->decimal('amount_remaining', 12, 2)->default(0);
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('repayment_plan')->nullable();
            } else {
                $table->json('repayment_plan')->nullable();
            }
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedInteger('evaluator_id')->index();
            $table->string('period', 20);
            $table->decimal('score', 4, 2)->nullable();
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('criteria')->default(DB::raw("'[]'::jsonb"));
            } else {
                $table->json('criteria')->default('[]');
            }
            $table->text('strengths')->nullable();
            $table->text('improvements')->nullable();
            $table->text('overall_comment')->nullable();
            $table->string('status', 20)->default('draft');
            $table->timestampTz('acknowledged_at')->nullable();
            $table->timestamps();

            $table->unique(['employee_id', 'period', 'evaluator_id']);
        });

        Schema::create($this->tenantTable('features'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->string('key', 100)->unique();
            $table->string('title', 200);
            $table->text('description');
            $table->string('endpoint', 500);

            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('http_methods');
                $table->jsonb('parameters');
                $table->jsonb('response_schema');
                $table->jsonb('permissions');
                $table->jsonb('metadata');
            } else {
                $table->json('http_methods');
                $table->json('parameters');
                $table->json('response_schema');
                $table->json('permissions');
                $table->json('metadata');
            }

            $table->string('mobile_version_min', 20);
            $table->string('mobile_version_max', 20)->nullable();
            $table->string('api_version', 20);
            $table->string('status', 20)->default('active');
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();

            $table->index(['company_id', 'status']);
            $table->index(['status', 'api_version']);
            $table->unique(['company_id', 'key']);
        });

        Schema::create($this->tenantTable('payrolls'), function (Blueprint $table): void {
            $table->bigIncrements('id');
            $table->uuid('company_id')->nullable()->index();
            $table->unsignedInteger('employee_id');
            $table->unsignedSmallInteger('period_month');
            $table->unsignedSmallInteger('period_year');
            $table->decimal('gross_salary', 12, 2)->default(0);
            $table->decimal('net_salary', 12, 2)->default(0);
            $table->string('status', 20)->default('draft');
            $table->timestamps();
        });

        Schema::create($this->tenantTable('projects'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->string('name', 150);
            $table->unsignedInteger('created_by');
            $table->timestamps();
        });

        Schema::create($this->tenantTable('tasks'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->unsignedInteger('created_by');
            $table->json('assigned_to')->nullable();
            $table->unsignedInteger('project_id')->nullable();
            $table->timestampTz('due_date');
            $table->string('priority', 20)->nullable();
            $table->unsignedSmallInteger('estimated_minutes')->nullable();
            $table->unsignedSmallInteger('completed_minutes')->nullable();
            $table->timestampTz('completed_at')->nullable();
            $table->text('completion_note')->nullable();
            $table->decimal('performance_score', 5, 2)->nullable();
            $table->string('recurrence_rule', 120)->nullable();
            $table->string('template_key', 100)->nullable();
            $table->string('status', 20)->default('todo');
            $table->string('category', 100)->nullable();
            $table->json('checklist')->nullable();
            $table->string('visibility', 20)->default('visible');
            $table->timestamps();
        });

        Schema::create($this->tenantTable('task_comments'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->unsignedInteger('task_id');
            $table->unsignedInteger('author_id');
            $table->text('content');
            $table->timestampTz('created_at')->nullable();

            $table->index(['task_id', 'created_at']);
        });

        Schema::create($this->tenantTable('notifications'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->unsignedInteger('employee_id');
            $table->string('type', 100);
            $table->string('title', 200);
            $table->text('body');
            if (DB::getDriverName() === 'pgsql') {
                $table->jsonb('data')->nullable();
            } else {
                $table->json('data')->nullable();
            }
            $table->boolean('is_read')->default(false);
            $table->timestampTz('read_at')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['employee_id', 'is_read']);
            $table->index('created_at');
        });

        Schema::create($this->tenantTable('notification_preferences'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->unique();
            $table->boolean('app_enabled')->default(true);
            $table->boolean('email_enabled')->default(true);
            $table->boolean('push_enabled')->default(true);
            $table->boolean('sms_enabled')->default(false);
            $table->boolean('whatsapp_enabled')->default(false);
            $table->boolean('whatsapp_consent_given')->default(false);
            $table->timestampTz('whatsapp_consent_at')->nullable();
            $table->char('locale', 2)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->json('categories')->nullable();
            $table->json('quiet_hours')->nullable();
            $table->timestamps();
        });

        Schema::create($this->tenantTable('communication_events'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->nullable()->index();
            $table->unsignedInteger('notification_id')->nullable()->index();
            $table->string('event_name', 80);
            $table->string('channel', 40)->default('app');
            $table->string('status', 40)->default('recorded');
            $table->string('provider', 80)->nullable();
            $table->string('template_key', 120)->nullable();
            $table->json('metadata')->nullable();
            $table->text('error_message')->nullable();
            $table->timestampTz('occurred_at')->useCurrent();
            $table->timestamps();
        });

        Schema::create($this->tenantTable('conversation_threads'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedInteger('manager_id')->nullable()->index();
            $table->string('subject_type', 40)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->string('title', 200);
            $table->string('status', 20)->default('open')->index();
            // #8746 / #8747 [BOS-CHAT] — groupe + curseur `seq` par fil.
            $table->string('kind', 20)->default('direct');
            $table->unsignedInteger('created_by')->nullable();
            $table->unsignedBigInteger('last_message_id')->nullable();
            $table->unsignedBigInteger('last_message_seq')->default(0);
            $table->timestampTz('last_message_at')->nullable();
            $table->timestampTz('employee_last_read_at')->nullable();
            $table->timestampTz('manager_last_read_at')->nullable();
            $table->timestamps();

            $table->index(['company_id', 'employee_id']);
            $table->index(['company_id', 'manager_id']);
            $table->index(['subject_type', 'subject_id']);
            $table->index(['company_id', 'kind']);
        });

        Schema::create($this->tenantTable('conversation_messages'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedBigInteger('conversation_thread_id')->index();
            $table->unsignedInteger('author_id');
            $table->text('body');
            $table->string('attachment_path', 255)->nullable();
            $table->string('attachment_original_name', 255)->nullable();
            $table->string('attachment_mime_type', 100)->nullable();
            $table->unsignedInteger('attachment_size')->nullable();
            // #8748 [BOS-CHAT] — disque réel de la pièce jointe.
            $table->string('attachment_disk', 32)->nullable();
            // #8747 [BOS-CHAT] — ordre total, anti-doublon, réponse,
            // édition et suppression logique.
            $table->unsignedBigInteger('seq')->nullable();
            $table->string('client_message_id', 64)->nullable();
            $table->unsignedBigInteger('reply_to_message_id')->nullable();
            $table->timestampTz('edited_at')->nullable();
            $table->timestampTz('deleted_at')->nullable();
            $table->unsignedInteger('deleted_by_id')->nullable();
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['conversation_thread_id', 'created_at']);
            $table->index(['conversation_thread_id', 'seq']);
            $table->index(['conversation_thread_id', 'deleted_at']);
        });

        // #8750 [BOS-CHAT] — modération : tables créées par
        // createPostSprintModuleTables() (seul chemin exécuté en pgsql).

        Schema::create($this->tenantTable('company_announcements'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedInteger('created_by');
            $table->string('title', 200);
            $table->text('body');
            $table->string('priority', 20)->default('normal');
            $table->string('audience_type', 20)->default('company');
            $table->unsignedInteger('audience_department_id')->nullable();
            $table->unsignedInteger('audience_employee_id')->nullable();
            $table->string('status', 20)->default('published');
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('scheduled_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->timestampTz('cancelled_at')->nullable();
            $table->unsignedInteger('cancelled_by')->nullable();
            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamps();

            $table->index(['company_id', 'published_at']);
            $table->index(['company_id', 'audience_type']);
            $table->index(['company_id', 'status']);
            $table->index(['status', 'scheduled_at']);
        });

        Schema::create($this->tenantTable('cabinet_folders'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedInteger('parent_id')->nullable()->index();
            $table->string('name', 255);
            $table->timestamps();
        });

        Schema::create($this->tenantTable('cabinet_documents'), function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->unsignedInteger('employee_id')->index();
            $table->unsignedInteger('folder_id')->nullable()->index();
            $table->string('name', 255);
            $table->string('original_name', 255);
            $table->string('mime_type', 127);
            $table->unsignedBigInteger('size');
            $table->string('disk', 50)->default('local');
            $table->string('path', 500);
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create($this->tenantTable('departments'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->string('name', 150);
            // Issue #6684 : la migration réelle (2026_04_01_000100) crée
            // departments SANS updated_at (table minimale volontaire) — la
            // fixture doit refléter le vrai schéma pour que les tests
            // exercent le chemin de provisioning réel (insertGetId sans
            // updated_at).
            $table->timestampTz('created_at')->useCurrent();
        });

        Schema::create($this->tenantTable('positions'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->string('name', 150);
            $table->unsignedInteger('department_id');
            $table->timestamps();
        });

        Schema::create($this->tenantTable('sites'), function (Blueprint $table): void {
            $table->increments('id');
            $table->uuid('company_id')->nullable()->index();
            $table->string('name', 150);
            // BOS-T-01 / #8624 — miroir de la migration
            // 2026_10_17_120000_8624_sites_first_class : l'établissement est un
            // axe de données de premier ordre. Sans ces colonnes dans la
            // fixture, tout test qui crée un site réel (provisioning, CRUD)
            // échouerait en « column does not exist ».
            $table->string('code', 30)->nullable();
            $table->string('site_type', 30)->nullable();
            $table->string('status', 20)->default('active');
            $table->string('timezone', 50)->nullable();
            $table->char('currency', 3)->nullable();
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            $this->setPostgresSearchPath('public');
        }

        Schema::create('personal_access_tokens', function (Blueprint $table): void {
            $table->id();
            $table->morphs('tokenable');
            $table->string('name');
            $table->string('token', 64)->unique();
            $table->text('abilities')->nullable();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('user_lookups', function (Blueprint $table): void {
            $table->string('email', 150)->primary();
            $table->uuid('company_id');
            $table->string('schema_name', 63);
            $table->unsignedInteger('employee_id');
            $table->string('role', 20);
        });
        // #5444 : registre d'idempotence des webhooks entrants (table publique,
        // miroir migration public/2026_08_25_000001_create_webhook_events_table).
        Schema::create('webhook_events', function (Blueprint $table): void {
            $table->id();
            $table->string('source', 32);
            $table->string('event_id', 191);
            $table->char('payload_hash', 64);
            $table->unsignedSmallInteger('response_code')->default(0);
            $table->text('response_body')->nullable();
            $table->timestamps();

            $table->unique(['source', 'event_id']);
        });
        // BC-10 (#9100) — sources d'offres d'emploi externes (agrégateurs) et
        // offres importées. Tables PUBLIQUES : une offre importée n'appartient
        // à aucun tenant (miroir de la migration
        // public/2026_11_08_000001_9100_create_job_sources_tables).
        Schema::create('job_sources', function (Blueprint $table): void {
            $table->id();
            $table->string('provider', 40)->unique();
            $table->string('label', 120);
            $table->string('status', 20)->default('not_connected');
            $table->text('credentials_encrypted')->nullable();
            $table->jsonb('config')->nullable();
            $table->timestampTz('last_synced_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->unsignedInteger('offers_imported')->default(0);
            $table->timestampsTz();
        });

        Schema::create('external_job_offers', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('source_id');
            $table->string('external_id', 191);
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('company_name', 200);
            $table->string('location', 200)->nullable();
            $table->string('country', 2)->nullable();
            $table->string('remote_policy', 20)->default('onsite');
            $table->string('contract_type', 20)->default('cdi');
            $table->decimal('salary_min', 12, 2)->nullable();
            $table->decimal('salary_max', 12, 2)->nullable();
            $table->string('currency', 3)->nullable();
            $table->string('apply_url', 500);
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->string('status', 20)->default('published');
            $table->jsonb('raw_payload')->nullable();
            $table->timestampsTz();

            $table->unique(['source_id', 'external_id']);
            $table->index(['status', 'published_at']);
        });

        Schema::create('super_admins', function (Blueprint $table): void {
            $table->increments('id');
            $table->string('name', 100);
            $table->string('email', 150)->unique();
            $table->string('password_hash', 255);
            // Issue #2630 : statut de compte (migration 2026_08_15_000002).
            $table->string('status', 20)->default('active');
            // Issue #7553 : rôle interne plateforme (migration 2026_09_16_000001).
            $table->string('platform_role', 32)->default('super_admin');
            $table->string('two_fa_secret', 32)->nullable();
            $table->timestampTz('last_login_at')->nullable();
            $table->timestampTz('created_at')->nullable();
        });
        Schema::create('platform_identity_provider_settings', function (Blueprint $table): void {
            $table->unsignedSmallInteger('id')->primary();
            $table->text('settings');
            $table->string('updated_by', 180)->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->timestampTz('updated_at')->useCurrent();
        });
        Schema::create('user_invitations', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('company_id');
            $table->string('schema_name', 63);
            $table->unsignedInteger('employee_id');
            $table->string('email', 150);
            $table->string('role', 20);
            $table->string('manager_role', 30)->nullable();
            $table->string('invited_by_type', 20);
            $table->string('invited_by_email', 150);
            $table->string('token_hash', 64)->unique();
            $table->timestampTz('expires_at');
            $table->timestampTz('accepted_at')->nullable();
            $table->timestampTz('last_sent_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });

        // PA2-COMM-005 — Platform-wide announcements (public schema, not
        // tenant-scoped; see database/migrations/public/2026_07_23_000002_...).
        Schema::create('platform_announcements', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('created_by');
            $table->string('title', 200);
            $table->text('body');
            $table->string('category', 20)->default('news');
            $table->string('severity', 20)->default('normal');
            $table->string('audience_type', 20)->default('all');
            $table->timestampTz('published_at')->nullable();
            $table->timestampTz('expires_at')->nullable();
            $table->unsignedInteger('companies_count')->default(0);
            $table->unsignedInteger('recipients_count')->default(0);
            $table->timestamps();

            $table->index(['published_at']);
            $table->index(['audience_type']);
        });

        Schema::create('platform_announcement_companies', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('platform_announcement_id');
            $table->uuid('company_id');
            $table->timestampTz('created_at')->nullable();

            $table->unique(['platform_announcement_id', 'company_id'], 'platform_announcement_companies_unique');
            $table->index('company_id');
        });

        // PA2-COMM-012 — Pilot client support center (public schema, not
        // tenant-scoped; see database/migrations/public/2026_07_25_000002_...).
        Schema::create('platform_support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id');
            $table->unsignedInteger('created_by_employee_id');
            $table->string('subject', 200);
            $table->string('category', 30)->default('general');
            $table->string('priority', 20)->default('normal');
            $table->string('status', 20)->default('open');
            $table->unsignedInteger('assigned_super_admin_id')->nullable();
            $table->timestampTz('last_message_at')->nullable();
            $table->timestampTz('resolved_at')->nullable();
            $table->timestamps();

            $table->index('company_id');
            $table->index('status');
            $table->index('priority');
            $table->index('last_message_at');
        });

        Schema::create('platform_support_messages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('platform_support_ticket_id');
            $table->unsignedInteger('author_employee_id')->nullable();
            $table->unsignedInteger('author_super_admin_id')->nullable();
            $table->text('body');
            $table->timestampTz('created_at')->nullable();

            $table->index('platform_support_ticket_id');
        });

        // PA2-MKT-007 — Marketing acquisition leads (public schema, not
        // tenant-scoped; see database/migrations/public/2026_07_26_000001_...).
        Schema::create('marketing_leads', function (Blueprint $table): void {
            $table->id();
            $table->string('external_id', 80)->unique();
            $table->string('type', 30);
            $table->string('email', 255);
            $table->string('locale', 5)->default('fr');
            $table->string('country', 2)->nullable();
            $table->string('page', 300)->nullable();
            $table->string('source', 120)->nullable();
            $table->string('campaign', 120)->nullable();
            $table->string('ip', 64)->nullable();
            $table->string('referrer', 500)->nullable();
            $table->text('payload')->nullable();
            $table->string('status', 20)->default('new');
            $table->text('note')->nullable();
            $table->uuid('converted_company_id')->nullable();
            $table->boolean('crm_forwarded')->default(false);
            $table->boolean('email_forwarded')->default(false);
            $table->timestampTz('captured_at')->nullable();
            // #10066 — colonnes de qualification des leads. La fixture doit
            // refleter le schema REEL : sans elles, tout test qui passe par
            // `CreatesMvpSchema` (et non par la migration) echouait en
            // `SQLSTATE[42703] column "qualification_score" does not exist`
            // — 13 rouges sur main, sans rapport avec le code teste.
            // Types identiques a
            // `database/migrations/public/2026_12_01_000100_10066_...`.
            $table->unsignedSmallInteger('qualification_score')->nullable();
            $table->uuid('owner_id')->nullable();
            $table->string('disqualified_reason', 40)->nullable();
            $table->timestampTz('sla_due_at')->nullable();
            $table->timestamps();

            $table->index(['type']);
            $table->index(['source']);
            $table->index(['status']);
            $table->index(['created_at']);
        });

        // PA2-ADM-006 — Secure super-admin impersonation sessions (public
        // schema; see database/migrations/public/2026_07_23_000003_...).
        Schema::create('platform_impersonation_sessions', function (Blueprint $table): void {
            $table->id();
            $table->unsignedInteger('super_admin_id');
            $table->uuid('company_id');
            $table->unsignedBigInteger('employee_id');
            $table->unsignedBigInteger('personal_access_token_id')->nullable();
            $table->string('company_name', 200)->nullable();
            $table->string('employee_name', 200)->nullable();
            $table->string('employee_email', 150)->nullable();
            $table->string('reason', 500);
            $table->string('ip_address', 45)->nullable();
            $table->timestampTz('expires_at');
            $table->timestampTz('ended_at')->nullable();
            $table->unsignedInteger('ended_by')->nullable();
            $table->timestampTz('created_at')->nullable();

            $table->index('super_admin_id');
            $table->index('company_id');
            $table->index('employee_id');
            $table->index('expires_at');
        });

        $this->createPostSprintModuleTables();
        $this->createVerticalParityTables();
        $this->ensureTenantConnectorConnectionsTable();
        $this->restoreDefaultSearchPath();
    }

    /**
     * Keep the MVP communication fixture compatible with the tenant WhatsApp
     * resolver without loading the full connector module migration set.
     */
    private function ensureTenantConnectorConnectionsTable(): void
    {
        $table = $this->tenantTable('connector_connections');
        if (Schema::hasTable($table)) {
            return;
        }

        Schema::create($table, function (Blueprint $table): void {
            $table->id();
            $table->uuid('company_id')->index();
            $table->string('catalog_key', 60)->index();
            $table->string('label', 120);
            $table->string('status', 20)->default('draft')->index();
            $table->jsonb('config')->nullable();
            $table->text('secrets')->nullable();
            $table->string('last_check_status', 20)->nullable();
            $table->timestamp('last_checked_at')->nullable();
            $table->unsignedInteger('created_by')->nullable();
            $table->timestamps();
            $table->index(['company_id', 'catalog_key', 'status'], 'connector_connections_lookup_idx');
        });
    }

    protected function tearDownMvpSchema(): void
    {
        app()->forgetInstance('current_company');

        if (DB::getDriverName() === 'pgsql') {
            $this->restoreDefaultSearchPath();

            // The MVP fixture drops/recreates both schemas outside Laravel's
            // migration repository. Force the next RefreshTenantDatabase test
            // to rebuild the canonical public + tenant schema instead of
            // reusing RefreshDatabaseState::$migrated from the prior class.
            RefreshDatabaseState::$migrated = false;

            return;
        }

        // Supprimer les tables SmartAttendance avant les tables MVP (contraintes FK)
        //
        // Note : l'ancienne garde `method_exists($this, 'dropSmartAttendanceTables')`
        // a été retirée. Aucune classe de test ne définit ce hook, et PHPStan
        // niveau 8 la signalait comme « toujours fausse » dans chaque classe
        // consommatrice — un bruit qui masquait les vrais findings. Si un jour
        // un consommateur a besoin de ce hook, il l'appellera explicitement.
        $this->dropMvpTables();
        $this->restoreDefaultSearchPath();
    }

    private function preparePostgresSchemas(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->setPostgresSearchPath('public');

        // Issue #6754 — pollution croisée : après une classe
        // `RefreshTenantDatabase` (migration COMPLÈTE) ou le bootstrap CI
        // (setup-backend-db), le schéma `public` garde des types
        // composites/enum/domain orphelins que `DROP TABLE ... CASCADE` ne
        // supprime pas → le `CREATE TABLE` homonyme de la fixture SQL lève
        // 23505 (pg_type_typname_nsp_index, ex. `seed_locks`). On purge donc
        // les TYPES orphelins APRÈS les drops de tables gérées par la
        // fixture. Les tables publiques issues de vraies migrations
        // (company_requests, platform_support_tickets, …) DOIVENT survivre :
        // de nombreux tests CreatesMvpSchema les requêtent (contrat API réel)
        // alors que la fixture ne les recrée pas. (Régression 2026-09-02 :
        // purge des tables en plus des types → 28 tests Feature rouges,
        // relation "platform_support_tickets"/"company_requests" does not
        // exist.)
        $this->dropPostgresPublicTables();

        $this->purgeOrphanPublicTypes();

        DB::statement('DROP SCHEMA IF EXISTS shared_tenants CASCADE');
        DB::statement('CREATE SCHEMA IF NOT EXISTS shared_tenants');
    }

    /**
     * Purge les types composites/enum/domain ORPHELINS du schéma `public`
     * (issue #6754) — PAS les tables.
     *
     * Un type n'est droppé que s'il n'est référencé par AUCUNE colonne
     * (tous schémas confondus) : les enums encore utilisés par des tables
     * publiques réelles conservées (ex. company_requests.status) ne sont
     * jamais supprimés (DROP TYPE ... CASCADE supprimerait la colonne).
     *
     * Les tables publiques issues de vraies migrations (bootstrap CI ou
     * fichier RefreshTenantDatabase précédent) sont volontairement
     * CONSERVÉES : la fixture ne recrée pas toutes les tables publiques que
     * les tests CreatesMvpSchema requêtent (ex. company_requests,
     * platform_support_tickets). Les tables que la fixture gère sont déjà
     * purgées par `dropPostgresPublicTables()` + les DROP en tête de
     * mvp_schema.pgsql.sql.
     *
     * @see RefreshTenantDatabase::purgePublicSchema() (lui purge table +
     *     type car une re-migration complète suit immédiatement)
     */
    private function purgeOrphanPublicTypes(): void
    {
        // #9853 — la version précédente évaluait une sous-requête CORRÉLÉE par
        // type candidat : pour chacun des ~93 types, elle rescannait les
        // 28 477 colonnes de `pg_attribute` ET, pour chaque colonne, relançait
        // un sous-scan de `pg_type` (`at.typelem = t.oid`). Coût observé :
        // > 4 min 49 s sans jamais rendre la main (blocage de TOUTE la suite
        // `CreatesMvpSchema`, cf. `pg_stat_activity`). On matérialise donc
        // UNE FOIS l'ensemble des oids référencés (colonnes + types tableaux)
        // dans une CTE, puis on fait une simple anti-jointure : O(colonnes +
        // types) au lieu de O(types × colonnes × types).
        DB::statement(<<<'SQL'
            DO $do$
            DECLARE
                r record;
            BEGIN
                FOR r IN
                    WITH referenced AS MATERIALIZED (
                        -- Tout oid utilisé comme type de colonne vivante…
                        SELECT DISTINCT a.atttypid AS oid
                        FROM pg_catalog.pg_attribute a
                        WHERE NOT a.attisdropped
                        UNION
                        -- …ou comme type élément d'un type tableau (garde anti
                        -- DROP CASCADE sur les tables réelles conservées, ex.
                        -- company_requests et son enum de statut).
                        SELECT DISTINCT at.typelem AS oid
                        FROM pg_catalog.pg_type at
                        WHERE at.typelem <> 0
                    )
                    SELECT t.typname
                    FROM pg_catalog.pg_type t
                    JOIN pg_catalog.pg_namespace n ON n.oid = t.typnamespace
                    WHERE n.nspname = 'public'
                      AND t.typtype IN ('c', 'e', 'd')
                      AND t.typname NOT LIKE '\_%'
                      AND NOT EXISTS (
                          SELECT 1 FROM referenced ref WHERE ref.oid = t.oid
                      )
                LOOP
                    BEGIN
                        EXECUTE 'DROP TYPE IF EXISTS public.' || quote_ident(r.typname) || ' CASCADE';
                    EXCEPTION
                        WHEN dependent_objects_still_exist THEN
                            -- Row type d'une table publique réelle conservée
                            -- (ex. `migrations` laissée par une classe
                            -- RefreshTenantDatabase précédente) : la garde
                            -- pg_attribute ci-dessus ne couvre pas les row
                            -- types de tables — on les conserve (la table est
                            -- volontairement gardée).
                            NULL;
                    END;
                END LOOP;
            END $do$;
            SQL);
    }

    private function loadPostgresFixtureDrops(): void
    {
        DB::statement('CREATE SCHEMA IF NOT EXISTS shared_tenants');

        foreach ($this->splitPostgresStatements(file_get_contents(__DIR__.'/sql/mvp_schema.pgsql.sql') ?: '') as $statement) {
            if (str_starts_with($statement, 'DROP')) {
                DB::statement($statement);
            }
        }
    }

    private function loadPostgresFixtureCreates(): void
    {
        foreach ($this->splitPostgresStatements(file_get_contents(__DIR__.'/sql/mvp_schema.pgsql.sql') ?: '') as $statement) {
            if (! str_starts_with($statement, 'DROP')) {
                DB::statement($statement);
            }
        }
    }

    private function dropPostgresPublicTables(): void
    {
        DB::statement('DROP TABLE IF EXISTS public.platform_identity_provider_settings CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.platform_password_reset_tokens CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.user_invitations CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.super_admins CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.user_lookups CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.personal_access_tokens CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.languages CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.partner_referrals CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.commissions CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.partner_payout_requests CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.partners CASCADE');
        // Les 4 tables Edge vivent désormais dans `shared_tenants` (voir plus
        // haut) ; les DROP `public` restent pour nettoyer les bases de test
        // construites avant ce correctif.
        DB::statement('DROP TABLE IF EXISTS public.edge_licenses CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.sync_queue CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.sync_logs CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.edge_nodes CASCADE');
        DB::statement('DROP TABLE IF EXISTS shared_tenants.edge_licenses CASCADE');
        DB::statement('DROP TABLE IF EXISTS shared_tenants.sync_queue CASCADE');
        DB::statement('DROP TABLE IF EXISTS shared_tenants.sync_logs CASCADE');
        DB::statement('DROP TABLE IF EXISTS shared_tenants.edge_nodes CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.companies CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.user_employee_links CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.feature_flag_audits CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.users CASCADE');
        DB::statement('DROP TABLE IF EXISTS public.plans CASCADE');
        DB::statement('DROP TABLE IF EXISTS shared_tenants.features CASCADE');
    }

    /**
     * La fixture MVP est-elle déjà construite pour cette base dans CE process ?
     * Vérifie le marqueur `shared_tenants.__mvp_fixture_ready` (créé APRÈS un
     * build complet) ET quelques tables représentatives (public + tenant) :
     * un marqueur peut survivre à un process tué en plein milieu (le build
     * n'est pas transactionnel) ou à un état résiduel modifié hors du build —
     * on ne fait alors JAMAIS confiance au marqueur et on rebuild (idempotent).
     * Un `RefreshTenantDatabase` intercalé DROP le schéma `shared_tenants`
     * (migrate:fresh + purge) → le marqueur disparaît → le prochain build est
     * rejoué : l'invalidation est automatique et le coût par test se limite à
     * cette requête (~1 ms).
     */
    private function mvpFixtureReady(): bool
    {
        $row = DB::selectOne(
            "SELECT to_regclass('shared_tenants.__mvp_fixture_ready') AS marker,
                    to_regclass('public.companies') AS companies,
                    to_regclass('shared_tenants.employees') AS employees"
        );

        return $row !== null
            && $row->marker !== null
            && $row->companies !== null
            && $row->employees !== null;
    }

    /**
     * Enregistre le marqueur de fixture et persiste la liste des tables créées
     * par le build (utilisée par resetMvpFixtureTables pour l'isolation par
     * TRUNCATE). La liste est calculée par différence : tables présentes après
     * le build MOINS tables présentes avant (état canonique résiduel — les
     * tables publiques de vraies migrations qui survivent au build ne sont
     * jamais tronquées).
     *
     * @param  array<int, string>  $preBuildTables  tables présentes avant le build
     */
    private function markMvpFixtureReady(array $preBuildTables): void
    {
        $pre = array_flip($preBuildTables);
        $fixtureTables = [];

        foreach ($this->snapshotSchemaTables() as $qualified) {
            if (! isset($pre[$qualified])) {
                $fixtureTables[] = $qualified;
            }
        }

        DB::statement('CREATE TABLE shared_tenants.__mvp_fixture_ready (table_name text PRIMARY KEY)');

        foreach ($fixtureTables as $qualified) {
            DB::table('shared_tenants.__mvp_fixture_ready')->insert(['table_name' => $qualified]);
        }
    }

    /**
     * @return array<int, string> tables « schéma.table » de public +
     *                            shared_tenants (hors marqueur de fixture)
     */
    private function snapshotSchemaTables(): array
    {
        $rows = DB::select(
            "SELECT schemaname, tablename
               FROM pg_catalog.pg_tables
              WHERE schemaname IN ('public', 'shared_tenants')
                AND tablename <> '__mvp_fixture_ready'
              ORDER BY schemaname, tablename"
        );

        $tables = [];

        foreach ($rows as $row) {
            $row = (array) $row;
            $tables[] = (string) $row['schemaname'].'.'.(string) $row['tablename'];
        }

        return $tables;
    }

    /**
     * Purge les lignes laissées par le test précédent : TRUNCATE de toutes les
     * tables créées par la fixture (listées dans le marqueur), RESTART IDENTITY
     * inclus. Coût ~1 s au lieu de 25-46 s de rebuild (issue #6928).
     *
     * Seules les tables ENCORE PRÉSENTES sont tronquées : certains tests
     * DROP volontairement des tables de la fixture en cours de test pour
     * simuler une dérive de schéma (ex. TenantIsolationTest DROP
     * shared_tenants.employees, PlatformAdminAiChatTest DROP
     * ai_conversations) — le TRUNCATE suivant ne doit pas échouer en 42P01
     * sur une table absente. Si une table de la garde (companies/employees)
     * manque, le setUp suivant repassera par un rebuild complet (idempotent).
     */
    private function resetMvpFixtureTables(): void
    {
        $rows = DB::table('shared_tenants.__mvp_fixture_ready')
            ->whereRaw('to_regclass(table_name) IS NOT NULL')
            ->pluck('table_name');

        if ($rows->isEmpty()) {
            return;
        }

        $tables = $rows
            ->map(static fn (string $qualified): string => '"'.str_replace('.', '"."', $qualified).'"')
            ->implode(', ');

        DB::statement("TRUNCATE TABLE {$tables} RESTART IDENTITY CASCADE");
    }

    /**
     * Exécute la fixture SQL statement-by-statement to avoid PostgreSQL rolling
     * back an entire multi-statement batch when one DDL statement fails.
     *
     * @return list<string>
     */
    private function splitPostgresStatements(string $sql): array
    {
        $statements = preg_split('/;\s*(?:\r?\n|$)/', $sql);

        if ($statements === false) {
            throw new \RuntimeException('Unable to split PostgreSQL test schema fixture.');
        }

        return array_values(array_filter(array_map(
            static fn (string $statement): string => trim($statement),
            $statements
        )));
    }

    private function tenantTable(string $table): string
    {
        return $table;
    }

    /**
     * Pose le CHECK `employees_pas_rate_range` comme le fait la migration
     * tenant #7936, de façon idempotente.
     *
     * La borne doit être appliquée par le serveur : une validation applicative
     * seule laisserait un taux à 250 % déclarable à l'administration fiscale.
     * On interroge `pg_constraint` (source de vérité) plutôt que d'attraper
     * l'erreur de l'ALTER, pour ne pas avaler une erreur de nature différente.
     */
    private function ensurePasRateRangeConstraint(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (! Schema::hasColumn('employees', 'pas_rate')) {
            return;
        }

        $exists = DB::selectOne(
            'SELECT 1 AS present FROM pg_constraint c '
            .'JOIN pg_class t ON t.oid = c.conrelid '
            .'JOIN pg_namespace n ON n.oid = t.relnamespace '
            ."WHERE c.conname = 'employees_pas_rate_range' AND t.relname = 'employees' "
            .'AND n.nspname = current_schema() LIMIT 1'
        );

        if ($exists !== null) {
            return;
        }

        DB::statement(
            'ALTER TABLE employees ADD CONSTRAINT employees_pas_rate_range '
            .'CHECK (pas_rate IS NULL OR (pas_rate >= 0 AND pas_rate <= 100))'
        );
    }

    private function moduleTable(string $table): string
    {
        return DB::getDriverName() === 'pgsql' ? 'shared_tenants.'.$table : $table;
    }

    /**
     * ATS (#9461) — colonnes additives du CV sur `applicants`.
     *
     * Idempotent et sans effet si la table n'existe pas encore : appelé à la
     * construction de la fixture ET à chaque réutilisation d'une base déjà
     * construite, pour qu'une base de test ancienne reste utilisable.
     */
    private function ensureApplicantResumeTextColumns(): void
    {
        $table = $this->moduleTable('applicants');

        if (! Schema::hasTable($table)) {
            return;
        }

        if (! Schema::hasColumn($table, 'resume_text')) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->text('resume_text')->nullable();
            });
        }

        if (! Schema::hasColumn($table, 'resume_text_extracted_at')) {
            Schema::table($table, function (Blueprint $blueprint): void {
                $blueprint->timestampTz('resume_text_extracted_at')->nullable();
            });
        }
    }

    /**
     * #10102 — colonnes de qualification des leads (#10066) sur
     * `public.marketing_leads`.
     *
     * Même contrat que `ensureApplicantResumeTextColumns()` (#9461) et
     * `ensurePlatformPublicTables()` (#9741) : la fixture est construite UNE
     * fois par base puis mise en cache (`__mvp_fixture_ready`, #6928), donc
     * une base marquée prête AVANT #10066 n'a jamais les quatre colonnes
     * ajoutées par
     * `database/migrations/public/2026_12_01_000100_10066_...`.
     *
     * Sans cette garde, 13 tests rouges sur main en
     * `SQLSTATE[42703] column "qualification_score" does not exist` — un
     * rouge sans rapport avec le code testé, qui ne disparaissait qu'en
     * recréant la base de test à la main.
     *
     * Les types sont ceux de la migration : `unsignedSmallInteger` nullable
     * (NULL = jamais évalué, plus honnête qu'un 0 qui se lirait « mauvais
     * lead »), `uuid` nullable (un lead d'acquisition n'appartient à aucun
     * tenant, donc pas de FK), `string(40)` nullable (motif whitelisté) et
     * `timestampTz` nullable (échéance de premier contact).
     */
    private function ensureMarketingLeadQualificationColumns(): void
    {
        // `public.` explicite : le search_path de session est
        // `shared_tenants,public`, donc un nom non qualifié résoudrait vers
        // `shared_tenants.marketing_leads` (inexistante) et la garde
        // sortirait sans rien faire — exactement le piège documenté par
        // `workerPublicSchemaReady()` (#9399).
        $table = DB::getDriverName() === 'pgsql' ? 'public.marketing_leads' : 'marketing_leads';

        if (! Schema::hasTable($table)) {
            return;
        }

        $columns = [
            'qualification_score' => fn (Blueprint $blueprint) => $blueprint->unsignedSmallInteger('qualification_score')->nullable(),
            'owner_id' => fn (Blueprint $blueprint) => $blueprint->uuid('owner_id')->nullable(),
            'disqualified_reason' => fn (Blueprint $blueprint) => $blueprint->string('disqualified_reason', 40)->nullable(),
            'sla_due_at' => fn (Blueprint $blueprint) => $blueprint->timestampTz('sla_due_at')->nullable(),
        ];

        foreach ($columns as $column => $definition) {
            if (Schema::hasColumn($table, $column)) {
                continue;
            }

            Schema::table($table, function (Blueprint $blueprint) use ($definition): void {
                $definition($blueprint);
            });
        }
    }

    /**
     * #9741 — tables PUBLIQUES que la fixture ne crée pas mais que le code
     * applicatif interroge en dur.
     *
     * La fixture est construite UNE fois par base puis mise en cache
     * (`__mvp_fixture_ready`, #6928) : une table ajoutée par une migration
     * APRÈS la construction n'existe jamais dans une base de test déjà
     * marquée prête. C'est exactement ce qui cassait le cockpit super-admin :
     * `PlatformAdminStatsService` lit `public.failed_jobs` et
     * `public.platform_support_tickets`, absentes de la fixture → 42P01 →
     * `reportDashboardFailure()` → 503 sur `/admin/dashboard/*`.
     *
     * Même contrat que `ensureApplicantResumeTextColumns()` : idempotent,
     * appelé à la construction ET à chaque réutilisation d'une base déjà
     * construite. Miroir exact des migrations
     * `public/2026_07_23_000001_create_failed_jobs_table.php` et
     * `public/2026_07_25_000002_create_platform_support_tickets_table.php`.
     */
    private function ensurePlatformPublicTables(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $created = [];

        if (! Schema::hasTable('public.failed_jobs')) {
            Schema::create('public.failed_jobs', function (Blueprint $table): void {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestampTz('failed_at')->useCurrent();
            });
        }

        if (! Schema::hasTable('public.platform_support_tickets')) {
            Schema::create('public.platform_support_tickets', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedInteger('created_by_employee_id');
                $table->string('subject', 200);
                $table->string('category', 30)->default('general');
                $table->string('priority', 20)->default('normal');
                $table->string('status', 20)->default('open');
                $table->unsignedInteger('assigned_super_admin_id')->nullable();
                $table->timestampTz('last_message_at')->nullable();
                $table->timestampTz('resolved_at')->nullable();
                $table->timestamps();

                $table->index('company_id');
                $table->index('status');
                $table->index('priority');
                $table->index('last_message_at');
            });
        }

        if (! Schema::hasTable('public.platform_password_reset_tokens')) {
            Schema::create('public.platform_password_reset_tokens', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('super_admin_id')
                    ->references('id')
                    ->on('public.super_admins')
                    ->cascadeOnDelete();
                $table->char('token_hash', 64)->unique();
                $table->timestampTz('expires_at');
                $table->timestampTz('used_at')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->index(['super_admin_id', 'expires_at'], 'platform_password_reset_admin_expiry_index');
            });
        }

        if (! Schema::hasTable('public.platform_identity_provider_settings')) {
            Schema::create('public.platform_identity_provider_settings', function (Blueprint $table): void {
                $table->unsignedSmallInteger('id')->primary();
                $table->text('settings');
                $table->string('updated_by', 180)->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        // Public user phone identity (#8736). The fixture may already be
        // marked ready when this migration is added, so keep it additive.
        if (Schema::hasTable('public.users') && ! Schema::hasColumn('public.users', 'phone_e164')) {
            Schema::table('public.users', function (Blueprint $table): void {
                $table->string('phone_e164', 16)->nullable();
            });
        }
        if (Schema::hasTable('public.users')) {
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS users_phone_e164_unique '
                .'ON public.users (phone_e164) WHERE phone_e164 IS NOT NULL'
            );

            // Compte public M2 (#9104). Le DROP/rebuild de cette fixture peut
            // remplacer `public.users` alors que le dépôt des migrations dit
            // déjà #9104 exécutée; garantir les colonnes ici rend le schéma
            // indépendant de l'ordre d'exécution des classes de test.
            foreach ([
                'phone_verified_at',
                'deletion_requested_at',
                'purge_scheduled_at',
            ] as $column) {
                if (Schema::hasColumn('public.users', $column)) {
                    continue;
                }

                Schema::table('public.users', function (Blueprint $table) use ($column): void {
                    $table->timestamp($column)->nullable();
                });
            }
        }

        // La migration #9104 peut avoir été marquée exécutée avant qu'une
        // ancienne fixture ne remplace une partie du schéma public. Recréer
        // la table ici évite que les tests de jetons push dépendent d'un autre
        // test ayant exécuté la migration juste avant eux.
        if (! Schema::hasTable('public.public_device_tokens')) {
            Schema::create('public.public_device_tokens', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->string('token', 255)->unique();
                $table->string('platform', 20)->default('unknown');
                $table->string('device_name', 120)->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->timestamps();

                $table->index('user_id', 'public_device_tokens_user_id_index');
            });
        }

        if (! Schema::hasTable('public.platform_support_messages')) {
            Schema::create('public.platform_support_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('platform_support_ticket_id')
                    ->references('id')
                    ->on('public.platform_support_tickets')
                    ->cascadeOnDelete();
                $table->unsignedInteger('author_employee_id')->nullable();
                $table->unsignedInteger('author_super_admin_id')->nullable();
                $table->text('body');
                $table->timestampTz('created_at')->nullable();

                $table->index('platform_support_ticket_id');
            });
        }

        // Référentiel RestaurantManager amorcé par
        // `ActivateRestaurantManagerAction` → `RestaurantReferentialSeederService`
        // dès qu'une solution `restaurant` est activée (provisioning plateforme
        // ou console). Ces 4 tables manquaient à la fixture : l'activation
        // échouait en 42P01 et faisait tomber le provisioning en 500.
        // Miroir des migrations tenant 2026_08_30_001519_6166 (branches),
        // 2026_08_30_001521_6167 (catégories) et 2026_08_30_001522_6168
        // (unités, taux de TVA).
        if (! Schema::hasTable($this->moduleTable('restaurant_branches'))) {
            Schema::create($this->moduleTable('restaurant_branches'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('name', 150);
                $table->string('address', 255)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('timezone', 50)->default('UTC');
                $table->char('currency', 3)->default('DZD');
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'restaurant_branches_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('restaurant_units'))) {
            Schema::create($this->moduleTable('restaurant_units'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 20);
                $table->string('label', 80);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'restaurant_units_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('restaurant_tax_rates'))) {
            Schema::create($this->moduleTable('restaurant_tax_rates'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 20);
                $table->string('label', 80);
                $table->unsignedInteger('rate_bps')->default(0);
                $table->boolean('is_default')->default(false);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'restaurant_tax_rates_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('restaurant_categories'))) {
            Schema::create($this->moduleTable('restaurant_categories'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('branch_id')->nullable();
                $table->string('name', 120);
                $table->string('color', 7)->nullable();
                $table->smallInteger('sort_order')->default(0);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'branch_id', 'name'], 'restaurant_categories_company_branch_name_unique');
            });
        }

        // #9741 — une table créée APRÈS `markMvpFixtureReady()` n'est pas dans
        // `__mvp_fixture_ready`, donc `resetMvpFixtureTables()` ne la tronque
        // jamais : les lignes d'un test fuient dans le suivant (un ticket de
        // support créé par un test faisait répondre 404 au suivant, qui
        // tombait sur le ticket d'une AUTRE société). On enregistre donc les
        // tables de cette garde dans le marqueur, comme le fait la
        // construction initiale.
        if (Schema::hasTable('shared_tenants.__mvp_fixture_ready')) {
            foreach ([
                'public.failed_jobs',
                'public.platform_support_tickets',
                'public.platform_support_messages',
                'public.platform_password_reset_tokens',
                'public.public_device_tokens',
                $this->moduleTable('restaurant_branches'),
                $this->moduleTable('restaurant_units'),
                $this->moduleTable('restaurant_tax_rates'),
                $this->moduleTable('restaurant_categories'),
            ] as $qualified) {
                if (! Schema::hasTable($qualified)) {
                    continue;
                }

                DB::table('shared_tenants.__mvp_fixture_ready')->insertOrIgnore([
                    'table_name' => $qualified,
                ]);
            }
        }
    }

    private function createPostSprintModuleTables(): void
    {
        // BC-10 (#9100) — sources d'offres d'emploi externes (agrégateurs) et
        // offres importées. Tables PUBLIQUES (préfixe explicite : le search_path
        // de la fixture pointe sur `shared_tenants`) — une offre importée
        // n'appartient à aucun tenant. Miroir de la migration
        // public/2026_11_08_000001_9100_create_job_sources_tables.
        if (! Schema::hasTable('public.job_sources')) {
            Schema::create('public.job_sources', function (Blueprint $table): void {
                $table->id();
                $table->string('provider', 40)->unique();
                $table->string('label', 120);
                $table->string('status', 20)->default('not_connected');
                $table->text('credentials_encrypted')->nullable();
                $table->jsonb('config')->nullable();
                $table->timestampTz('last_synced_at')->nullable();
                $table->string('last_error', 500)->nullable();
                $table->unsignedInteger('offers_imported')->default(0);
                $table->timestampsTz();
            });
        }

        if (! Schema::hasTable('public.external_job_offers')) {
            Schema::create('public.external_job_offers', function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('source_id');
                $table->string('external_id', 191);
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->string('company_name', 200);
                $table->string('location', 200)->nullable();
                $table->string('country', 2)->nullable();
                $table->string('remote_policy', 20)->default('onsite');
                $table->string('contract_type', 20)->default('cdi');
                $table->decimal('salary_min', 12, 2)->nullable();
                $table->decimal('salary_max', 12, 2)->nullable();
                $table->string('currency', 3)->nullable();
                $table->string('apply_url', 500);
                $table->timestampTz('published_at')->nullable();
                $table->timestampTz('expires_at')->nullable();
                $table->string('status', 20)->default('published');
                $table->jsonb('raw_payload')->nullable();
                $table->timestampsTz();

                $table->unique(['source_id', 'external_id']);
                $table->index(['status', 'published_at']);
            });
        }

        // #8729 (BC PAGES) — journal de modération APPEND-ONLY.
        // La garde #5443 exige toute migration tenant récente ici : sans cette
        // table, chaque décision de modération échoue en
        // `relation "page_moderation_audits" does not exist` (42P01).
        // Le trigger d'immuabilité n'est PAS recréé ici : il est exercé par
        // PlatformPageModerationTest sur la migration réelle. Schéma identique
        // à 2026_10_28_000200_8729_create_page_moderation_audits_table.
        if (! Schema::hasTable($this->moduleTable('page_moderation_audits'))) {
            Schema::create($this->moduleTable('page_moderation_audits'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('page_id')->index();
                $table->string('actor_id', 120);
                $table->string('actor_role', 40)->nullable();
                $table->string('action', 80);
                $table->string('reason', 80);
                $table->jsonb('before')->nullable();
                $table->jsonb('after')->nullable();
                $table->string('request_id', 80)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->index(['page_id', 'created_at'], 'page_moderation_audits_page_time_index');
                $table->index(['action', 'created_at'], 'page_moderation_audits_action_time_index');
            });
        }

        // #8728 (BC PAGES) — blocs de contenu d'une Page.
        // La garde #5443 (check-mvp-schema-parity.sh) exige que toute migration
        // tenant récente soit reflétée ici : sans cette table, tout test qui
        // touche un bloc échoue en `relation "page_blocks" does not exist`
        // (régression #5418). Schéma identique à la migration
        // 2026_10_28_000100_8728_create_page_blocks_table.
        if (! Schema::hasTable($this->moduleTable('page_blocks'))) {
            Schema::create($this->moduleTable('page_blocks'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('page_id');
                $table->string('block_uid', 64);
                $table->string('type', 80);
                $table->unsignedSmallInteger('schema_version')->default(1);
                $table->unsignedInteger('position')->default(0);
                $table->jsonb('content');
                $table->jsonb('locales')->nullable();
                $table->timestamps();

                $table->unique(['page_id', 'block_uid'], 'page_blocks_page_uid_unique');
                $table->unique(['page_id', 'position'], 'page_blocks_page_position_unique');
                $table->index('company_id', 'page_blocks_company_index');
            });
        }

        // #8609 [REST-OS-7] — mode hors ligne : la table des CONFLITS.
        // `restaurant_sync_operations` est creee dans la fixture statique, mais
        // `restaurant_sync_conflicts` avait ete oubliee lors du merge de #8609 :
        // tout test exercant la resolution de conflit echouait en 42P01.
        // Meme schema que la migration 2026_10_27_000100_8609.
        if (! Schema::hasTable($this->moduleTable('restaurant_sync_conflicts'))) {
            Schema::create($this->moduleTable('restaurant_sync_conflicts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('restaurant_sync_operation_id');
                $table->string('entity_type', 60);
                $table->string('entity_id', 100)->nullable();
                $table->string('strategy', 40);
                $table->json('local_value')->nullable();
                $table->json('server_value')->nullable();
                $table->string('local_terminal_id', 100)->nullable();
                $table->string('server_terminal_id', 100)->nullable();
                $table->string('resolution', 40)->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestampTz('resolved_at')->nullable();
                $table->text('note')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->index(['company_id', 'restaurant_sync_operation_id'], 'restaurant_sync_conflicts_operation_index');
                $table->index(['company_id', 'resolution'], 'restaurant_sync_conflicts_resolution_index');
            });
        }

        // #8750 [BOS-CHAT] — modération du chat horizontal : blocages et
        // signalements. Placées ici et non dans la fixture statique : c'est le
        // seul point d'entrée exécuté après le DROP/recréation de
        // `shared_tenants`, donc le seul où `hasTable()` voit l'état réel.
        if (! Schema::hasTable($this->moduleTable('conversation_blocks'))) {
            Schema::create($this->moduleTable('conversation_blocks'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('blocker_id');
                $table->unsignedInteger('blocked_id');
                $table->string('reason', 200)->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->unique(['company_id', 'blocker_id', 'blocked_id']);
                $table->index(['company_id', 'blocked_id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('conversation_reports'))) {
            Schema::create($this->moduleTable('conversation_reports'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('reporter_id');
                $table->unsignedBigInteger('conversation_thread_id')->nullable();
                $table->unsignedBigInteger('conversation_message_id')->nullable();
                $table->unsignedInteger('reported_employee_id')->nullable();
                $table->string('reason', 40);
                $table->string('details', 1000)->nullable();
                $table->string('status', 20)->default('open');
                $table->unsignedInteger('reviewed_by_id')->nullable();
                $table->timestampTz('reviewed_at')->nullable();
                $table->string('resolution', 500)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status']);
                $table->index(['company_id', 'conversation_thread_id']);
            });
        }

        // REST-OS-1/2 (#8603/#8604) — travaux d'impression thermique du Restaurant
        // OS : miroir de la migration tenant 2026_10_16_140001 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('restaurant_print_jobs'))) {
            Schema::create($this->moduleTable('restaurant_print_jobs'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('branch_id');
                $table->unsignedBigInteger('order_id');
                $table->string('ticket_kind', 20)->default('kitchen');
                $table->unsignedInteger('revision')->default(1);
                $table->string('status', 20)->default('pending');
                $table->unsignedInteger('attempts')->default(0);
                $table->string('printer_ref', 120)->nullable();
                $table->text('last_error')->nullable();
                $table->string('payload_hash', 64)->nullable();
                $table->timestamp('claimed_at')->nullable();
                $table->timestamp('printed_at')->nullable();
                $table->timestamp('failed_at')->nullable();

                $table->timestamps();

                $table->unique(
                    ['company_id', 'order_id', 'ticket_kind', 'revision'],
                    'restaurant_print_jobs_company_order_kind_revision_unique'
                );
                $table->index(['company_id', 'branch_id'], 'restaurant_print_jobs_company_branch_idx');
                $table->index(['company_id', 'status'], 'restaurant_print_jobs_company_status_idx');
            });
        }

        // REST-OS-3 (#8609) — registre des conflits de synchronisation hors-ligne
        // du Restaurant OS : miroir de la migration tenant
        // 2026_10_27_000100_8609_create_restaurant_offline_sync_tables (garde #5443).
        //
        // La migration a ete livree sans son miroir de fixture : tout test
        // utilisant CreatesMvpSchema aurait echoue sur "relation ... does not
        // exist", et la panne serait tombee sur l'auteur d'un fichier qu'il
        // n'avait pas modifie (regression #5418).
        if (! Schema::hasTable($this->moduleTable('restaurant_sync_conflicts'))) {
            Schema::create($this->moduleTable('restaurant_sync_conflicts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();

                $table->unsignedBigInteger('restaurant_sync_operation_id');
                $table->string('entity_type', 60);
                $table->string('entity_id', 100)->nullable();
                $table->string('strategy', 40);
                $table->json('local_value')->nullable();
                $table->json('server_value')->nullable();
                $table->string('local_terminal_id', 100)->nullable();
                $table->string('server_terminal_id', 100)->nullable();
                $table->string('resolution', 40)->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestampTz('resolved_at')->nullable();
                $table->text('note')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->index(
                    ['company_id', 'restaurant_sync_operation_id'],
                    'restaurant_sync_conflicts_operation_index'
                );
                $table->index(
                    ['company_id', 'resolution'],
                    'restaurant_sync_conflicts_resolution_index'
                );
            });
        }

        // Issue #7641 (ménage garde #5443, régression amont mergee sur main) —
        // clés API distributeur travel : miroir migration 7641.
        if (! Schema::hasTable($this->moduleTable('travel_distributor_keys'))) {
            Schema::create($this->moduleTable('travel_distributor_keys'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 120);
                $table->string('api_key_hash', 64);
                $table->json('scopes');
                $table->boolean('enabled')->default(true);
                $table->timestamp('last_used_at')->nullable();
                $table->unsignedBigInteger('usage_count')->default(0);
                $table->timestamp('rotated_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('created_by_user_id')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'api_key_hash'], 'travel_distributor_keys_company_hash_unique');
            });
        }

        // Issues #7799-#7803 — verticale Pharmacy (BC-30) : miroir des
        // migrations tenant 2026_09_22_100001..100005 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('pharmacy_products'))) {
            Schema::create($this->moduleTable('pharmacy_products'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 191);
                $table->string('dci', 191)->nullable();
                $table->string('form', 100)->nullable();
                $table->string('dosage', 100)->nullable();
                $table->string('barcode', 64)->nullable();
                $table->string('internal_code', 64)->nullable();
                $table->string('category', 30)->default('medicament');
                $table->string('unit', 30)->default('unite');
                $table->boolean('prescription_required')->default(false);
                $table->boolean('is_controlled')->default(false);
                $table->decimal('purchase_price', 12, 2)->default(0);
                $table->decimal('sale_price', 12, 2)->default(0);
                $table->decimal('tax_rate', 5, 2)->default(0);
                $table->unsignedInteger('min_stock_level')->default(0);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'barcode'], 'pharmacy_products_company_barcode_unique');
                $table->unique(['company_id', 'internal_code'], 'pharmacy_products_company_internal_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_batches'))) {
            Schema::create($this->moduleTable('pharmacy_batches'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('product_id');
                $table->string('batch_number', 64);
                $table->date('expiry_date');
                $table->integer('quantity')->default(0);
                $table->decimal('unit_cost', 12, 2)->default(0);
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'product_id', 'batch_number'], 'pharmacy_batches_company_product_batch_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_stock_movements'))) {
            Schema::create($this->moduleTable('pharmacy_stock_movements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('batch_id')->nullable();
                $table->string('type', 30);
                $table->integer('quantity_delta');
                $table->string('reason', 255)->nullable();
                $table->string('reference_type', 100)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->unsignedBigInteger('created_by_employee_id')->nullable();
                $table->timestamp('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_suppliers'))) {
            Schema::create($this->moduleTable('pharmacy_suppliers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 191);
                $table->string('type', 30)->default('wholesaler');
                $table->string('contact_name', 191)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('email', 191)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_purchase_orders'))) {
            Schema::create($this->moduleTable('pharmacy_purchase_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('supplier_id');
                $table->string('number', 20);
                $table->string('status', 30)->default('draft');
                $table->timestamp('ordered_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->string('notes', 500)->nullable();
                $table->unsignedBigInteger('created_by_employee_id')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'number'], 'pharmacy_po_company_number_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_purchase_order_lines'))) {
            Schema::create($this->moduleTable('pharmacy_purchase_order_lines'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedInteger('quantity_ordered');
                $table->unsignedInteger('quantity_received')->default(0);
                $table->decimal('unit_price', 12, 2)->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_sales'))) {
            Schema::create($this->moduleTable('pharmacy_sales'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('number', 20);
                $table->timestamp('sold_at');
                $table->string('customer_name', 191)->nullable();
                $table->unsignedBigInteger('prescription_id')->nullable();
                $table->string('payment_method', 20)->default('cash');
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('status', 20)->default('completed');
                $table->string('void_reason', 255)->nullable();
                $table->timestamp('voided_at')->nullable();
                $table->unsignedBigInteger('sold_by_employee_id')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'number'], 'pharmacy_sales_company_number_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_sale_lines'))) {
            Schema::create($this->moduleTable('pharmacy_sale_lines'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('sale_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedInteger('quantity');
                $table->decimal('unit_price', 12, 2);
                $table->decimal('tax_rate', 5, 2)->default(0);
                $table->decimal('line_total', 12, 2);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_prescribers'))) {
            Schema::create($this->moduleTable('pharmacy_prescribers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('full_name', 191);
                $table->string('registration_number', 100)->nullable();
                $table->string('specialty', 100)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('pharmacy_prescriptions'))) {
            Schema::create($this->moduleTable('pharmacy_prescriptions'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('prescriber_id');
                $table->string('patient_name', 191);
                $table->string('patient_contact', 191)->nullable();
                $table->date('prescribed_at');
                $table->string('reference', 100);
                $table->string('notes', 500)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'pharmacy_prescriptions_company_reference_unique');
            });
        }

        // Issue #7764 — crédits IA : ledger et compteurs mensuels.
        // Miroir des migrations 2026_09_19_001501/001502_7764 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('ai_credit_ledger'))) {
            Schema::create($this->moduleTable('ai_credit_ledger'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->bigInteger('delta');
                $table->string('reason', 20);
                $table->string('reference', 191)->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'created_at'], 'ai_credit_ledger_company_created_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('ai_usage_counters'))) {
            Schema::create($this->moduleTable('ai_usage_counters'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('period', 7);
                $table->unsignedBigInteger('used')->default(0);
                $table->timestamps();

                $table->unique(['company_id', 'period'], 'ai_usage_counters_company_period_unique');
            });
        }

        // HOSP-005 (#7947, BC-32) — locatif : miroir de la migration tenant
        // 2026_09_20_000017_7947 (garde de parité #5443). Sans cette fixture,
        // les tests utilisant CreatesMvpSchema échouent en CI sur
        // « relation does not exist » (régression #5418).
        if (! Schema::hasTable($this->moduleTable('hospitality_leases'))) {
            Schema::create($this->moduleTable('hospitality_leases'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('property_id');
                $table->unsignedBigInteger('unit_id');
                $table->string('tenant_name', 150);
                $table->string('contact_email', 190)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->date('starts_on');
                $table->date('ends_on')->nullable();
                $table->unsignedBigInteger('monthly_rent_minor');
                $table->string('currency', 3);
                $table->unsignedTinyInteger('billing_day')->default(1);
                $table->unsignedBigInteger('deposit_minor')->nullable();
                $table->string('status', 20)->default('active');
                $table->date('terminated_on')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedInteger('version')->default(0);
                $table->timestamps();

                $table->index(['company_id', 'property_id'], 'hospitality_leases_company_property_idx');
                $table->index(['company_id', 'unit_id'], 'hospitality_leases_company_unit_idx');
                $table->index(['company_id', 'status'], 'hospitality_leases_company_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('hospitality_rent_payments'))) {
            Schema::create($this->moduleTable('hospitality_rent_payments'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('lease_id');
                $table->unsignedBigInteger('property_id');
                $table->unsignedBigInteger('unit_id');
                $table->string('period', 7);
                $table->date('due_on');
                $table->unsignedBigInteger('amount_minor');
                $table->unsignedBigInteger('paid_amount_minor')->default(0);
                $table->string('currency', 3);
                $table->string('status', 20)->default('due');
                $table->timestamp('paid_at')->nullable();
                $table->string('payment_method', 30)->nullable();
                $table->string('reference', 60)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['lease_id', 'period'], 'hospitality_rent_payments_lease_period_unique');
                $table->index(['company_id', 'status'], 'hospitality_rent_payments_company_status_idx');
                $table->index(['company_id', 'due_on'], 'hospitality_rent_payments_company_due_idx');
                $table->index(['company_id', 'property_id'], 'hospitality_rent_payments_company_property_idx');
            });
        }

        if (DB::getDriverName() === 'pgsql') {
            $this->setPostgresSearchPath('shared_tenants,public');
        }

        // Issue #7598 (R1) — accès ressource-scopés posés par le responsable du
        // tenant. Miroir de la migration 2026_09_17_000001_7598 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('employee_resource_assignments'))) {
            Schema::create($this->moduleTable('employee_resource_assignments'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id');
                $table->string('resource_type', 40);
                $table->unsignedInteger('resource_id');
                $table->enum('access_level', ['view', 'operate', 'manage'])->default('view');
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(
                    ['employee_id', 'resource_type', 'resource_id'],
                    'employee_resource_assignments_unique'
                );
                $table->index(['company_id', 'resource_type', 'resource_id'], 'employee_resource_assignments_resource_idx');
                $table->index(['company_id', 'employee_id', 'resource_type'], 'employee_resource_assignments_employee_idx');
            });
        }

        // BC-17 RETAIL #7672 — fondations du module vendeur generique.
        // Miroir de la migration 2026_09_19_000301_7672 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('retail_categories'))) {
            Schema::create($this->moduleTable('retail_categories'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 160);
                $table->string('slug', 180);
                $table->unsignedBigInteger('parent_id')->nullable();
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'retail_categories_company_slug_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_products'))) {
            Schema::create($this->moduleTable('retail_products'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->string('name', 200);
                $table->string('slug', 220);
                $table->string('sku', 64);
                $table->string('barcode', 64)->nullable();
                $table->text('description')->nullable();
                $table->unsignedBigInteger('price_minor')->default(0);
                $table->unsignedBigInteger('cost_minor')->nullable();
                $table->char('currency', 3)->default('XOF');
                $table->string('unit', 30)->nullable();
                $table->string('status', 20)->default('draft');
                $table->boolean('online_visible')->default(false);
                $table->string('image_url', 500)->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'retail_products_company_slug_unique');
                $table->unique(['company_id', 'sku'], 'retail_products_company_sku_unique');
                $table->index(['company_id', 'status'], 'retail_products_company_status_idx');
                $table->index(['company_id', 'barcode'], 'retail_products_company_barcode_idx');
                $table->index(['company_id', 'online_visible'], 'retail_products_company_online_visible_idx');
            });
        }

        // BC-17 RETAIL #7673 — gestion de stock du module vendeur generique.
        // Miroir de la migration 2026_09_19_000302_7673 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('retail_locations'))) {
            Schema::create($this->moduleTable('retail_locations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 160);
                $table->string('code', 40);
                $table->string('type', 20)->default('store');
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'retail_locations_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_stock_levels'))) {
            Schema::create($this->moduleTable('retail_stock_levels'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3)->default(0);
                $table->unsignedBigInteger('avg_cost_minor')->nullable();
                $table->decimal('reorder_level', 12, 3)->nullable();
                $table->decimal('alert_threshold', 12, 3)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'location_id', 'product_id'], 'retail_stock_levels_company_location_product_unique');
                $table->index(['company_id', 'product_id'], 'retail_stock_levels_company_product_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_inventory_movements'))) {
            Schema::create($this->moduleTable('retail_inventory_movements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('product_id');
                $table->unsignedBigInteger('stock_level_id')->nullable();
                $table->decimal('quantity_delta', 12, 3);
                $table->string('reason_code', 30);
                $table->string('reference_type', 80)->nullable();
                $table->unsignedBigInteger('reference_id')->nullable();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'location_id', 'product_id'], 'retail_inventory_movements_company_location_product_idx');
                $table->index(['company_id', 'reference_type', 'reference_id'], 'retail_inventory_movements_company_reference_idx');
            });
        }

        // BC-17 RETAIL #9268 — transferts de stock inter-emplacements.
        // Miroir de la migration 2026_11_09_000201_9268 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('retail_stock_transfers'))) {
            Schema::create($this->moduleTable('retail_stock_transfers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('from_location_id');
                $table->unsignedBigInteger('to_location_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3);
                $table->text('note')->nullable();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'product_id'], 'retail_stock_transfers_company_product_idx');
                $table->index(['company_id', 'created_at'], 'retail_stock_transfers_company_created_idx');
            });
        }

        // BC-17 RETAIL #7674 — POS v1 du module vendeur generique.
        // Miroir de la migration 2026_09_19_000303_7674 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('retail_pos_sessions'))) {
            Schema::create($this->moduleTable('retail_pos_sessions'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->timestamp('opened_at')->useCurrent();
                $table->timestamp('closed_at')->nullable();
                $table->unsignedBigInteger('opened_by_user_id');
                $table->unsignedBigInteger('closed_by_user_id')->nullable();
                $table->unsignedBigInteger('opening_cash_minor')->default(0);
                $table->unsignedBigInteger('expected_cash_minor')->nullable();
                $table->unsignedBigInteger('counted_cash_minor')->nullable();
                $table->bigInteger('variance_minor')->nullable();
                $table->string('variance_reason', 255)->nullable();
                $table->string('status', 20)->default('open');
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->index(['company_id', 'location_id'], 'retail_pos_sessions_company_location_idx');
            });

            // Index unique PARTIEL (une seule session open par emplacement) —
            // miroir de la migration #7674, Postgres-only.
            if (DB::getDriverName() === 'pgsql') {
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS retail_pos_sessions_company_location_open_unique ON '.$this->moduleTable('retail_pos_sessions')." (company_id, location_id) WHERE status = 'open'");
            }
        }

        if (! Schema::hasTable($this->moduleTable('retail_orders'))) {
            Schema::create($this->moduleTable('retail_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('pos_session_id')->nullable();
                $table->string('reference', 40);
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('subtotal_minor')->default(0);
                $table->unsignedBigInteger('discount_minor')->default(0);
                $table->unsignedBigInteger('total_minor')->default(0);
                $table->char('currency', 3)->default('XOF');
                $table->string('source', 20)->default('pos');
                $table->text('note')->nullable();
                $table->string('idempotency_key', 64)->nullable();
                $table->string('customer_name', 160)->nullable();
                $table->string('customer_phone', 40)->nullable();
                $table->string('customer_email', 160)->nullable();
                $table->string('delivery_address', 255)->nullable();
                $table->string('delivery_city', 120)->nullable();
                $table->text('delivery_notes')->nullable();
                $table->string('fulfillment_status', 20)->nullable();
                $table->string('tracking_token', 64)->nullable();
                $table->timestamp('confirmed_at')->nullable();
                $table->timestamp('shipped_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->string('delivery_reference', 30)->nullable();
                $table->string('invoice_number', 30)->nullable();
                $table->timestamp('invoiced_at')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'retail_orders_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'retail_orders_company_idempotency_key_unique');
                $table->unique(['company_id', 'tracking_token'], 'retail_orders_company_tracking_token_unique');
                $table->index(['company_id', 'location_id', 'status'], 'retail_orders_company_location_status_idx');
                $table->index(['company_id', 'fulfillment_status'], 'retail_orders_company_fulfillment_status_idx');
            });

            if (DB::getDriverName() === 'pgsql') {
                DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS retail_orders_company_invoice_number_unique ON '.$this->moduleTable('retail_orders').' (company_id, invoice_number) WHERE invoice_number IS NOT NULL');
            }
        }

        if (! Schema::hasTable($this->moduleTable('retail_order_items'))) {
            Schema::create($this->moduleTable('retail_order_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('product_id');
                $table->string('product_name', 200);
                $table->decimal('quantity', 12, 3);
                $table->unsignedBigInteger('unit_price_minor');
                $table->unsignedBigInteger('line_total_minor');
                $table->unsignedSmallInteger('line_index')->default(0);
                $table->timestamps();

                $table->unique(['company_id', 'order_id', 'product_id', 'line_index'], 'retail_order_items_company_order_product_line_unique');
                $table->index(['company_id', 'order_id'], 'retail_order_items_company_order_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_order_payments'))) {
            Schema::create($this->moduleTable('retail_order_payments'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('pos_session_id')->nullable();
                $table->string('method', 20);
                $table->unsignedBigInteger('amount_minor');
                $table->char('currency', 3)->default('XOF');
                $table->string('status', 20)->default('captured');
                $table->timestamp('paid_at')->nullable();
                $table->string('reference', 120)->nullable();
                $table->string('idempotency_key', 64)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'idempotency_key'], 'retail_order_payments_company_idempotency_key_unique');
                $table->index(['company_id', 'order_id'], 'retail_order_payments_company_order_idx');
            });
        }

        // BC-17 RETAIL #9208 — remboursements POS (total ou partiel, motif
        // obligatoire). Miroir de la migration 2026_11_08_000901_9208.
        if (! Schema::hasTable($this->moduleTable('retail_pos_refunds'))) {
            Schema::create($this->moduleTable('retail_pos_refunds'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('pos_session_id')->nullable();
                $table->string('method', 20);
                $table->unsignedBigInteger('amount_minor');
                $table->char('currency', 3)->default('XOF');
                $table->string('reason', 255);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamp('refunded_at')->nullable();
                $table->string('idempotency_key', 64)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'idempotency_key'], 'retail_pos_refunds_company_idempotency_key_unique');
                $table->index(['company_id', 'order_id'], 'retail_pos_refunds_company_order_idx');
                $table->index(['company_id', 'pos_session_id'], 'retail_pos_refunds_company_session_idx');
            });
        }

        // BC-17 RETAIL #9212 — mouvements de tiroir-caisse (in|out|drop).
        // Miroir de la migration 2026_11_08_000901_9208.
        if (! Schema::hasTable($this->moduleTable('retail_cash_movements'))) {
            Schema::create($this->moduleTable('retail_cash_movements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('pos_session_id');
                $table->string('type', 10);
                $table->unsignedBigInteger('amount_minor');
                $table->string('reason', 255);
                $table->unsignedBigInteger('user_id')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'pos_session_id'], 'retail_cash_movements_company_session_idx');
            });
        }

        // BC-17 RETAIL #7812 — intents de paiement en ligne du checkout
        // marketplace. Miroir de la migration 2026_09_19_000501_7812 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('retail_online_payment_intents'))) {
            Schema::create($this->moduleTable('retail_online_payment_intents'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('order_id');
                $table->string('intent_reference', 64);
                $table->string('provider', 40);
                $table->unsignedBigInteger('amount_minor');
                $table->char('currency', 3)->default('DZD');
                $table->string('status', 20)->default('pending');
                $table->text('checkout_url')->nullable();
                $table->json('provider_payload')->nullable();
                $table->string('idempotency_key', 80)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'order_id'], 'retail_payment_intents_company_order_idx');
                $table->index(['company_id', 'status'], 'retail_payment_intents_company_status_idx');
            });

            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS retail_payment_intents_company_reference_unique ON '.$this->moduleTable('retail_online_payment_intents').' (company_id, intent_reference)');
            DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS retail_payment_intents_company_idempotency_unique ON '.$this->moduleTable('retail_online_payment_intents').' (company_id, idempotency_key)');
            DB::statement('CREATE INDEX IF NOT EXISTS retail_payment_intents_status_created_idx ON '.$this->moduleTable('retail_online_payment_intents').' (status, created_at)');
        }

        // BC-17 RETAIL #7807 — reglages boutique en ligne Leopardo Marche.
        // Miroir de la migration 2026_09_19_000401_7807 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('retail_online_settings'))) {
            Schema::create($this->moduleTable('retail_online_settings'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->boolean('enabled')->default(false);
                $table->string('shop_name', 160);
                $table->text('shop_description')->nullable();
                $table->string('city', 120)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->string('contact_email', 160)->nullable();
                $table->char('currency', 3)->default('DZD');
                $table->unsignedInteger('version')->default(1);
                $table->timestamps();

                $table->unique(['company_id'], 'retail_online_settings_company_unique');
                $table->index(['enabled'], 'retail_online_settings_enabled_idx');
            });
        }

        // BC-41 PHARMACY #9592 — opt-in de publication de l'officine sur la
        // vitrine publique. Miroir de la migration 2026_11_18_000001_9592
        // (garde #5443). Sans cette fixture, tout test utilisant
        // CreatesMvpSchema échoue en « relation does not exist » (#5418).
        if (! Schema::hasTable($this->moduleTable('pharmacy_public_profiles'))) {
            Schema::create($this->moduleTable('pharmacy_public_profiles'), function (Blueprint $table): void {
                $table->id();
                $table->string('company_id')->unique();
                $table->boolean('enabled')->default(false);
                $table->string('public_slug')->nullable();
                $table->string('public_name')->nullable();
                $table->string('public_city')->nullable();
                $table->text('public_description')->nullable();
                $table->string('public_phone')->nullable();
                $table->boolean('on_duty')->default(false);
                $table->jsonb('services')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->timestampsTz();

                $table->index(['enabled', 'public_slug'], 'pharmacy_public_profiles_enabled_slug_idx');
            });
        }

        // BC-17 RETAIL #7812 — intents de paiement en ligne du checkout
        // marketplace. Miroir de la migration 2026_09_19_000501_7812
        // (parité garde #5443, gap constaté en passant sur #7909).
        if (! Schema::hasTable($this->moduleTable('retail_online_payment_intents'))) {
            Schema::create($this->moduleTable('retail_online_payment_intents'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('order_id');
                $table->string('intent_reference', 64);
                $table->string('provider', 40);
                $table->unsignedBigInteger('amount_minor');
                $table->char('currency', 3)->default('DZD');
                $table->string('status', 20)->default('pending');
                $table->text('checkout_url')->nullable();
                $table->json('provider_payload')->nullable();
                $table->string('idempotency_key', 80)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'order_id'], 'retail_payment_intents_company_order_idx');
                $table->index(['company_id', 'status'], 'retail_payment_intents_company_status_idx');
                $table->unique(['company_id', 'intent_reference'], 'retail_payment_intents_company_reference_unique');
            });
        }

        // Issue #7761 — grants de modules composables par collaborateur.
        // Miroir de la migration 2026_09_19_001401_7761 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('employee_module_grants'))) {
            Schema::create($this->moduleTable('employee_module_grants'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id');
                $table->string('module_key', 40);
                $table->unsignedInteger('granted_by_employee_id')->nullable();
                $table->timestamps();

                $table->unique(
                    ['company_id', 'employee_id', 'module_key'],
                    'employee_module_grants_unique'
                );
                $table->index(['company_id', 'module_key'], 'employee_module_grants_module_idx');
            });
        }

        // Issue #9095 (IAM-L5) — rôles personnalisés de tenant.
        // Miroir de la migration 2026_11_07_000500_9095 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('role_assignments'))) {
            Schema::create($this->moduleTable('role_assignments'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 80);
                $table->jsonb('permissions');
                $table->string('vertical', 40)->nullable();
                $table->unsignedInteger('created_by_employee_id')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'name'], 'role_assignments_company_name_unique');
                $table->index(['company_id', 'revoked_at'], 'role_assignments_company_active_idx');
            });
        }

        // Issue #9095 (IAM-L5) — ATTRIBUTION d'un rôle personnalisé à un
        // collaborateur. Miroir de la migration 2026_11_17_000600_9095 : ce qui
        // rend `holder_count` réel (écran #9518).
        if (! Schema::hasTable($this->moduleTable('employee_role_assignments'))) {
            Schema::create($this->moduleTable('employee_role_assignments'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id');
                $table->unsignedBigInteger('role_assignment_id');
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedInteger('assigned_by_employee_id')->nullable();
                $table->timestamps();

                $table->index(
                    ['company_id', 'employee_id', 'revoked_at'],
                    'employee_role_assignments_employee_active_idx'
                );
                $table->index(
                    ['role_assignment_id', 'revoked_at'],
                    'employee_role_assignments_role_active_idx'
                );
            });
        }

        if (! Schema::hasTable($this->moduleTable('catalog_inquiries'))) {
            Schema::create($this->moduleTable('catalog_inquiries'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->string('product_slug', 160);
                $table->string('product_name', 150);
                $table->unsignedBigInteger('quantity')->nullable();
                $table->string('company_name', 150);
                $table->string('email', 255);
                $table->text('message')->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 20)->default('new');
                $table->timestamp('consent_at')->nullable();
                $table->date('retention_until')->nullable();
                $table->string('ip_hash', 64)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status'], 'catalog_inquiries_company_status_idx');
                $table->index(['company_id', 'created_at'], 'catalog_inquiries_company_created_idx');
                $table->index(['product_slug'], 'catalog_inquiries_product_slug_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('subscriptions'))) {
            Schema::create($this->moduleTable('subscriptions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->string('plan', 50)->default('trial');
                $table->string('status', 20)->default('trial');
                $table->timestampTz('trial_ends_at')->nullable();
                $table->timestampTz('current_period_start')->nullable();
                $table->timestampTz('current_period_end')->nullable();
                $table->timestampTz('cancelled_at')->nullable();
                $table->text('cancel_reason')->nullable();
                $table->string('payment_method', 30)->default('manual');
                $table->string('stripe_subscription_id', 100)->nullable();
                $table->string('chargily_subscription_id', 100)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('invoices'))) {
            Schema::create($this->moduleTable('invoices'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('subscription_id')->nullable();
                $table->string('number', 30)->unique();
                // Issue #6549 — periode de facturation (AAAA-MM). Ajoutee par la
                // migration `2026_08_31_000001_6549_add_period_to_invoices` ; la
                // fixture MVP doit la porter aussi, sinon toute classe qui
                // s'appuie sur ce schema (et non sur les migrations tenant)
                // casse en 42703 des qu'elle ecrit une facture — c'etait le cas
                // de QueuedListenersTest.
                $table->string('period', 7)->nullable();
                $table->decimal('amount', 12, 2);
                $table->string('currency', 3)->default('DZD');
                $table->decimal('tax_amount', 12, 2)->default(0);
                $table->decimal('total', 12, 2);
                $table->string('status', 20)->default('draft');
                $table->date('due_date');
                $table->timestampTz('paid_at')->nullable();
                $table->string('payment_method', 30)->nullable();
                $table->string('stripe_invoice_id', 100)->nullable();
                $table->string('pdf_path', 500)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('payments'))) {
            Schema::create($this->moduleTable('payments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->unsignedBigInteger('invoice_id');
                $table->uuid('company_id')->index();
                $table->decimal('amount', 12, 2);
                $table->string('currency', 3)->default('DZD');
                $table->string('method', 30)->default('manual');
                $table->string('provider_reference', 200)->nullable();
                $table->string('status', 20)->default('pending');
                $table->timestampTz('paid_at')->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('ai_conversations'))) {
            Schema::create($this->moduleTable('ai_conversations'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedInteger('user_id');
                $table->string('title', 200)->default('Nouvelle conversation');
                $table->json('messages')->nullable();
                $table->json('context')->nullable();
                $table->unsignedInteger('token_count')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('ai_audit_logs'))) {
            Schema::create($this->moduleTable('ai_audit_logs'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('conversation_id')->nullable();
                $table->text('prompt');
                $table->text('response');
                $table->json('tools_called')->nullable();
                $table->string('provider', 50);
                $table->string('model', 100)->nullable();
                $table->unsignedInteger('input_tokens')->default(0);
                $table->unsignedInteger('output_tokens')->default(0);
                $table->unsignedInteger('cost_cents')->default(0);
                $table->unsignedInteger('duration_ms')->default(0);
                $table->text('error')->nullable();
                // BC-23-D10 (#6238) : workflow d'origine (null = chat direct).
                $table->string('workflow', 100)->nullable()->index();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('employee_documents'))) {
            Schema::create($this->moduleTable('employee_documents'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->index();
                $table->string('type', 40);
                $table->string('status', 20)->default('received');
                $table->date('document_date')->nullable();
                $table->string('reference', 100)->nullable();
                $table->text('url')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedInteger('uploaded_by')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'employee_id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('ai_tool_registry'))) {
            Schema::create($this->moduleTable('ai_tool_registry'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->string('name', 100)->unique();
                $table->text('description');
                $table->json('parameters')->nullable();
                $table->json('required_permissions')->nullable();
                $table->string('required_role', 20)->default('employee');
                $table->string('module', 50)->default('rh');
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        // BC-23-D07 (#6239) : exports asynchrones de conversations IA + DLQ.
        if (! Schema::hasTable($this->moduleTable('ai_exports'))) {
            Schema::create($this->moduleTable('ai_exports'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('conversation_id');
                $table->string('format', 20)->default('json');
                $table->string('dedup_key', 191)->unique();
                $table->string('status', 20)->default('pending');
                $table->text('file_path')->nullable();
                $table->text('error_message')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('ai_dead_letter_queue'))) {
            Schema::create($this->moduleTable('ai_dead_letter_queue'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->string('job_class', 191);
                $table->unsignedBigInteger('job_id')->nullable();
                $table->string('dedup_key', 191)->nullable()->unique();
                $table->json('payload')->nullable();
                $table->text('error');
                $table->unsignedInteger('attempts')->default(0);
                $table->string('status', 20)->default('open');
                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('resolved_at')->nullable();
            });
        }

        // A5 (#6852) — journal d'exécution des outils IA (chaîne
        // conversation → action → effet rejouable, marqueur « via assistant »).
        if (! Schema::hasTable($this->moduleTable('ai_tool_executions'))) {
            Schema::create($this->moduleTable('ai_tool_executions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedInteger('user_id');
                $table->unsignedBigInteger('conversation_id')->nullable();
                $table->string('pending_action_id', 64)->nullable();
                $table->string('tool_name', 100);
                $table->json('tool_input')->nullable();
                $table->string('stage', 30)->default('executed');
                $table->boolean('success')->default(true);
                $table->text('result_summary')->nullable();
                $table->text('error')->nullable();
                $table->string('source', 20)->default('assistant');
                $table->timestampTz('created_at')->useCurrent();

                $table->index(['company_id', 'created_at']);
                $table->index(['conversation_id']);
                $table->index(['pending_action_id']);
            });
        }

        // BOS-032 (#8222) — idempotence métier des write-tools IA (miroir de
        // la migration tenant 2026_09_29_000001_8222 ; sans FK en fixture,
        // comme ai_tool_executions).
        if (! Schema::hasTable($this->moduleTable('ai_write_idempotency'))) {
            Schema::create($this->moduleTable('ai_write_idempotency'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->string('tool', 100);
                $table->char('idempotency_key', 64);
                $table->char('arguments_hash', 64);
                $table->string('pending_action_id', 64)->nullable()->index();
                $table->unsignedBigInteger('conversation_id')->nullable()->index();
                $table->json('result');
                $table->timestampTz('expires_at')->index();
                $table->timestampTz('created_at')->useCurrent();

                $table->unique(['company_id', 'idempotency_key']);
            });
        }

        // BOS-032 (#8222) — backend DB du PendingActionStore (driver cache non
        // partagé → une action en attente ne disparaît plus selon le worker).
        if (! Schema::hasTable($this->moduleTable('ai_pending_actions'))) {
            Schema::create($this->moduleTable('ai_pending_actions'), function (Blueprint $table): void {
                $table->string('id', 64)->primary();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('user_id');
                $table->string('tool', 100);
                $table->json('arguments');
                $table->unsignedBigInteger('conversation_id')->nullable();
                $table->timestampTz('expires_at')->index();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('client_events'))) {
            Schema::create($this->moduleTable('client_events'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->nullable()->index();
                $table->string('event_name', 80);
                $table->string('surface', 40)->default('web');
                $table->string('session_id', 120)->nullable();
                $table->unsignedInteger('duration_ms')->nullable();
                $table->json('properties')->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 255)->nullable();
                $table->timestampTz('occurred_at')->useCurrent();
                $table->timestamps();
                $table->index(['company_id', 'event_name', 'occurred_at']);
            });
        }

        if (! Schema::hasTable($this->tenantTable('crm_imports'))) {
            Schema::create($this->tenantTable('crm_imports'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->string('entity_type', 20);
                $table->string('filename', 255);
                $table->string('status', 20)->default('previewed');
                $table->unsignedInteger('total_rows')->default(0);
                $table->unsignedInteger('valid_rows')->default(0);
                $table->unsignedInteger('error_rows')->default(0);
                $table->jsonb('columns')->nullable();
                $table->jsonb('preview_data')->nullable();
                $table->jsonb('errors')->nullable();
                $table->jsonb('raw_rows')->nullable();
                $table->jsonb('result')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedInteger('committed_by')->nullable();
                $table->unsignedInteger('cancelled_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->tenantTable('crm_outbox_events'))) {
            Schema::create($this->tenantTable('crm_outbox_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('event_type', 80);
                $table->string('aggregate_type', 120)->nullable();
                $table->string('aggregate_id', 120)->nullable();
                $table->jsonb('payload');
                $table->string('status', 20)->default('pending');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestampTz('available_at')->useCurrent();
                $table->text('last_error')->nullable();
                $table->timestampTz('processed_at')->nullable();
                $table->string('idempotency_key', 255);
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();
                $table->unique(['company_id', 'idempotency_key'], 'crm_outbox_company_key_unique');
                $table->index(['company_id', 'status', 'available_at'], 'crm_outbox_company_status_due_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('notification_preferences'))) {
            Schema::create($this->moduleTable('notification_preferences'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->unique();
                $table->boolean('app_enabled')->default(true);
                $table->boolean('email_enabled')->default(true);
                $table->boolean('push_enabled')->default(true);
                $table->boolean('sms_enabled')->default(false);
                $table->boolean('whatsapp_enabled')->default(false);
                $table->boolean('whatsapp_consent_given')->default(false);
                $table->timestampTz('whatsapp_consent_at')->nullable();
                $table->char('locale', 2)->nullable();
                $table->string('timezone', 64)->nullable();
                $table->json('categories')->nullable();
                $table->json('quiet_hours')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('communication_events'))) {
            Schema::create($this->moduleTable('communication_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->nullable()->index();
                $table->unsignedInteger('notification_id')->nullable()->index();
                $table->string('event_name', 80);
                $table->string('channel', 40)->default('app');
                $table->string('status', 40)->default('recorded');
                $table->string('provider', 80)->nullable();
                $table->string('template_key', 120)->nullable();
                $table->json('metadata')->nullable();
                $table->text('error_message')->nullable();
                $table->timestampTz('occurred_at')->useCurrent();
                $table->timestamps();
            });
        }

        // R2 Communication (#7687) — parité fixture ↔ migration tenant
        // 2026_09_19_000001 (garde #5443). FKs volontairement omises : la
        // fixture ne crée pas communication_integrations (couverte par
        // RefreshTenantDatabase dans les tests Communication).
        if (! Schema::hasTable($this->moduleTable('communication_threads'))) {
            Schema::create($this->moduleTable('communication_threads'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('integration_id');
                $table->string('gmail_thread_id', 32);
                $table->string('subject', 998)->nullable();
                $table->string('snippet', 500)->nullable();
                $table->unsignedInteger('message_count')->default(0);
                $table->timestamp('last_message_at')->nullable()->index();
                $table->timestamps();
                $table->unique(['company_id', 'integration_id', 'gmail_thread_id'], 'communication_threads_unique');
            });
        }

        // R3 Communication (#7688) — parité fixture ↔ migrations tenant
        // 2026_09_20_000002/000003 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('communication_categories'))) {
            Schema::create($this->moduleTable('communication_categories'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->string('key', 64);
                $table->string('label', 128)->nullable();
                $table->boolean('is_system')->default(false);
                $table->boolean('active')->default(true);
                $table->timestamps();
                $table->unique(['company_id', 'key'], 'communication_categories_company_key_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('communication_contact_proposals'))) {
            Schema::create($this->moduleTable('communication_contact_proposals'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('integration_id');
                $table->string('email', 320);
                $table->string('suggested_name', 128)->nullable();
                $table->string('status', 16)->default('proposed')->index();
                $table->unsignedInteger('message_count')->default(1);
                $table->unsignedBigInteger('crm_contact_id')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->unsignedInteger('decided_by')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'integration_id', 'email'], 'communication_contact_proposals_unique');
            });
        }

        // R4 Communication (#7689) — parité fixture ↔ migration tenant
        // 2026_09_21_000001 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('communication_follow_up_rules'))) {
            Schema::create($this->moduleTable('communication_follow_up_rules'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('integration_id')->index();
                $table->string('name', 128);
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('communication_follow_up_steps'))) {
            Schema::create($this->moduleTable('communication_follow_up_steps'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('rule_id')->index();
                $table->unsignedSmallInteger('position');
                $table->unsignedSmallInteger('delay_days');
                $table->string('template_key', 64)->default('communication_follow_up');
                $table->timestamps();
                $table->unique(['rule_id', 'position'], 'communication_follow_up_steps_rule_position_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('communication_follow_ups'))) {
            Schema::create($this->moduleTable('communication_follow_ups'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('rule_id')->index();
                $table->uuid('integration_id')->index();
                $table->uuid('thread_id')->index();
                $table->uuid('message_id')->nullable();
                $table->unsignedSmallInteger('step_position');
                $table->string('contact_email');
                $table->timestamp('scheduled_for')->index();
                $table->string('status', 20)->default('pending')->index();
                $table->string('skip_reason', 64)->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->string('sent_gmail_message_id')->nullable();
                $table->timestamps();
                $table->unique(['rule_id', 'thread_id', 'step_position'], 'communication_follow_ups_rule_thread_step_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('communication_follow_up_opt_outs'))) {
            Schema::create($this->moduleTable('communication_follow_up_opt_outs'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->string('email');
                $table->string('source', 20)->default('manual');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'email'], 'communication_follow_up_opt_outs_company_email_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('communication_follow_up_logs'))) {
            Schema::create($this->moduleTable('communication_follow_up_logs'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('follow_up_id')->nullable()->index();
                $table->uuid('integration_id')->index();
                $table->uuid('thread_id')->nullable();
                $table->unsignedSmallInteger('step_position')->nullable();
                $table->string('contact_email')->nullable();
                $table->string('action', 20)->index();
                $table->string('reason', 64)->nullable();
                $table->timestamps();
            });
        }

        // R5 Communication (#7690) — parité fixture ↔ migration tenant
        // 2026_09_22_000001 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('communication_reply_policies'))) {
            Schema::create($this->moduleTable('communication_reply_policies'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('integration_id')->index();
                $table->string('category_key', 64);
                $table->string('policy', 10)->default('off');
                $table->timestamps();
                $table->unique(['company_id', 'integration_id', 'category_key'], 'communication_reply_policies_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('communication_pending_replies'))) {
            Schema::create($this->moduleTable('communication_pending_replies'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('integration_id')->index();
                $table->uuid('thread_id')->index();
                $table->uuid('message_id');
                $table->string('category_key', 64);
                $table->string('mode', 10);
                $table->string('to_email');
                $table->string('subject', 998)->nullable();
                $table->text('body')->nullable();
                $table->string('ai_language', 8)->nullable();
                $table->unsignedSmallInteger('ai_confidence')->nullable();
                $table->string('status', 20)->default('pending')->index();
                $table->string('skip_reason', 64)->nullable();
                $table->timestamp('edited_at')->nullable();
                $table->unsignedBigInteger('decided_by')->nullable();
                $table->timestamp('decided_at')->nullable();
                $table->string('gmail_draft_id')->nullable();
                $table->string('sent_gmail_message_id')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'message_id', 'mode'], 'communication_pending_replies_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('export_history'))) {
            Schema::create($this->moduleTable('export_history'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->nullable();
                $table->string('type', 100);
                $table->string('format', 10)->nullable();
                $table->unsignedInteger('record_count')->nullable();
                $table->string('filename', 255)->nullable();
                $table->string('ip_address', 45)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->index(['company_id', 'created_at']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('company_announcements'))) {
            Schema::create($this->moduleTable('company_announcements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('created_by');
                $table->string('title', 200);
                $table->text('body');
                $table->string('priority', 20)->default('normal');
                $table->string('audience_type', 20)->default('company');
                $table->unsignedInteger('audience_department_id')->nullable();
                $table->unsignedInteger('audience_employee_id')->nullable();
                $table->string('status', 20)->default('published');
                $table->timestampTz('published_at')->nullable();
                $table->timestampTz('scheduled_at')->nullable();
                $table->timestampTz('expires_at')->nullable();
                $table->timestampTz('cancelled_at')->nullable();
                $table->unsignedInteger('cancelled_by')->nullable();
                $table->unsignedInteger('recipients_count')->default(0);
                $table->timestamps();

                $table->index(['company_id', 'published_at']);
                $table->index(['company_id', 'audience_type']);
                $table->index(['company_id', 'status']);
                $table->index(['status', 'scheduled_at']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('conversation_threads'))) {
            Schema::create($this->moduleTable('conversation_threads'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->index();
                $table->unsignedInteger('manager_id')->nullable()->index();
                $table->string('subject_type', 40)->nullable();
                $table->unsignedBigInteger('subject_id')->nullable();
                $table->string('title', 200);
                $table->string('status', 20)->default('open')->index();
                // #8746 [BOS-CHAT] — cf. migration
                // 2026_10_19_000926_8746_create_conversation_participants_table.
                $table->string('kind', 20)->default('direct');
                $table->unsignedInteger('created_by')->nullable();
                $table->unsignedBigInteger('last_message_id')->nullable();
                // #8747 [BOS-CHAT] — compteur atomique de `seq` par fil.
                $table->unsignedBigInteger('last_message_seq')->default(0);
                $table->timestampTz('last_message_at')->nullable();
                $table->timestampTz('employee_last_read_at')->nullable();
                $table->timestampTz('manager_last_read_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'employee_id']);
                $table->index(['company_id', 'manager_id']);
                $table->index(['subject_type', 'subject_id']);
                $table->index(['company_id', 'kind']);
            });
        }

        // #8746 [BOS-CHAT] — participants d'un fil `group`.
        if (! Schema::hasTable($this->moduleTable('conversation_participants'))) {
            Schema::create($this->moduleTable('conversation_participants'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('conversation_thread_id');
                $table->unsignedInteger('employee_id');
                $table->string('role', 20)->default('member');
                $table->unsignedBigInteger('last_read_message_id')->nullable();
                $table->timestampTz('joined_at')->useCurrent();
                $table->timestamps();

                $table->unique(['conversation_thread_id', 'employee_id']);
                $table->index(['company_id', 'employee_id']);
                $table->index(['company_id', 'conversation_thread_id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('conversation_messages'))) {
            Schema::create($this->moduleTable('conversation_messages'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('conversation_thread_id')->index();
                $table->unsignedInteger('author_id');
                $table->text('body');
                $table->string('attachment_path', 255)->nullable();
                $table->string('attachment_original_name', 255)->nullable();
                $table->string('attachment_mime_type', 100)->nullable();
                $table->unsignedInteger('attachment_size')->nullable();
                // #8748 [BOS-CHAT] — disque réel de la pièce jointe.
                $table->string('attachment_disk', 32)->nullable();
                // #8747 [BOS-CHAT] — ordre total, anti-doublon, réponse,
                // édition et suppression logique.
                $table->unsignedBigInteger('seq')->nullable();
                $table->string('client_message_id', 64)->nullable();
                $table->unsignedBigInteger('reply_to_message_id')->nullable();
                $table->timestampTz('edited_at')->nullable();
                $table->timestampTz('deleted_at')->nullable();
                $table->unsignedInteger('deleted_by_id')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->index(['conversation_thread_id', 'created_at']);
                $table->index(['conversation_thread_id', 'seq']);
                $table->index(['conversation_thread_id', 'deleted_at']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('webhook_endpoints'))) {
            Schema::create($this->moduleTable('webhook_endpoints'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('url', 500);
                $table->json('events');
                $table->text('secret');
                $table->boolean('active')->default(true);
                $table->unsignedInteger('failure_count')->default(0);
                $table->timestampTz('last_triggered_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('webhook_deliveries'))) {
            Schema::create($this->moduleTable('webhook_deliveries'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('webhook_endpoint_id');
                $table->string('event', 100);
                $table->json('payload');
                $table->unsignedSmallInteger('response_code')->nullable();
                $table->text('response_body')->nullable();
                $table->unsignedInteger('duration_ms')->nullable();
                $table->timestampTz('delivered_at')->useCurrent();
                // PA2-API-006: dead-letter marker, see
                // database/migrations/tenant/2026_07_23_000002_add_dead_letter_to_webhook_deliveries.php
                $table->timestampTz('dead_lettered_at')->nullable();
            });
        }

        if (! Schema::hasTable($this->moduleTable('payroll_runs'))) {
            Schema::create($this->moduleTable('payroll_runs'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->date('period_start');
                $table->date('period_end');
                $table->char('country_code', 2);
                $table->string('status', 20)->default('draft');
                // Issue #2221 : règles effectives persistées sur le run (migration 000009)
                $table->string('rules_version', 32)->nullable();
                $table->date('rules_period')->nullable();
                $table->string('rules_identifier', 150)->nullable();
                $table->decimal('total_gross', 12, 2)->default(0);
                $table->decimal('total_deductions', 12, 2)->default(0);
                $table->decimal('total_net', 12, 2)->default(0);
                $table->decimal('total_employer_cost', 12, 2)->default(0);
                $table->unsignedInteger('employee_count')->default(0);
                $table->timestampTz('calculated_at')->nullable();
                $table->unsignedInteger('validated_by')->nullable();
                $table->timestampTz('validated_at')->nullable();
                $table->timestampTz('paid_at')->nullable();
                $table->unsignedInteger('locked_by')->nullable();
                $table->timestampTz('locked_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('salary_structures'))) {
            Schema::create($this->moduleTable('salary_structures'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 150);
                $table->string('code', 50);
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasColumn($this->moduleTable('employees'), 'salary_structure_id')) {
            Schema::table($this->moduleTable('employees'), function (Blueprint $table): void {
                $table->unsignedBigInteger('salary_structure_id')->nullable();
            });
        }

        if (! Schema::hasTable($this->moduleTable('contracts'))) {
            Schema::create($this->moduleTable('contracts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->index();
                $table->string('contract_type', 30)->default('cdi');
                $table->string('reference', 50)->nullable();
                $table->string('status', 20)->default('active');
                $table->string('job_title', 150)->nullable();
                $table->unsignedInteger('department_id')->nullable();
                $table->unsignedInteger('position_id')->nullable();
                $table->decimal('base_salary', 12, 2)->default(0);
                $table->string('currency', 3)->default('DZD');
                $table->string('salary_frequency', 20)->default('monthly');
                $table->decimal('work_hours_per_week', 5, 2)->default(40);
                $table->date('start_date')->nullable();
                $table->date('end_date')->nullable();
                $table->date('probation_end_date')->nullable();
                $table->date('trial_end_date')->nullable();
                $table->json('benefits')->nullable();
                $table->json('clauses')->nullable();
                $table->timestampTz('signed_at')->nullable();
                $table->string('signed_document_path', 500)->nullable();
                $table->text('termination_reason')->nullable();
                $table->timestampTz('terminated_at')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('contract_amendments'))) {
            Schema::create($this->moduleTable('contract_amendments'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('contract_id')->index();
                $table->uuid('company_id')->index();
                $table->string('amendment_type', 40)->default('other');
                $table->json('changes');
                $table->date('effective_date');
                $table->text('reason')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->string('document_path', 500)->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('privacy_requests'))) {
            Schema::create($this->moduleTable('privacy_requests'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->index();
                $table->string('type', 40)->index();
                $table->string('status', 30)->default('received')->index();
                $table->json('requested_payload')->nullable();
                $table->timestampTz('processed_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'type', 'status']);
                $table->index(['employee_id', 'type']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('pay_slips'))) {
            Schema::create($this->moduleTable('pay_slips'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('payroll_run_id');
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id');
                $table->unsignedBigInteger('contract_id')->nullable();
                $table->date('period_start');
                $table->date('period_end');
                $table->decimal('gross_salary', 12, 2)->default(0);
                $table->decimal('total_deductions', 12, 2)->default(0);
                $table->decimal('net_salary', 12, 2)->default(0);
                $table->decimal('employer_contributions', 12, 2)->default(0);
                $table->decimal('total_cost', 12, 2)->default(0);
                $table->decimal('working_days', 5, 2)->default(0);
                $table->decimal('actual_days_worked', 5, 2)->default(0);
                $table->decimal('overtime_hours', 6, 2)->default(0);
                // #7934 — la fixture omettait les saisies de conges ajoutees
                // par 2026_08_23_000006 alors que le modele les declare dans
                // $fillable : tout test qui les ecrivait echouait en 42703, et
                // silencieusement la fixture ne refletait pas la production.
                $table->decimal('paid_leave_days', 6, 2)->default(0);
                $table->decimal('unpaid_leave_days', 6, 2)->default(0);
                $table->decimal('public_holiday_days', 6, 2)->default(0);
                $table->string('status', 20)->default('draft');
                $table->string('pdf_path', 500)->nullable();
                $table->timestampTz('sent_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_documents'))) {
            Schema::create($this->moduleTable('payment_documents'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->nullable()->index();
                $table->unsignedBigInteger('payroll_run_id')->nullable()->index();
                $table->unsignedBigInteger('pay_slip_id')->nullable()->index();
                $table->unsignedInteger('salary_advance_id')->nullable()->index();
                $table->string('document_type', 40)->index();
                $table->string('status', 20)->default('pending')->index();
                $table->string('disk', 40)->default('local');
                $table->string('path', 500)->nullable();
                $table->string('filename', 255)->nullable();
                $table->string('mime_type', 80)->default('application/pdf');
                $table->unsignedBigInteger('size_bytes')->nullable();
                $table->text('error_message')->nullable();
                $table->text('metadata')->nullable();
                $table->unsignedInteger('requested_by')->nullable()->index();
                $table->timestampTz('generated_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'document_type', 'status']);
                $table->index(['employee_id', 'document_type', 'created_at']);
            });
        }

        // PA2-PAY-014: bank export status now supports the async
        // pending -> generating -> generated/failed lifecycle (previously
        // only generated/sent/confirmed), file_path is nullable while no
        // file has been produced yet, and error_message records job
        // failures (see 2026_07_25_000002_make_bank_exports_generation_async.php).
        if (! Schema::hasTable($this->moduleTable('bank_exports'))) {
            Schema::create($this->moduleTable('bank_exports'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('payroll_run_id');
                $table->uuid('company_id')->nullable()->index();
                $table->string('format', 20)->default('csv_generic');
                $table->string('file_path', 500)->nullable();
                $table->decimal('total_amount', 16, 2)->default(0);
                $table->unsignedInteger('transfer_count')->default(0);
                $table->string('status', 20)->default('pending');
                $table->text('error_message')->nullable();
                $table->timestampTz('generated_at')->nullable();
                $table->timestampTz('sent_at')->nullable();
                $table->timestampsTz();
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_batches'))) {
            Schema::create($this->moduleTable('payment_batches'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('payroll_run_id')->nullable()->index();
                $table->date('period_start')->nullable();
                $table->date('period_end')->nullable();
                $table->string('status', 30)->default('draft')->index();
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->char('currency', 3)->default('DZD');
                $table->unsignedInteger('items_count')->default(0);
                $table->unsignedInteger('created_by')->nullable()->index();
                $table->unsignedInteger('marked_paid_by')->nullable()->index();
                $table->timestampTz('marked_paid_at')->nullable();
                $table->timestampTz('confirmed_at')->nullable();
                $table->text('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_items'))) {
            Schema::create($this->moduleTable('payment_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('payment_batch_id')->index();
                $table->unsignedInteger('employee_id')->index();
                $table->unsignedBigInteger('pay_slip_id')->nullable()->index();
                $table->unsignedInteger('salary_advance_id')->nullable()->index();
                $table->decimal('amount', 12, 2)->default(0);
                $table->char('currency', 3)->default('DZD');
                $table->string('status', 30)->default('pending')->index();
                $table->timestampTz('paid_at')->nullable();
                $table->timestampTz('confirmed_at')->nullable();
                $table->text('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('ledger_entries'))) {
            Schema::create($this->moduleTable('ledger_entries'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id')->index();
                $table->string('entry_type', 30)->index();
                $table->decimal('amount', 12, 2);
                $table->char('currency', 3)->default('DZD');
                $table->decimal('balance_after', 12, 2);
                $table->string('description', 500)->nullable();
                $table->string('source_type', 60)->nullable();
                $table->unsignedBigInteger('source_id')->nullable();
                $table->unsignedBigInteger('payment_document_id')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->json('metadata')->nullable();
                $table->timestampTz('created_at')->nullable();

                $table->index(['company_id', 'employee_id', 'created_at']);
                $table->index(['source_type', 'source_id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_confirmations'))) {
            Schema::create($this->moduleTable('payment_confirmations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('payment_batch_id')->index();
                $table->unsignedBigInteger('payment_item_id')->unique();
                $table->unsignedInteger('employee_id')->index();
                $table->string('status', 30)->default('confirmed')->index();
                $table->timestampTz('confirmed_at');
                $table->string('device_signature', 255)->nullable();
                $table->string('ip_address', 64)->nullable();
                $table->string('user_agent', 500)->nullable();
                $table->string('document_version', 40)->default('v1');
                $table->string('document_hash', 64)->nullable();
                $table->text('metadata')->nullable();
                $table->timestamps();
            });
        }

        // #7935 — `salary_components` etait creee par la migration tenant
        // `2026_05_10_100001_create_payroll_engine_tables` mais absente de la
        // fixture : `pay_slip_lines.salary_component_id` pointait donc vers
        // une table inexistante et tout test qui rattachait une ligne a son
        // composant echouait en SQLSTATE 42P01. Meme famille d'ecart
        // fixture <-> migration que #7975/#8004.
        if (! Schema::hasTable($this->moduleTable('salary_components'))) {
            Schema::create($this->moduleTable('salary_components'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('salary_structure_id')->nullable();
                $table->string('name', 150);
                $table->string('code', 50);
                $table->string('type', 30);
                $table->string('calculation_type', 30)->default('fixed');
                $table->decimal('amount', 14, 2)->nullable();
                $table->decimal('percentage', 8, 4)->nullable();
                $table->string('formula', 500)->nullable();
                $table->boolean('is_taxable')->default(true);
                $table->boolean('is_recurring')->default(true);
                $table->unsignedSmallInteger('order')->default(0);
                $table->boolean('active')->default(true);
                $table->timestampsTz();

                $table->index(['company_id', 'type', 'active']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('pay_slip_lines'))) {
            Schema::create($this->moduleTable('pay_slip_lines'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('pay_slip_id');
                $table->unsignedBigInteger('salary_component_id')->nullable();
                // #9975 — la migration lot 6 AJOUTE `company_id` a cette table
                // (elle n'en avait pas : elle n'etait isolee que par jointure sur
                // `pay_slips`). La fixture doit refleter le schema POST-migration,
                // sinon tout test qui passe par `CreatesMvpSchema` insere une
                // ligne de paie sans tenant et echoue en 42703 — meme famille
                // d'ecart fixture <-> migration que #7935/#7975/#8004.
                $table->uuid('company_id')->nullable()->index();
                $table->string('name', 150);
                $table->string('type', 30);
                $table->decimal('base_amount', 14, 2)->default(0);
                $table->decimal('rate', 8, 4)->nullable();
                $table->decimal('amount', 14, 2)->default(0);
                $table->unsignedSmallInteger('order')->default(0);
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('job_postings'))) {
            Schema::create($this->moduleTable('job_postings'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->unsignedInteger('department_id')->nullable();
                $table->unsignedInteger('position_id')->nullable();
                $table->string('location', 200)->nullable();
                $table->string('remote_policy', 20)->nullable();
                $table->string('contract_type', 20)->nullable();
                $table->decimal('salary_range_min', 12, 2)->nullable();
                $table->decimal('salary_range_max', 12, 2)->nullable();
                $table->string('currency', 3)->default('DZD');
                $table->json('skills_required')->nullable();
                $table->string('status', 20)->default('draft');
                $table->timestampTz('published_at')->nullable();
                $table->timestampTz('closes_at')->nullable();
                // BC-10 (#9100) — archivage et traçabilité de la publication
                // plateforme (miroir de la migration tenant 2026_11_08_000002).
                $table->timestampTz('archived_at')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->boolean('published_by_platform')->default(false);
                $table->unsignedBigInteger('platform_created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('applicants'))) {
            Schema::create($this->moduleTable('applicants'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('job_posting_id');
                $table->string('first_name', 100);
                $table->string('last_name', 100);
                $table->string('email');
                $table->string('phone', 30)->nullable();
                $table->string('resume_path', 500)->nullable();
                // ATS (#9461) — texte extrait du CV (miroir de la migration
                // tenant 2026_11_14_000001). `null` = non extrait.
                $table->text('resume_text')->nullable();
                $table->timestampTz('resume_text_extracted_at')->nullable();
                $table->text('cover_letter')->nullable();
                $table->string('source', 30)->nullable();
                $table->string('status', 20)->default('new');
                $table->unsignedTinyInteger('rating')->nullable();
                $table->text('notes')->nullable();
                $table->timestampTz('applied_at')->nullable();
                // BC-10 (#9100) — RGPD : consentement horodaté + fin de
                // conservation (miroir de la migration tenant 2026_11_08_000002).
                $table->timestampTz('consent_given_at')->nullable();
                $table->timestampTz('retention_until')->nullable();
                // BC-10 (#9217) — verdict antivirus du CV (miroir de la
                // migration tenant 2026_11_09_000001).
                $table->string('resume_scan_status', 20)->nullable();
                $table->string('resume_scan_engine', 40)->nullable();
                $table->string('resume_scan_signature', 200)->nullable();
                $table->timestampTz('resume_scanned_at')->nullable();
                $table->timestamps();
            });
        }

        // ATS (#9461) — une base de test deja creee par une execution
        // precedente n'a pas les colonnes ajoutees depuis. On les ajoute de
        // facon additive, comme le fait la migration tenant : sans cette
        // garde, la suite echoue sur `column "resume_text" does not exist`
        // tant que la base n'est pas recreee, ce qui n'a rien a voir avec le
        // code teste.
        $this->ensureApplicantResumeTextColumns();

        if (! Schema::hasTable($this->moduleTable('interviews'))) {
            Schema::create($this->moduleTable('interviews'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('applicant_id');
                $table->unsignedInteger('interviewer_id')->nullable();
                $table->string('type', 20);
                $table->timestampTz('scheduled_at');
                $table->unsignedSmallInteger('duration_minutes')->nullable();
                $table->string('status', 20)->default('scheduled');
                $table->text('feedback')->nullable();
                $table->unsignedTinyInteger('rating')->nullable();
                $table->timestamps();
            });
        }

        // ATS — journal append-only des changements de statut (miroir de la
        // migration tenant 2026_11_13_000100).
        if (! Schema::hasTable($this->moduleTable('applicant_status_events'))) {
            Schema::create($this->moduleTable('applicant_status_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('applicant_id');
                $table->string('from_status', 20)->nullable();
                $table->string('to_status', 20);
                $table->unsignedInteger('actor_id')->nullable();
                $table->string('actor_name', 120)->nullable();
                $table->string('reason', 500)->nullable();
                $table->timestampTz('occurred_at');
                $table->timestampsTz();
            });
        }

        // ATS — filtres sauvegardés (miroir de la migration tenant
        // 2026_11_13_000100).
        if (! Schema::hasTable($this->moduleTable('ats_saved_filters'))) {
            Schema::create($this->moduleTable('ats_saved_filters'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('job_posting_id')->nullable();
                $table->string('name', 120);
                $table->jsonb('criteria');
                $table->unsignedInteger('created_by')->nullable();
                $table->boolean('is_shared')->default(false);
                $table->timestampsTz();
            });
        }

        if (! Schema::hasTable($this->moduleTable('training_courses'))) {
            Schema::create($this->moduleTable('training_courses'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->string('category', 100)->nullable();
                $table->string('type', 30)->default('internal');
                $table->string('provider', 200)->nullable();
                $table->decimal('duration_hours', 6, 2)->nullable();
                $table->unsignedSmallInteger('max_participants')->nullable();
                $table->decimal('cost_per_participant', 12, 2)->nullable();
                $table->string('currency', 3)->default('DZD');
                $table->string('materials_path', 500)->nullable();
                $table->boolean('active')->default(true);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('training_sessions'))) {
            Schema::create($this->moduleTable('training_sessions'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('training_course_id');
                $table->uuid('company_id')->index();
                $table->unsignedInteger('trainer_id')->nullable();
                $table->string('external_trainer', 200)->nullable();
                $table->date('start_date');
                $table->date('end_date');
                $table->string('location', 200)->nullable();
                $table->string('status', 20)->default('planned');
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('training_enrollments'))) {
            Schema::create($this->moduleTable('training_enrollments'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('training_session_id');
                $table->unsignedInteger('employee_id');
                $table->uuid('company_id')->index();
                $table->string('status', 20)->default('enrolled');
                $table->decimal('score', 5, 2)->nullable();
                $table->string('certificate_path', 500)->nullable();
                $table->text('feedback')->nullable();
                $table->timestampTz('completed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('employee_loans'))) {
            Schema::create($this->moduleTable('employee_loans'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id');
                $table->string('loan_type', 30)->default('personal');
                $table->decimal('amount', 12, 2);
                $table->string('currency', 3)->default('DZD');
                $table->decimal('interest_rate', 5, 2)->default(0);
                $table->unsignedSmallInteger('installments');
                $table->decimal('installment_amount', 12, 2);
                $table->date('start_date');
                $table->string('status', 30)->default('draft');
                $table->unsignedInteger('approved_by')->nullable();
                $table->timestampTz('disbursed_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('loan_repayments'))) {
            Schema::create($this->moduleTable('loan_repayments'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('employee_loan_id');
                $table->uuid('company_id')->index();
                $table->date('due_date');
                $table->decimal('amount', 12, 2);
                $table->decimal('principal', 12, 2);
                $table->decimal('interest', 12, 2)->default(0);
                $table->string('status', 20)->default('pending');
                $table->timestampTz('paid_at')->nullable();
                $table->unsignedInteger('payroll_id')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('expense_claims'))) {
            Schema::create($this->moduleTable('expense_claims'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('employee_id');
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->decimal('total_amount', 12, 2)->default(0);
                $table->string('currency', 3)->default('DZD');
                $table->string('status', 20)->default('draft');
                $table->timestampTz('submitted_at')->nullable();
                $table->timestampTz('approved_at')->nullable();
                $table->timestampTz('paid_at')->nullable();
                $table->unsignedInteger('approved_by')->nullable();
                $table->string('payment_reference', 100)->nullable();
                $table->text('rejection_reason')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('expense_items'))) {
            Schema::create($this->moduleTable('expense_items'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('expense_claim_id');
                $table->string('category', 30)->default('other');
                $table->string('description', 255);
                $table->decimal('amount', 12, 2);
                $table->date('date');
                $table->string('receipt_path', 500)->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable($this->moduleTable('vehicles'))) {
            Schema::create($this->moduleTable('vehicles'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('plate_number', 20);
                $table->string('brand', 100)->nullable();
                $table->string('model', 100)->nullable();
                $table->unsignedSmallInteger('year')->nullable();
                $table->string('type', 30)->nullable();
                $table->string('vin', 17)->nullable();
                $table->string('fuel_type', 30)->nullable();
                $table->string('status', 30)->default('active');
                $table->unsignedInteger('mileage')->nullable();
                $table->date('insurance_expiry')->nullable();
                $table->date('technical_control_expiry')->nullable();
                $table->unsignedBigInteger('traccar_device_id')->nullable();
                $table->string('traccar_unique_id', 50)->nullable();
                $table->unsignedInteger('assigned_driver_id')->nullable();
                $table->unsignedInteger('assigned_site_id')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('vehicle_assignments'))) {
            Schema::create($this->moduleTable('vehicle_assignments'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vehicle_id');
                $table->unsignedInteger('employee_id');
                $table->uuid('company_id')->index();
                $table->date('start_date');
                $table->date('end_date')->nullable();
                $table->string('reason', 500)->nullable();
                $table->unsignedInteger('created_by');
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('vehicle_trips'))) {
            Schema::create($this->moduleTable('vehicle_trips'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vehicle_id');
                $table->uuid('company_id')->index();
                $table->unsignedInteger('driver_id')->nullable();
                $table->timestampTz('start_time')->nullable();
                $table->timestampTz('end_time')->nullable();
                $table->decimal('start_lat', 10, 7)->nullable();
                $table->decimal('start_lng', 10, 7)->nullable();
                $table->string('start_address')->nullable();
                $table->decimal('end_lat', 10, 7)->nullable();
                $table->decimal('end_lng', 10, 7)->nullable();
                $table->string('end_address')->nullable();
                $table->decimal('distance_km', 10, 2)->nullable();
                $table->unsignedInteger('duration_minutes')->nullable();
                $table->decimal('max_speed_kmh', 8, 2)->nullable();
                $table->decimal('avg_speed_kmh', 8, 2)->nullable();
                $table->decimal('fuel_consumed', 8, 2)->nullable();
                $table->string('traccar_trip_id')->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        // #7401 — historique GPS de la flotte (migration
        // 2026_09_14_000004_7401_create_vehicle_positions_table).
        if (! Schema::hasTable($this->moduleTable('vehicle_positions'))) {
            Schema::create($this->moduleTable('vehicle_positions'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vehicle_id');
                $table->uuid('company_id')->nullable();
                $table->unsignedInteger('device_id')->nullable();
                $table->unsignedBigInteger('traccar_position_id')->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->decimal('speed_kmh', 6, 2)->nullable();
                $table->timestampTz('recorded_at');
                $table->timestampTz('created_at')->useCurrent();
                $table->unique(
                    ['company_id', 'traccar_position_id'],
                    'vehicle_positions_company_traccar_position_unique',
                );
                $table->index(['vehicle_id', 'recorded_at'], 'vehicle_positions_vehicle_recorded_index');
                $table->index('company_id', 'vehicle_positions_company_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('vehicle_alerts'))) {
            Schema::create($this->moduleTable('vehicle_alerts'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vehicle_id');
                $table->uuid('company_id')->index();
                $table->string('type', 50);
                $table->string('message');
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->decimal('speed', 8, 2)->nullable();
                $table->boolean('acknowledged')->default(false);
                $table->unsignedInteger('acknowledged_by')->nullable();
                $table->string('traccar_event_id')->nullable();
                $table->timestampTz('created_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('vehicle_maintenances'))) {
            Schema::create($this->moduleTable('vehicle_maintenances'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('vehicle_id');
                $table->uuid('company_id')->index();
                $table->string('type', 50);
                $table->text('description')->nullable();
                $table->decimal('cost', 12, 2)->nullable();
                $table->string('currency', 3)->default('DZD');
                $table->unsignedInteger('mileage_at_service')->nullable();
                $table->date('service_date')->nullable();
                $table->date('next_service_date')->nullable();
                $table->unsignedInteger('next_service_mileage')->nullable();
                $table->string('provider')->nullable();
                $table->string('invoice_path')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('company_sso_configs')) {
            Schema::create('company_sso_configs', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('provider', 20);
                $table->jsonb('config')->default('{}');
                $table->boolean('is_active')->default(false);
                $table->timestamps();
                $table->unique('company_id');
            });
        }

        if (! Schema::hasTable($this->moduleTable('device_tokens'))) {
            Schema::create($this->moduleTable('device_tokens'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('employee_id');
                $table->uuid('company_id')->index();
                $table->string('token', 512);
                $table->string('platform', 20);
                $table->string('device_name', 120)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestampTz('last_used_at')->nullable();
                $table->timestamps();
                $table->unique(['employee_id', 'token']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('calendar_connections'))) {
            Schema::create($this->moduleTable('calendar_connections'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('employee_id');
                $table->string('provider', 20);
                $table->text('access_token')->nullable();
                $table->text('refresh_token')->nullable();
                $table->string('calendar_id')->nullable();
                $table->timestampTz('token_expires_at')->nullable();
                $table->boolean('sync_leaves')->default(true);
                $table->boolean('sync_training')->default(true);
                $table->boolean('is_active')->default(true);
                $table->timestampTz('last_synced_at')->nullable();
                $table->timestamps();
                $table->unique(['employee_id', 'provider']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('calendar_events'))) {
            Schema::create($this->moduleTable('calendar_events'), function (Blueprint $table): void {
                $table->id();
                // Audit expert 2026-08-15 (issue #2623) : company_id NOT NULL.
                $table->uuid('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->string('external_event_id')->nullable();
                $table->string('provider', 20)->default('google');
                $table->string('title');
                $table->text('description')->nullable();
                $table->timestampTz('starts_at');
                $table->timestampTz('ends_at');
                $table->boolean('all_day')->default(false);
                $table->string('source_type', 30);
                $table->unsignedBigInteger('source_id');
                $table->string('sync_status', 20)->default('pending');
                $table->timestamps();
                $table->index(['employee_id', 'starts_at']);
                $table->index('sync_status');
            });
        }

        if (! Schema::hasTable($this->moduleTable('zkteco_devices'))) {
            Schema::create($this->moduleTable('zkteco_devices'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('serial_number', 100)->unique();
                $table->string('sync_token_hash', 255)->nullable();
                $table->string('name', 120);
                $table->string('ip_address', 45)->nullable();
                $table->unsignedSmallInteger('port')->default(4370);
                $table->string('protocol', 20)->default('tcp');
                $table->string('location_label', 120)->nullable();
                $table->string('status', 20)->default('offline');
                $table->string('model', 60)->nullable();
                $table->string('firmware_version', 60)->nullable();
                $table->unsignedInteger('employee_capacity')->default(1000);
                $table->unsignedInteger('fingerprint_capacity')->default(3000);
                $table->unsignedInteger('face_capacity')->default(500);
                $table->json('capabilities')->nullable();
                $table->json('punch_methods')->nullable();
                $table->timestampTz('last_heartbeat_at')->nullable();
                $table->timestampTz('last_sync_at')->nullable();
                $table->json('punch_methods')->nullable();
                $table->timestamps();
            });
        }

        // #5175 : migrations additifs idempotents — les bases de test CLONÉES
        // (parallélisation CI, `leopardo_test_test_N`) conservent l'ancien
        // schéma : hasTable est true mais les colonnes récentes manquent.
        // Même garde `hasColumn` que les migrations tenant.
        $zktecoAdditive = [
            ['sync_token_hash', function (Blueprint $t): void {
                $t->string('sync_token_hash', 255)->nullable();
            }],
            ['location_label', function (Blueprint $t): void {
                $t->string('location_label', 120)->nullable();
            }],
            ['model', function (Blueprint $t): void {
                $t->string('model', 60)->nullable();
            }],
            ['firmware_version', function (Blueprint $t): void {
                $t->string('firmware_version', 60)->nullable();
            }],
            ['employee_capacity', function (Blueprint $t): void {
                $t->unsignedInteger('employee_capacity')->default(1000);
            }],
            ['fingerprint_capacity', function (Blueprint $t): void {
                $t->unsignedInteger('fingerprint_capacity')->default(3000);
            }],
            ['face_capacity', function (Blueprint $t): void {
                $t->unsignedInteger('face_capacity')->default(500);
            }],
            ['capabilities', function (Blueprint $t): void {
                $t->json('capabilities')->nullable();
            }],
            ['punch_methods', function (Blueprint $t): void {
                $t->json('punch_methods')->nullable();
            }],
        ];
        foreach ($zktecoAdditive as [$column, $columnDef]) {
            if (! Schema::hasColumn($this->moduleTable('zkteco_devices'), $column)) {
                Schema::table($this->moduleTable('zkteco_devices'), fn (Blueprint $table) => $columnDef($table));
            }
        }

        // ── EdgeSync module tables ──────────────────────────────────

        if (! Schema::hasTable($this->moduleTable('company_settings'))) {
            Schema::create($this->moduleTable('company_settings'), function (Blueprint $table): void {
                $table->string('key', 100)->primary();
                $table->text('value');
                $table->string('value_type', 20)->default('string');
                $table->timestampTz('updated_at')->nullable();
            });
        }

        // #7573 / PlatformAdminDashboardController : le pilotage plateforme lit
        // `shared_tenants.edge_nodes` en dur (TENANT_SCHEMA). La fixture créait
        // ces 4 tables dans `public` : le contrôleur échouait en 42P01
        // (`relation "shared_tenants.edge_nodes" does not exist`) et rendait 503.
        // Elles sont désormais créées dans le schéma module, comme les autres
        // tables tenant de cette fixture.
        if (! Schema::hasTable($this->moduleTable('edge_nodes'))) {
            Schema::create($this->moduleTable('edge_nodes'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->string('name');
                $table->string('slug')->unique();
                $table->string('site_address')->nullable();
                $table->string('status')->default('active');
                $table->string('mode')->default('hybrid');
                $table->string('license_key')->unique()->nullable();
                $table->timestamp('license_expires_at')->nullable();
                $table->timestamp('last_sync_at')->nullable();
                $table->timestamp('last_seen_at')->nullable();
                $table->string('local_ip')->nullable();
                $table->string('public_ip')->nullable();
                $table->string('edge_version')->default('1.0.0');
                $table->json('capabilities')->default('{}');
                $table->json('metadata')->default('{}');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('sync_logs'))) {
            Schema::create($this->moduleTable('sync_logs'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('edge_node_id')->index();
                $table->string('direction');
                $table->string('status');
                $table->integer('records_sent')->default(0);
                $table->integer('records_received')->default(0);
                $table->integer('conflicts_detected')->default(0);
                $table->integer('conflicts_resolved')->default(0);
                $table->text('error_message')->nullable();
                $table->json('summary')->default('{}');
                $table->timestamp('started_at');
                $table->timestamp('finished_at')->nullable();
                $table->timestamps();

                $table->foreign('edge_node_id')
                    ->references('id')->on($this->moduleTable('edge_nodes'))
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable($this->moduleTable('sync_queue'))) {
            Schema::create($this->moduleTable('sync_queue'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('edge_node_id')->index();
                $table->string('entity_type');
                $table->string('entity_id');
                $table->string('operation');
                $table->json('payload');
                // #7452 — parité avec la migration tenant : clé de dédup des
                // rejeux PushEdgeRecords + unique (edge_node_id, dedup_key).
                $table->string('dedup_key', 64)->nullable();
                // #8629 — parité avec la migration tenant : clé de rejeu
                // FOURNIE par le nœud (stable si le payload change) et cause
                // du dernier échec, sans lesquelles un incident de sync n'est
                // pas diagnosticable.
                $table->string('idempotency_key', 128)->nullable();
                $table->string('status')->default('pending');
                $table->integer('attempt_count')->default(0);
                $table->string('conflict_resolution')->nullable();
                $table->text('conflict_note')->nullable();
                $table->text('last_error')->nullable();
                $table->timestamp('last_attempt_at')->nullable();
                $table->timestamp('conflict_at')->nullable();
                $table->timestamp('synced_at')->nullable();
                $table->timestamps();

                $table->unique(['edge_node_id', 'dedup_key'], 'sync_queue_dedup_unique');
                $table->index(['edge_node_id', 'idempotency_key'], 'sync_queue_idempotency_index');
                $table->foreign('edge_node_id')
                    ->references('id')->on($this->moduleTable('edge_nodes'))
                    ->cascadeOnDelete();
            });
        }

        if (! Schema::hasTable($this->moduleTable('edge_licenses'))) {
            Schema::create($this->moduleTable('edge_licenses'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->uuid('edge_node_id')->unique();
                $table->string('license_key')->unique();
                $table->text('signed_payload');
                $table->json('allowed_features')->default('[]');
                $table->integer('max_employees')->default(50);
                $table->timestamp('issued_at');
                $table->timestamp('expires_at')->index();
                $table->timestamp('last_validated_at')->nullable();
                $table->string('validation_status')->default('valid');
                $table->timestamps();

                $table->foreign('edge_node_id')
                    ->references('id')->on($this->moduleTable('edge_nodes'))
                    ->cascadeOnDelete();
            });
        }

        // ── BC-26 DELIVERY (delivery_deliveries) ─────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_deliveries'))) {
            Schema::create($this->moduleTable('delivery_deliveries'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('reference', 40);
                $table->string('source', 20);
                $table->string('source_reference', 120)->nullable();
                $table->string('type', 20)->default('parcel');
                $table->string('status', 20)->default('created');
                $table->unsignedInteger('weight_grams')->nullable();
                $table->unsignedInteger('volume_cm3')->nullable();
                $table->unsignedInteger('declared_value_minor')->default(0);
                $table->unsignedInteger('cod_amount_minor')->nullable();
                $table->string('cod_currency', 3)->nullable(); // #7811 handoff retail_online
                $table->string('pickup_contact', 150)->nullable();
                $table->text('pickup_address')->nullable();
                $table->string('dropoff_contact', 150);
                $table->string('dropoff_phone', 40)->nullable();
                $table->text('dropoff_address');
                $table->timestamp('window_from')->nullable();
                $table->timestamp('window_to')->nullable();
                $table->uuid('idempotency_key')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('failed_at')->nullable();
                $table->timestamp('returned_at')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'reference'], 'delivery_deliveries_company_reference_unique');
                $table->unique(['company_id', 'source', 'source_reference'], 'delivery_deliveries_company_source_ref_unique');
                $table->index(['company_id', 'status', 'created_at'], 'delivery_deliveries_company_status_date_idx');
            });
        }

        // ── BC-26 DELIVERY (delivery_routes) ─────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_routes'))) {
            Schema::create($this->moduleTable('delivery_routes'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->date('route_date');
                $table->unsignedBigInteger('driver_id')->nullable();
                $table->string('vehicle_code', 40)->nullable();
                $table->string('zone', 120)->nullable();
                $table->string('status', 20)->default('draft');
                $table->unsignedInteger('deliveries_count')->default(0);
                $table->unsignedInteger('delivered_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedInteger('cod_collected_minor')->default(0);
                $table->timestamp('closed_at')->nullable();
                $table->uuid('idempotency_key')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'route_date', 'driver_id'], 'delivery_routes_company_date_driver_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_stops) ──────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_stops'))) {
            Schema::create($this->moduleTable('delivery_stops'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('route_id');
                $table->unsignedBigInteger('delivery_id');
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('status', 20)->default('pending');
                $table->text('address');
                $table->string('contact', 150)->nullable();
                $table->string('phone', 40)->nullable();
                $table->timestamp('eta')->nullable();
                $table->timestamp('etd')->nullable();
                $table->unsignedBigInteger('proof_id')->nullable();
                $table->timestamp('arrived_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();
                $table->unique(['route_id', 'delivery_id'], 'delivery_stops_route_delivery_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_events) ─────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_events'))) {
            Schema::create($this->moduleTable('delivery_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('delivery_id');
                $table->string('type', 30);
                $table->timestamp('event_at');
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('origin', 20)->default('mobile');
                $table->uuid('idempotency_key')->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'delivery_id', 'type', 'event_at'], 'delivery_events_company_delivery_type_at_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_cod_settlements) ────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_cod_settlements'))) {
            Schema::create($this->moduleTable('delivery_cod_settlements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('route_id');
                $table->unsignedBigInteger('driver_id')->nullable();
                $table->unsignedInteger('expected_minor')->default(0);
                $table->unsignedInteger('collected_minor')->default(0);
                $table->unsignedInteger('commission_minor')->default(0);
                $table->timestamp('collected_at')->nullable();
                $table->string('status', 20)->default('pending');
                $table->string('accounting_ref', 120)->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->uuid('idempotency_key')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'route_id'], 'delivery_cod_settlements_company_route_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_notifications) ────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_notifications'))) {
            Schema::create($this->moduleTable('delivery_notifications'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('delivery_id');
                $table->string('event_type', 30);
                $table->string('channel', 20)->default('whatsapp');
                $table->string('recipient_phone', 40);
                $table->string('template_key', 80);
                $table->string('status', 20)->default('pending');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->json('payload')->nullable();
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'delivery_id'], 'delivery_notifications_company_delivery_idx');
                $table->index(['company_id', 'status'], 'delivery_notifications_company_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('delivery_recipient_opt_outs'))) {
            Schema::create($this->moduleTable('delivery_recipient_opt_outs'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('phone', 40);
                $table->timestamps();
                $table->unique(['company_id', 'phone'], 'delivery_recipient_opt_outs_company_phone_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_exports) ─────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_exports'))) {
            Schema::create($this->moduleTable('delivery_exports'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('status', 20)->default('pending');
                $table->date('from_date');
                $table->date('to_date');
                $table->string('filename', 255)->nullable();
                $table->string('error_message', 500)->nullable();
                $table->unsignedBigInteger('requested_by')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'status'], 'delivery_exports_company_status_idx');
            });
        }

        // ── BC-26 DELIVERY (delivery_tracking_shares) ─────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_tracking_shares'))) {
            Schema::create($this->moduleTable('delivery_tracking_shares'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('delivery_id');
                $table->string('share_token', 64)->unique();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'delivery_id'], 'delivery_tracking_shares_company_delivery_idx');
            });
        }
        // ── BC-35 VTC (vtc_vehicles) ─────────────────────────────────────────────────
        // Parité fixture ↔ migrations tenant VTC-02 (#8358, garde #5443) —
        // mêmes colonnes que les migrations, sans FKs (style fixture).
        if (! Schema::hasTable($this->moduleTable('vtc_vehicles'))) {
            Schema::create($this->moduleTable('vtc_vehicles'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('plate', 20);
                $table->string('brand', 60)->nullable();
                $table->string('model', 60)->nullable();
                $table->string('color', 40)->nullable();
                $table->unsignedTinyInteger('seats')->default(4);
                $table->string('category', 20)->default('berline');
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->unique(['company_id', 'plate'], 'vtc_vehicles_company_plate_unique');
                $table->index(['company_id', 'status'], 'vtc_vehicles_company_status_idx');
            });
        }

        // ── BC-35 VTC (vtc_drivers) ──────────────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('vtc_drivers'))) {
            Schema::create($this->moduleTable('vtc_drivers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('name', 120);
                $table->string('phone', 40)->nullable();
                $table->string('status', 20)->default('offline');
                $table->unsignedBigInteger('vehicle_id')->nullable();
                $table->decimal('current_latitude', 10, 7)->nullable();
                $table->decimal('current_longitude', 10, 7)->nullable();
                $table->timestamp('location_updated_at')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'status'], 'vtc_drivers_company_status_idx');
                $table->index(['company_id', 'user_id'], 'vtc_drivers_company_user_idx');
                $table->index(['company_id', 'vehicle_id'], 'vtc_drivers_company_vehicle_idx');
            });
        }

        // ── BC-35 VTC (vtc_fare_profiles) ────────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('vtc_fare_profiles'))) {
            Schema::create($this->moduleTable('vtc_fare_profiles'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 80);
                $table->string('currency', 3);
                $table->unsignedInteger('base_minor')->default(0);
                $table->unsignedInteger('per_km_minor')->default(0);
                $table->unsignedInteger('per_minute_minor')->default(0);
                $table->unsignedInteger('minimum_minor')->default(0);
                $table->boolean('is_default')->default(false);
                $table->timestamps();
                $table->index(['company_id', 'is_default'], 'vtc_fare_profiles_company_default_idx');
            });
        }

        // ── BC-35 VTC (vtc_rides) ────────────────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('vtc_rides'))) {
            Schema::create($this->moduleTable('vtc_rides'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('reference', 40);
                $table->unsignedBigInteger('passenger_user_id')->nullable();
                $table->string('passenger_name', 120)->nullable();
                $table->string('passenger_phone', 40)->nullable();
                $table->decimal('pickup_latitude', 10, 7);
                $table->decimal('pickup_longitude', 10, 7);
                $table->text('pickup_address')->nullable();
                $table->decimal('dropoff_latitude', 10, 7);
                $table->decimal('dropoff_longitude', 10, 7);
                $table->text('dropoff_address')->nullable();
                $table->string('status', 20)->default('requested');
                $table->unsignedBigInteger('fare_profile_id')->nullable();
                $table->unsignedInteger('estimated_distance_m')->nullable();
                $table->unsignedInteger('estimated_duration_s')->nullable();
                $table->unsignedInteger('estimated_price_minor')->nullable();
                $table->unsignedInteger('final_price_minor')->nullable();
                $table->string('currency', 3);
                $table->unsignedBigInteger('driver_id')->nullable();
                $table->timestamp('requested_at')->nullable();
                $table->timestamp('accepted_at')->nullable();
                $table->timestamp('arrived_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamp('expired_at')->nullable();
                $table->string('cancel_reason', 200)->nullable();
                $table->uuid('idempotency_key')->nullable();
                $table->json('metadata')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'reference'], 'vtc_rides_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'vtc_rides_company_idempotency_unique');
                $table->index(['company_id', 'status', 'created_at'], 'vtc_rides_company_status_date_idx');
                $table->index(['company_id', 'driver_id'], 'vtc_rides_company_driver_idx');
                $table->index(['company_id', 'passenger_user_id'], 'vtc_rides_company_passenger_idx');
            });
        }

        // ── BC-35 VTC (vtc_ride_events) ──────────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('vtc_ride_events'))) {
            Schema::create($this->moduleTable('vtc_ride_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('ride_id');
                $table->string('type', 60);
                $table->json('payload')->nullable();
                $table->timestamp('created_at')->useCurrent();
                $table->index(['company_id', 'ride_id', 'created_at'], 'vtc_ride_events_company_ride_at_idx');
            });
        }

        // ── BC-35 VTC (vtc_driver_positions) ─────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('vtc_driver_positions'))) {
            Schema::create($this->moduleTable('vtc_driver_positions'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('driver_id');
                $table->decimal('latitude', 10, 7);
                $table->decimal('longitude', 10, 7);
                $table->timestamp('recorded_at');
                $table->string('source', 20)->default('app');
                $table->timestamps();
                $table->unique(['company_id', 'driver_id', 'recorded_at'], 'vtc_driver_positions_company_driver_at_unique');
            });
        }

        // — FuelStation (solution verticale, FUEL-002..008, issues #5795..#5802) :
        // parité fixture ↔ migrations tenant récentes (garde #5443) — mêmes
        // colonnes que les migrations (PK bigint, company_id uuid indexé),
        // sans FKs (style fixture, les contraintes sont couvertes par
        // RefreshTenantDatabase avec les vraies migrations).
        if (! Schema::hasTable($this->moduleTable('fuel_stations'))) {
            Schema::create($this->moduleTable('fuel_stations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('name', 150);
                $table->string('address', 255)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('timezone', 64)->default('UTC');
                $table->string('currency', 10)->nullable();
                $table->string('logo_path', 255)->nullable();
                $table->string('logo_disk', 20)->nullable();
                $table->string('logo_url', 2048)->nullable();
                $table->text('metadata')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'fuel_stations_company_code_unique');
            });
        }

        // FUEL-002 — sites opérationnels (parité migration 000100).
        if (! Schema::hasTable($this->moduleTable('fuel_sites'))) {
            Schema::create($this->moduleTable('fuel_sites'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id');
                $table->string('code', 40);
                $table->string('name', 150);
                $table->string('address', 255)->nullable();
                $table->string('status', 20)->default('active');
                $table->text('metadata')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'fuel_sites_company_code_unique');
                $table->index(['company_id', 'station_id'], 'fuel_sites_company_station_idx');
            });
        }

        // FUEL-003 — catalogue produits (parité migration 000200).
        if (! Schema::hasTable($this->moduleTable('fuel_products'))) {
            Schema::create($this->moduleTable('fuel_products'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('name', 150);
                $table->string('unit_code', 20)->default('l');
                $table->string('status', 20)->default('active');
                $table->text('metadata')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'fuel_products_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_pumps'))) {
            Schema::create($this->moduleTable('fuel_pumps'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id');
                $table->string('code', 40);
                $table->json('product_types')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_tanks'))) {
            Schema::create($this->moduleTable('fuel_tanks'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id');
                $table->string('code', 40);
                $table->string('product_type', 40);
                $table->unsignedBigInteger('capacity_minor')->default(0);
                $table->unsignedBigInteger('current_level_minor')->default(0);
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_meter_registers'))) {
            Schema::create($this->moduleTable('fuel_meter_registers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id');
                $table->unsignedBigInteger('pump_id');
                $table->string('meter_code', 40);
                $table->string('meter_type', 30)->default('electronic');
                $table->string('product_code', 40)->nullable();
                $table->string('unit_code', 20)->default('l');
                $table->unsignedSmallInteger('precision_scale')->default(0);
                $table->unsignedBigInteger('rollover_limit')->nullable();
                $table->timestamp('installed_at')->nullable();
                $table->timestamp('retired_at')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_meter_readings'))) {
            Schema::create($this->moduleTable('fuel_meter_readings'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id');
                $table->unsignedBigInteger('pump_id');
                $table->unsignedBigInteger('meter_id');
                $table->unsignedBigInteger('reading_value_minor');
                $table->string('reading_unit', 20)->default('l');
                $table->timestamp('captured_at_utc');
                $table->timestamp('captured_at_station_local');
                $table->string('timezone', 64)->default('UTC');
                $table->unsignedBigInteger('captured_by_employee_id')->nullable();
                $table->unsignedBigInteger('shift_id')->nullable();
                $table->string('source_code', 20)->default('operator');
                $table->string('device_reference', 120)->nullable();
                $table->string('idempotency_key', 191);
                $table->string('status', 20)->default('submitted');
                $table->text('correction_reason')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_meter_intervals'))) {
            Schema::create($this->moduleTable('fuel_meter_intervals'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('meter_id');
                $table->unsignedBigInteger('previous_reading_id');
                $table->unsignedBigInteger('current_reading_id');
                $table->unsignedBigInteger('previous_value_minor');
                $table->unsignedBigInteger('current_value_minor');
                $table->bigInteger('delta_minor');
                $table->unsignedBigInteger('interval_seconds')->default(0);
                $table->timestamp('calculated_at')->useCurrent();
                $table->string('calculation_status', 20)->default('valid');
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_shifts'))) {
            Schema::create($this->moduleTable('fuel_shifts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id')->nullable();
                $table->string('name', 120);
                $table->time('start_time');
                $table->time('end_time');
                $table->string('status', 20)->default('active');
                $table->text('notes')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'name'], 'fuel_shifts_company_name_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_shift_assignments'))) {
            Schema::create($this->moduleTable('fuel_shift_assignments'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('shift_id');
                $table->unsignedInteger('employee_id');
                $table->date('assignment_date');
                $table->string('status', 20)->default('scheduled');
                $table->text('notes')->nullable();
                $table->unsignedInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_cash_sessions'))) {
            Schema::create($this->moduleTable('fuel_cash_sessions'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id')->nullable();
                $table->unsignedInteger('opened_by');
                $table->timestampTz('opened_at')->useCurrent();
                $table->unsignedInteger('closed_by')->nullable();
                $table->timestampTz('closed_at')->nullable();
                $table->decimal('opening_balance', 14, 2)->default(0);
                $table->decimal('closing_balance', 14, 2)->nullable();
                $table->decimal('expected_balance', 14, 2)->nullable();
                $table->decimal('variance', 14, 2)->nullable();
                $table->string('status', 20)->default('open');
                $table->unsignedInteger('approved_by')->nullable();
                $table->timestampTz('approved_at')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_cash_session_movements'))) {
            Schema::create($this->moduleTable('fuel_cash_session_movements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('session_id');
                $table->string('type', 10);
                $table->decimal('amount', 14, 2);
                $table->string('reason', 255);
                $table->unsignedInteger('created_by')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_sales'))) {
            Schema::create($this->moduleTable('fuel_sales'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('station_id')->nullable();
                $table->unsignedBigInteger('pump_id')->nullable();
                $table->unsignedBigInteger('cash_session_id')->nullable();
                $table->unsignedInteger('employee_id');
                $table->string('product', 80);
                $table->decimal('quantity', 14, 3);
                $table->decimal('unit_price', 14, 2);
                $table->decimal('amount', 14, 2);
                // P1-c (audit FuelStation 2026-10-17) -- parite avec la
                // migration tenant 2026_10_17_110000_9004_add_fuel_station_logo_and_sale_currency.
                $table->string('currency', 10)->nullable();
                // P1-a/P1-b (audit FuelStation 2026-10-17) -- parite avec la
                // migration tenant 2026_10_17_100000_9003_add_fuel_sale_payment_and_cancellation.
                $table->string('payment_method', 20)->default('cash');
                $table->string('payment_reference', 120)->nullable();
                $table->string('status', 20)->default('completed');
                $table->timestampTz('cancelled_at')->nullable();
                $table->unsignedInteger('cancelled_by')->nullable();
                $table->text('cancellation_reason')->nullable();
                $table->timestampTz('sale_time')->useCurrent();
                $table->string('source', 20)->default('manual');
                $table->string('external_id', 120)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'external_id'], 'fuel_sales_external_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_deliveries) ─────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_deliveries'))) {
            Schema::create($this->moduleTable('delivery_deliveries'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('reference', 40);
                $table->string('source', 20);
                $table->string('source_reference', 120)->nullable();
                $table->string('type', 20)->default('parcel');
                $table->string('status', 20)->default('created');
                $table->unsignedInteger('weight_grams')->nullable();
                $table->unsignedInteger('volume_cm3')->nullable();
                $table->unsignedInteger('declared_value_minor')->default(0);
                $table->unsignedInteger('cod_amount_minor')->nullable();
                $table->string('cod_currency', 3)->nullable(); // #7811 handoff retail_online
                $table->string('pickup_contact', 150)->nullable();
                $table->text('pickup_address')->nullable();
                $table->string('dropoff_contact', 150);
                $table->string('dropoff_phone', 40)->nullable();
                $table->text('dropoff_address');
                $table->timestamp('window_from')->nullable();
                $table->timestamp('window_to')->nullable();
                $table->uuid('idempotency_key')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamp('failed_at')->nullable();
                $table->timestamp('returned_at')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'reference'], 'delivery_deliveries_company_reference_unique');
                $table->unique(['company_id', 'source', 'source_reference'], 'delivery_deliveries_company_source_ref_unique');
                $table->index(['company_id', 'status', 'created_at'], 'delivery_deliveries_company_status_date_idx');
            });
        }

        // ── BC-26 DELIVERY (delivery_routes) ─────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_routes'))) {
            Schema::create($this->moduleTable('delivery_routes'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->date('route_date');
                $table->unsignedBigInteger('driver_id')->nullable();
                $table->string('vehicle_code', 40)->nullable();
                $table->string('zone', 120)->nullable();
                $table->string('status', 20)->default('draft');
                $table->unsignedInteger('deliveries_count')->default(0);
                $table->unsignedInteger('delivered_count')->default(0);
                $table->unsignedInteger('failed_count')->default(0);
                $table->unsignedInteger('cod_collected_minor')->default(0);
                $table->timestamp('closed_at')->nullable();
                $table->uuid('idempotency_key')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'route_date', 'driver_id'], 'delivery_routes_company_date_driver_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_stops) ──────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_stops'))) {
            Schema::create($this->moduleTable('delivery_stops'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('route_id');
                $table->unsignedBigInteger('delivery_id');
                $table->unsignedInteger('sort_order')->default(0);
                $table->string('status', 20)->default('pending');
                $table->text('address');
                $table->string('contact', 150)->nullable();
                $table->string('phone', 40)->nullable();
                $table->timestamp('eta')->nullable();
                $table->timestamp('etd')->nullable();
                $table->unsignedBigInteger('proof_id')->nullable();
                $table->timestamp('arrived_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->timestamps();
                $table->unique(['route_id', 'delivery_id'], 'delivery_stops_route_delivery_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_events) ─────────────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_events'))) {
            Schema::create($this->moduleTable('delivery_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('delivery_id');
                $table->string('type', 30);
                $table->timestamp('event_at');
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('origin', 20)->default('mobile');
                $table->uuid('idempotency_key')->nullable();
                $table->json('payload')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'delivery_id', 'type', 'event_at'], 'delivery_events_company_delivery_type_at_unique');
            });
        }

        // ── BC-26 DELIVERY (delivery_cod_settlements) ────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('delivery_cod_settlements'))) {
            Schema::create($this->moduleTable('delivery_cod_settlements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('route_id');
                $table->unsignedBigInteger('driver_id')->nullable();
                $table->unsignedInteger('expected_minor')->default(0);
                $table->unsignedInteger('collected_minor')->default(0);
                $table->unsignedInteger('commission_minor')->default(0);
                $table->string('status', 20)->default('pending');
                $table->string('accounting_ref', 120)->nullable();
                $table->timestamp('settled_at')->nullable();
                $table->uuid('idempotency_key')->nullable();
                $table->timestamps();
                $table->unique(['company_id', 'route_id'], 'delivery_cod_settlements_company_route_unique');
            });
        }

        // ── BC-27 SHOWCASE (#6866) — company_showcase_sections ──────────────────────
        if (! Schema::hasTable($this->moduleTable('company_showcase_sections'))) {
            Schema::create($this->moduleTable('company_showcase_sections'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('showcase_id');
                $table->string('type', 40);
                $table->json('content')->nullable();
                $table->json('content_i18n')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->unsignedSmallInteger('schema_version')->default(1);
                $table->timestamps();

                $table->index('company_id', 'company_showcase_sections_company_index');
                $table->index(['showcase_id', 'sort_order'], 'company_showcase_sections_showcase_order_index');
            });
        }

        // ── BC-27 SHOWCASE (#6872) — showcase_media ─────────────────────────────────
        if (! Schema::hasTable($this->moduleTable('showcase_media'))) {
            Schema::create($this->moduleTable('showcase_media'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('showcase_id');
                $table->unsignedBigInteger('section_id')->nullable();
                $table->string('kind', 20);
                $table->string('original_name', 255);
                $table->string('file_name', 255);
                $table->string('mime_type', 120);
                $table->string('extension', 12);
                $table->unsignedBigInteger('size');
                $table->string('disk', 40)->default('local');
                $table->string('path', 512);
                $table->timestamps();

                $table->index('company_id', 'showcase_media_company_index');
                $table->index(['showcase_id', 'kind'], 'showcase_media_showcase_kind_index');
                $table->index('section_id', 'showcase_media_section_index');
            });
        }

        // ── BC-19 DEVICE (#7427) — camera_events / camera_alerts ────────────────────
        // Parité fixture ↔ migrations tenant (garde #5443) : la migration
        // `2026_09_15_000002_7427_create_camera_event_alert_tables.php` crée ces
        // deux tables ; sans entrée ici, tout test utilisant CreatesMvpSchema
        // échoue en « relation ... does not exist » (#5418).
        if (! Schema::hasTable($this->moduleTable('camera_events'))) {
            Schema::create($this->moduleTable('camera_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('camera_id');

                $table->string('type', 40);           // motion|person|vehicle|line_crossing|tamper
                $table->string('severity', 12);       // info|warning|high|critical
                $table->dateTime('detected_at');
                $table->string('snapshot_path', 255)->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'camera_id', 'detected_at'], 'camera_events_company_camera_detected_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('camera_alerts'))) {
            Schema::create($this->moduleTable('camera_alerts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('camera_id');
                $table->unsignedBigInteger('camera_event_id')->nullable();

                $table->string('type', 40);
                $table->string('severity', 12);
                $table->string('alert_key', 120);
                $table->jsonb('payload');
                $table->string('status', 16)->default('open'); // open|acknowledged|resolved

                $table->unsignedInteger('acknowledged_by')->nullable();
                $table->dateTime('acknowledged_at')->nullable();
                $table->unsignedInteger('resolved_by')->nullable();
                $table->dateTime('resolved_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'alert_key'], 'camera_alerts_key_unique');
                $table->index(['company_id', 'status'], 'camera_alerts_company_status_idx');
                $table->index('camera_event_id', 'camera_alerts_event_idx');
            });
        }

        // ── BC-33 FUNDRAISING (#8379, FUND-070) — fundraising_settings ─────
        // Parité fixture ↔ migration tenant (garde #5443) : migration
        // 2026_10_11_000100_8379_create_fundraising_settings_table — mêmes
        // colonnes, sans FK (style fixture, les vraies migrations couvrent
        // les contraintes via RefreshTenantDatabase).
        if (! Schema::hasTable($this->moduleTable('fundraising_settings'))) {
            Schema::create($this->moduleTable('fundraising_settings'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->json('enabled_methods');
                $table->decimal('default_min_amount', 15, 2)->nullable();
                $table->decimal('default_max_amount', 15, 2)->nullable();
                $table->json('default_suggested_amounts')->nullable();
                $table->boolean('allow_anonymous')->default(true);
                $table->boolean('allow_messages')->default(true);
                $table->boolean('show_supporters')->default(true);
                $table->timestamps();

                $table->unique('company_id', 'fundraising_settings_company_unique');
            });
        }

        // BC-38 PAIEMENTS (#8680/#8685/#8692) — socle de paiement interne.
        // Miroir des migrations tenant 2026_10_18_000001/000002/000003 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('payment_wallets'))) {
            Schema::create($this->moduleTable('payment_wallets'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('owner_type', 20);
                $table->string('owner_id', 64);
                $table->char('currency', 3);
                $table->jsonb('metadata')->nullable();
                $table->timestampsTz();

                $table->unique(['company_id', 'owner_type', 'owner_id', 'currency'], 'payment_wallets_owner_currency_unique');
                $table->index(['company_id', 'currency']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_transactions'))) {
            Schema::create($this->moduleTable('payment_transactions'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('type', 30);
                $table->string('status', 20)->default('pending');
                $table->unsignedBigInteger('provider_instance_id')->nullable();
                $table->unsignedBigInteger('wallet_id')->nullable();
                $table->unsignedBigInteger('counterparty_wallet_id')->nullable();
                $table->bigInteger('amount');
                $table->bigInteger('fee_amount')->default(0);
                $table->char('currency', 3);
                $table->string('idempotency_key', 120);
                $table->string('external_reference', 190)->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestampsTz();

                $table->unique(['company_id', 'idempotency_key'], 'payment_transactions_idempotency_unique');
                $table->index(['company_id', 'status']);
                $table->index(['company_id', 'created_at']);
                $table->index(['company_id', 'type']);
                $table->index('provider_instance_id');
                $table->index('external_reference');
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_ledger_entries'))) {
            Schema::create($this->moduleTable('payment_ledger_entries'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('wallet_id');
                $table->string('direction', 6);
                $table->bigInteger('amount');
                $table->char('currency', 3);
                $table->unsignedBigInteger('transaction_id')->nullable();
                $table->uuid('transfer_group_id');
                $table->string('reference', 190)->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->index(['company_id', 'wallet_id', 'created_at']);
                $table->index('transfer_group_id');
                $table->index('transaction_id');
                $table->index(['company_id', 'currency']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_provider_instances'))) {
            Schema::create($this->moduleTable('payment_provider_instances'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('type_code', 60);
                $table->string('display_name', 120);
                $table->jsonb('countries')->nullable();
                $table->jsonb('currencies')->nullable();
                $table->string('status', 20)->default('inactive');
                $table->text('config')->nullable();
                $table->integer('priority')->default(100);
                $table->timestampsTz();

                $table->index(['type_code', 'status']);
                $table->index(['status', 'priority']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_fee_rules'))) {
            Schema::create($this->moduleTable('payment_fee_rules'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('operation_type', 30);
                $table->unsignedBigInteger('provider_instance_id')->nullable();
                $table->string('mode', 20);
                $table->bigInteger('value');
                $table->char('currency', 3)->nullable();
                $table->bigInteger('min_amount')->nullable();
                $table->bigInteger('max_amount')->nullable();
                $table->integer('priority')->default(100);
                $table->timestampsTz();

                $table->index(['company_id', 'operation_type']);
                $table->index('provider_instance_id');
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_webhook_endpoints'))) {
            Schema::create($this->moduleTable('payment_webhook_endpoints'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('provider_instance_id');
                $table->string('token', 64)->unique('payment_webhook_endpoints_token_unique');
                $table->string('path', 190);
                $table->text('secret_signature')->nullable();
                $table->string('status', 20)->default('active');
                $table->timestampsTz();

                $table->index(['provider_instance_id', 'status']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('payment_reconciliations'))) {
            Schema::create($this->moduleTable('payment_reconciliations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('provider_instance_id');
                $table->char('currency', 3);
                $table->bigInteger('declared_balance');
                $table->bigInteger('computed_balance');
                $table->bigInteger('difference');
                $table->string('status', 20);
                $table->timestampTz('checked_at');
                $table->jsonb('metadata')->nullable();
                $table->timestampsTz();

                $table->index(['company_id', 'provider_instance_id', 'currency']);
                $table->index(['company_id', 'status']);
                $table->index(['company_id', 'checked_at']);
            });
        }

        // #8725 (BC-17 PAGES) — dossiers de verification, pieces privees, codes
        // SMS. Miroir des migrations 2026_10_27_000600_8725 (garde #5443) :
        // livrees par #8725/#8726 sans mise a jour de la fixture, ce qui faisait
        // echouer `Hygiene Guards` sur TOUTES les PR et renvoyait
        // `relation "page_verification_requests" does not exist` aux tests qui
        // passent par CreatesMvpSchema.
        if (! Schema::hasTable($this->moduleTable('page_verification_requests'))) {
            Schema::create($this->moduleTable('page_verification_requests'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('page_id');
                $table->string('method', 20);
                $table->string('status', 20)->default('open');
                $table->string('submitted_by', 190)->nullable();
                $table->timestampTz('submitted_at')->nullable();
                $table->string('decided_by', 190)->nullable();
                $table->timestampTz('decided_at')->nullable();
                $table->string('decision_reason', 40)->nullable();
                $table->unsignedSmallInteger('evidence_count')->default(0);
                $table->timestamps();

                $table->index('company_id', 'pvr_company_index');
                $table->index(['page_id', 'status'], 'pvr_page_status_index');
                $table->index(['page_id', 'created_at'], 'pvr_page_created_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('page_verification_evidence'))) {
            Schema::create($this->moduleTable('page_verification_evidence'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('request_id');
                $table->string('kind', 40);
                $table->string('storage_disc', 40)->default('local');
                $table->string('storage_path', 500);
                $table->string('content_hash', 64);
                $table->string('mime_type', 100);
                $table->unsignedBigInteger('size_bytes');
                $table->timestampTz('retention_until');
                $table->timestampTz('created_at')->useCurrent();

                $table->index('company_id', 'pve_company_index');
                $table->index('request_id', 'pve_request_index');
                $table->index('retention_until', 'pve_retention_index');
                $table->unique(['request_id', 'content_hash'], 'pve_request_hash_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('page_verification_codes'))) {
            Schema::create($this->moduleTable('page_verification_codes'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('request_id');
                $table->string('phone_e164', 20);
                $table->string('code_hash', 64);
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->unsignedSmallInteger('max_attempts')->default(5);
                $table->timestampTz('expires_at');
                $table->timestampTz('cooldown_until')->nullable();
                $table->timestampTz('consumed_at')->nullable();
                $table->timestampTz('created_at')->useCurrent();

                $table->index('company_id', 'pvc_company_index');
                $table->index(['request_id', 'created_at'], 'pvc_request_created_index');
                $table->index('phone_e164', 'pvc_phone_index');
            });
        }

        // #8726 (BC-17 PAGES) — domaines personnalises des Pages. Miroir de la
        // migration 2026_10_27_000700_8726 (garde #5443). `host` est unique
        // GLOBALEMENT : la contrainte est en base, pas dans un chemin applicatif.
        // La cle etrangere vers `pages` est volontairement omise ici : la fixture
        // ne garantit pas l'ordre de creation des tables du module Pages, et une
        // FK non satisfaite ferait echouer la construction du schema de test.
        if (! Schema::hasTable($this->moduleTable('page_custom_domains'))) {
            Schema::create($this->moduleTable('page_custom_domains'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('page_id');
                $table->string('host', 253);
                $table->string('status', 24)->default('pending_dns');
                $table->string('provider', 40)->default('vercel');
                $table->string('provider_reference', 190)->nullable();
                $table->string('certificate_status', 24)->nullable();
                $table->timestampTz('certificate_expires_at')->nullable();
                $table->timestampTz('verified_at')->nullable();
                $table->timestampTz('last_checked_at')->nullable();
                $table->timestampTz('removed_at')->nullable();
                $table->unsignedInteger('check_attempts')->default(0);
                $table->string('last_error', 500)->nullable();
                $table->jsonb('dns_instructions')->nullable();
                $table->boolean('is_apex')->default(false);
                $table->boolean('is_wildcard')->default(false);
                $table->timestampsTz();

                $table->unique('host', 'page_custom_domains_host_unique');
                $table->unique(['page_id', 'host'], 'page_custom_domains_page_host_unique');
                $table->index(['company_id', 'status'], 'page_custom_domains_company_status_index');
                $table->index(['status', 'certificate_expires_at'], 'page_custom_domains_serving_index');
            });
        }

        // BIO-003 (#6764) — gabarits biométriques tenant-scoped.
        // Miroir EXACT de la migration tenant
        // 2026_09_02_000200_6764_create_biometric_enrollments_table.
        //
        // Issue #9115 : cette table manquait à la fixture alors que la garde
        // `canonicalSchemaReady()` (RefreshTenantDatabase) ne la comptait pas
        // parmi ses sentinelles. Un worker qui enchaînait une classe
        // `CreatesMvpSchema` puis une classe `RefreshTenantDatabase` déclarait
        // la base « canonique prête » sur un schéma partiel → la re-migration
        // était sautée → `KioskEnrollmentController::resolveEnrollment()`
        // levait 42P01 `relation "biometric_enrollments" does not exist`, puis
        // 25P02 en cascade sur tout le reste du fichier. Le job Backend ne
        // rendait donc jamais de verdict (timeout 5 h).
        if (! Schema::hasTable($this->moduleTable('biometric_enrollments'))) {
            Schema::create($this->moduleTable('biometric_enrollments'), function (Blueprint $table): void {
                $table->increments('id');
                $table->uuid('company_id');
                $table->unsignedInteger('employee_id');
                $table->string('method', 20);
                $table->string('status', 20)->default('pending');
                $table->unsignedSmallInteger('version')->default(1);
                $table->unsignedSmallInteger('template_key_version')->default(1);
                $table->text('template');
                $table->string('provider', 60)->nullable();
                $table->string('correlation_id', 100)->nullable();
                $table->string('enrolled_via', 20)->default('kiosk');
                $table->unsignedInteger('created_by_employee_id')->nullable();
                $table->unsignedInteger('activated_by_employee_id')->nullable();
                $table->unsignedInteger('revoked_by_employee_id')->nullable();
                $table->timestampTz('enrolled_at')->nullable();
                $table->timestampTz('revoked_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'employee_id']);
                $table->index(['company_id', 'status']);
                $table->index(['employee_id', 'method', 'status']);
            });

            // Un seul enrôlement ACTIF par employé et méthode (BIO-002).
            DB::statement(
                'CREATE UNIQUE INDEX IF NOT EXISTS biometric_enrollments_one_active_per_employee_method '
                ."ON biometric_enrollments (company_id, employee_id, method) WHERE status = 'active'"
            );
        }

        // BIO-008 (#6773) — journal d'audit biométrique (aucun gabarit, aucun
        // secret). Miroir de la migration tenant
        // 2026_09_02_000203_6773_create_biometric_audit_logs_table.
        if (! Schema::hasTable($this->moduleTable('biometric_audit_logs'))) {
            Schema::create($this->moduleTable('biometric_audit_logs'), function (Blueprint $table): void {
                $table->increments('id');
                $table->uuid('company_id');
                $table->unsignedInteger('employee_id')->nullable();
                $table->unsignedInteger('kiosk_id')->nullable();
                $table->unsignedInteger('site_id')->nullable();
                $table->unsignedInteger('actor_employee_id')->nullable();
                $table->string('event', 60);
                $table->string('method', 20)->nullable();
                $table->string('result_code', 60)->nullable();
                $table->string('correlation_id', 100)->nullable();
                $table->string('device_code_hash', 80)->nullable();
                $table->json('context')->nullable();
                $table->timestampTz('occurred_at')->useCurrent();
                $table->timestamps();

                $table->index(['company_id', 'event']);
                $table->index(['company_id', 'employee_id', 'occurred_at']);
                $table->index(['company_id', 'kiosk_id', 'occurred_at']);
                $table->index(['company_id', 'correlation_id']);
            });
        }

        // BC-40 LIBRARY (mission Leopardo Library) — bibliothèque numérique.
        // Miroir de la migration 2026_11_08_000100_9200 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('library_categories'))) {
            Schema::create($this->moduleTable('library_categories'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('name', 120);
                $table->string('slug', 130);
                $table->string('icon', 40)->nullable();
                $table->smallInteger('position')->default(0);
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'library_categories_company_slug_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('library_authors'))) {
            Schema::create($this->moduleTable('library_authors'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('name', 150);
                $table->string('slug', 160);
                $table->text('bio')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'library_authors_company_slug_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('library_collections'))) {
            Schema::create($this->moduleTable('library_collections'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('name', 150);
                $table->string('slug', 160);
                $table->text('description')->nullable();
                $table->smallInteger('position')->default(0);
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'library_collections_company_slug_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('library_resources'))) {
            Schema::create($this->moduleTable('library_resources'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('category_id')->nullable();
                $table->unsignedBigInteger('author_id')->nullable();
                $table->unsignedBigInteger('collection_id')->nullable();
                $table->string('title', 200);
                $table->string('slug', 210);
                $table->text('description')->nullable();
                $table->text('excerpt')->nullable();
                $table->string('document_type', 20)->default('book');
                $table->char('language', 2)->default('fr');
                $table->string('access_model', 20)->default('free');
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('price_minor')->default(0);
                $table->char('currency', 3)->default('EUR');
                $table->string('publisher', 150)->nullable();
                $table->smallInteger('published_year')->nullable();
                $table->unsignedInteger('pages')->nullable();
                $table->string('license_id', 60)->default('proprietary');
                $table->string('rights_holder', 200)->nullable();
                $table->boolean('allow_download')->default(false);
                $table->boolean('allow_redistribution')->default(false);
                $table->json('geo_restrictions')->nullable();
                $table->string('file_key', 300)->nullable();
                $table->string('file_format', 20)->nullable();
                $table->unsignedBigInteger('file_size')->nullable();
                $table->boolean('featured')->default(false);
                $table->boolean('is_new')->default(false);
                $table->unsignedBigInteger('created_by')->nullable();
                $table->unsignedBigInteger('published_by')->nullable();
                $table->timestamp('published_at')->nullable();
                $table->json('meta')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'library_resources_company_slug_unique');
                $table->index(['company_id', 'status'], 'library_resources_company_status_idx');
                $table->index(['company_id', 'category_id'], 'library_resources_company_category_idx');
                $table->index(['company_id', 'access_model'], 'library_resources_company_access_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('library_reports'))) {
            Schema::create($this->moduleTable('library_reports'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('resource_id');
                $table->string('reason', 40);
                $table->text('details')->nullable();
                $table->string('reporter_email', 200)->nullable();
                $table->string('status', 20)->default('open');
                $table->timestamps();

                $table->index(['resource_id', 'status'], 'library_reports_resource_status_idx');
            });
        }

        // Lot comptable #9367-#9378 — la garde #5443 exige toute migration
        // tenant récente ici : sans ces tables, les tests utilisant
        // CreatesMvpSchema échouent en `relation "accounting_*" does not exist`
        // (42P01, régression #5418). Schémas identiques aux migrations
        // 2026_11_10_001000_9370, _001100_9369, _003000_9376, _004000_9378
        // et _005000_9375.
        if (! Schema::hasTable($this->moduleTable('accounting_journals'))) {
            Schema::create($this->moduleTable('accounting_journals'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 6);
                $table->string('label', 120);
                $table->string('type', 20);
                $table->string('default_account_code', 20)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_journals_company_code_unique');
                $table->index(['company_id', 'type']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('accounting_manual_entries'))) {
            Schema::create($this->moduleTable('accounting_manual_entries'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->uuid('manual_ref');
                $table->date('entry_date');
                $table->char('period', 7);
                $table->string('journal_code', 6)->nullable();
                $table->string('piece', 64);
                $table->string('description', 500)->nullable();
                $table->string('created_by', 255)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'piece'], 'manual_entries_company_piece_unique');
                $table->index(['company_id', 'period']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('accounting_tax_rates'))) {
            Schema::create($this->moduleTable('accounting_tax_rates'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('label', 120);
                $table->decimal('rate', 7, 4);
                $table->char('country', 2)->nullable();
                $table->string('kind', 20)->default('standard');
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_tax_rates_company_code_unique');
                $table->index(['company_id', 'is_active']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('accounting_cost_centers'))) {
            Schema::create($this->moduleTable('accounting_cost_centers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('label', 120);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_cost_centers_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('accounting_budgets'))) {
            Schema::create($this->moduleTable('accounting_budgets'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('cost_center_id')->nullable();
                $table->unsignedSmallInteger('year');
                $table->string('account_prefix', 10)->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('label', 120)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'year']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('accounting_fixed_assets'))) {
            Schema::create($this->moduleTable('accounting_fixed_assets'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('label', 180);
                $table->date('in_service_date');
                $table->decimal('acquisition_cost', 15, 2);
                $table->decimal('residual_value', 15, 2)->default(0);
                $table->unsignedSmallInteger('useful_life_months');
                $table->string('method', 20)->default('linear');
                $table->char('currency', 3)->nullable();
                $table->string('status', 20)->default('active');
                $table->date('disposed_on')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_fixed_assets_company_code_unique');
                $table->index(['company_id', 'status']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('accounting_depreciations'))) {
            Schema::create($this->moduleTable('accounting_depreciations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('fixed_asset_id')->index();
                $table->string('period', 7);
                $table->date('entry_date');
                $table->decimal('amount', 15, 2);
                $table->decimal('accumulated_after', 15, 2);
                $table->decimal('net_book_value_after', 15, 2);
                $table->char('currency', 3)->nullable();
                $table->unsignedBigInteger('journal_entry_source_id')->nullable();
                $table->timestamps();

                $table->unique(['fixed_asset_id', 'period'], 'accounting_depreciations_asset_period_unique');
                $table->index(['company_id', 'period']);
            });
        }

        // BC-41 (#9578) — enseigne d'un tenant, multi-instances.
        // La garde #5443 exige toute migration tenant recente ici : sans cette
        // table, les tests qui passent par CreatesMvpSchema echouent en
        // `relation "brands" does not exist` (42P01). Schema identique a
        // 2026_11_17_000100_9578_create_brands_table (index partiels et CHECK
        // exerces par la migration reelle, pas reproduits ici).
        if (! Schema::hasTable($this->moduleTable('brands'))) {
            Schema::create($this->moduleTable('brands'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('slug', 160);
                $table->string('name', 120);
                $table->string('vertical', 40)->default('generic');
                $table->string('status', 20)->default('draft');
                $table->timestampTz('published_at')->nullable();
                $table->boolean('is_default')->default(false);
                $table->jsonb('palette')->nullable();
                $table->jsonb('identity')->nullable();
                $table->jsonb('surface')->nullable();
                $table->string('host', 190)->nullable();
                $table->timestampTz('suspended_at')->nullable();
                $table->string('suspension_reason', 40)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'slug'], 'brands_company_slug_unique');
                $table->index('company_id', 'brands_company_index');
                $table->index(['status', 'vertical'], 'brands_status_vertical_index');
            });
        }

        // #9925 (BC-14 INTEGRATION) — suivi des tokens consommés par connexion
        // IA. Miroir de la migration tenant
        // 2026_11_25_000200_9925_create_connector_ai_usage_table : une ligne par
        // (connexion, mois), compteurs cumulés. Sans cette table, les tests
        // Connecteurs passant par CreatesMvpSchema exploseraient en 42P01
        // (régression #5418).
        if (! Schema::hasTable($this->moduleTable('connector_ai_usage'))) {
            Schema::create($this->moduleTable('connector_ai_usage'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('connection_id')->index();
                $table->string('period', 7)->index();
                $table->unsignedBigInteger('input_tokens')->default(0);
                $table->unsignedBigInteger('output_tokens')->default(0);
                $table->unsignedBigInteger('total_tokens')->default(0);
                $table->timestamps();

                $table->unique(['connection_id', 'period'], 'connector_ai_usage_connection_period_unique');
                $table->index(['company_id', 'connection_id', 'period'], 'connector_ai_usage_lookup_idx');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_workshops'))) {
            Schema::create($this->moduleTable('production_workshops'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('name', 190);
                $table->string('code', 40)->nullable();
                $table->string('location', 190)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['company_id', 'is_active'], 'production_workshops_company_active_index');
                $table->unique(['company_id', 'code'], 'production_workshops_company_code_unique');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_suppliers'))) {
            Schema::create($this->moduleTable('production_suppliers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('name', 190);
                $table->string('contact_name', 190)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 190)->nullable();
                $table->string('address', 255)->nullable();
                $table->text('notes')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->index(['company_id', 'is_active'], 'production_suppliers_company_active_index');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_producer_profiles'))) {
            Schema::create($this->moduleTable('production_producer_profiles'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('employee_id');
                $table->boolean('is_active')->default(true);
                $table->timestamp('declared_at')->nullable();
                $table->timestamps();

                // Un employe ne se declare qu'une fois : la contrainte est
                // portee par la base, pas seulement par l'action.
                $table->unique(['company_id', 'employee_id'], 'production_producer_profiles_company_employee_unique');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_order_requests'))) {
            Schema::create($this->moduleTable('production_order_requests'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('reference', 40);
                $table->string('source', 20)->default('public_space');
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_label', 190);
                $table->decimal('quantity', 15, 3)->default(1);
                $table->string('customer_name', 190)->nullable();
                $table->string('customer_phone', 40)->nullable();
                $table->string('customer_email', 190)->nullable();
                $table->text('notes')->nullable();
                $table->string('status', 30)->default('received');
                $table->string('idempotency_key', 120)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'production_order_requests_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'production_order_requests_company_idem_unique');
                $table->index(['company_id', 'status'], 'production_order_requests_company_status_index');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_work_orders'))) {
            Schema::create($this->moduleTable('production_work_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('reference', 40);
                $table->unsignedBigInteger('order_request_id')->nullable();
                $table->unsignedBigInteger('workshop_id')->nullable();
                $table->unsignedBigInteger('product_id')->nullable();
                $table->string('product_label', 190);
                $table->decimal('quantity', 15, 3)->default(1);
                $table->string('status', 30)->default('planned');
                $table->unsignedInteger('required_tasks_total')->default(0);
                $table->unsignedInteger('required_tasks_done')->default(0);
                $table->timestamp('due_at')->nullable();
                $table->timestamp('started_at')->nullable();
                $table->timestamp('released_at')->nullable();
                $table->timestamp('delivered_at')->nullable();
                $table->string('cancellation_reason', 255)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'production_work_orders_company_reference_unique');
                $table->index(['company_id', 'status'], 'production_work_orders_company_status_index');
                $table->index(['company_id', 'workshop_id', 'status'], 'production_work_orders_company_workshop_status_index');
                $table->index(['company_id', 'order_request_id'], 'production_work_orders_company_request_index');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_tasks'))) {
            Schema::create($this->moduleTable('production_tasks'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('work_order_id');
                $table->string('label', 190);
                $table->string('kind', 30)->default('transformation');
                $table->string('status', 20)->default('todo');
                $table->boolean('is_required')->default(true);
                $table->unsignedBigInteger('assigned_employee_id')->nullable();
                $table->decimal('estimated_hours', 8, 2)->nullable();
                $table->timestamp('due_at')->nullable();
                $table->timestamp('completed_at')->nullable();
                $table->unsignedBigInteger('completed_by')->nullable();
                $table->text('note')->nullable();
                $table->unsignedInteger('position')->default(0);
                $table->timestamps();

                $table->index(['company_id', 'work_order_id'], 'production_tasks_company_work_order_index');
                $table->index(['company_id', 'assigned_employee_id', 'status'], 'production_tasks_company_employee_status_index');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_material_requirements'))) {
            Schema::create($this->moduleTable('production_material_requirements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('work_order_id');
                $table->string('material_label', 190);
                $table->string('material_sku', 80)->nullable();
                $table->decimal('quantity_required', 15, 3);
                $table->decimal('quantity_available', 15, 3)->default(0);
                $table->decimal('quantity_covered', 15, 3)->default(0);
                $table->string('unit', 20)->default('unit');
                $table->string('status', 30)->default('missing');
                $table->unsignedBigInteger('material_order_id')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'work_order_id'], 'production_material_requirements_company_work_order_index');
                $table->index(['company_id', 'status'], 'production_material_requirements_company_status_index');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_material_orders'))) {
            Schema::create($this->moduleTable('production_material_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('reference', 40);
                $table->unsignedBigInteger('work_order_id');
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('status', 20)->default('draft');
                $table->timestamp('expected_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->string('idempotency_key', 120)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'production_material_orders_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'production_material_orders_company_idem_unique');
                $table->index(['company_id', 'work_order_id'], 'production_material_orders_company_work_order_index');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_material_order_lines'))) {
            Schema::create($this->moduleTable('production_material_order_lines'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('material_order_id');
                $table->unsignedBigInteger('material_requirement_id')->nullable();
                $table->string('material_label', 190);
                $table->decimal('quantity', 15, 3);
                $table->string('unit', 20)->default('unit');
                $table->unsignedBigInteger('unit_cost_minor')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'material_order_id'], 'production_material_order_lines_company_order_index');
            });
        }

        // BC-42 PRODUCTION (#10051) — miroir de la migration tenant
        // 2026_11_29_000100_10051_create_production_tables. Sans cette table,
        // les tests passant par CreatesMvpSchema explosent en 42P01
        // (regression #5418).
        if (! Schema::hasTable($this->moduleTable('production_quality_checks'))) {
            Schema::create($this->moduleTable('production_quality_checks'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('work_order_id');
                $table->string('result', 20)->default('pending');
                $table->decimal('checked_quantity', 15, 3)->default(0);
                $table->decimal('rejected_quantity', 15, 3)->default(0);
                $table->string('defect_reason', 255)->nullable();
                $table->unsignedBigInteger('checked_by')->nullable();
                $table->timestamp('checked_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'work_order_id', 'result'], 'production_quality_checks_company_order_result_index');
            });
        }

        // BC-43 SALON (#10238) — miroir de la migration tenant
        // 2026_12_05_001001_10238_create_salon_core_tables. Sans ces tables,
        // tout test passant par CreatesMvpSchema explose en 42P01
        // (regression #5418, garde #5443).
        if (! Schema::hasTable($this->moduleTable('salon_profiles'))) {
            Schema::create($this->moduleTable('salon_profiles'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('user_id');
                $table->string('user_type', 16)->default('user');
                $table->string('role', 16)->default('client');
                $table->string('full_name', 160);
                $table->string('phone', 40)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_profiles_id_company_unique');
                $table->unique(['company_id', 'user_type', 'user_id'], 'salon_profiles_company_user_unique');
                $table->index(['company_id', 'role'], 'salon_profiles_company_role_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_services'))) {
            Schema::create($this->moduleTable('salon_services'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('duration_min')->default(30);
                $table->unsignedInteger('price_cents')->default(0);
                $table->boolean('active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_services_id_company_unique');
                $table->index(['company_id', 'active', 'sort_order'], 'salon_services_company_active_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_staff_members'))) {
            Schema::create($this->moduleTable('salon_staff_members'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('name', 160);
                $table->string('title', 80)->nullable();
                $table->text('bio')->nullable();
                $table->string('color', 16)->default('#B87333');
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_staff_members_id_company_unique');
                $table->index(['company_id', 'active'], 'salon_staff_members_company_active_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_staff_invites'))) {
            Schema::create($this->moduleTable('salon_staff_invites'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('email', 160);
                $table->string('name', 160);
                $table->string('role', 16)->default('staff');
                $table->timestampTz('accepted_at')->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_staff_invites_id_company_unique');
                $table->unique(['company_id', 'email'], 'salon_staff_invites_company_email_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_hours'))) {
            Schema::create($this->moduleTable('salon_hours'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedTinyInteger('weekday');
                $table->unsignedSmallInteger('open_min')->default(540);
                $table->unsignedSmallInteger('close_min')->default(1140);
                $table->boolean('closed')->default(false);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_hours_id_company_unique');
                $table->unique(['company_id', 'weekday'], 'salon_hours_company_weekday_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_time_off'))) {
            Schema::create($this->moduleTable('salon_time_off'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->timestampTz('start_at');
                $table->timestampTz('end_at');
                $table->string('reason', 160)->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_time_off_id_company_unique');
                $table->index(['company_id', 'start_at', 'end_at'], 'salon_time_off_company_window_idx');
            });
        }

        // BC-17 RETAIL (#10161) — miroir de la migration tenant
        // 2026_12_04_000400_10161_create_retail_supply_chain_tables.
        if (! Schema::hasTable($this->moduleTable('retail_suppliers'))) {
            Schema::create($this->moduleTable('retail_suppliers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 160);
                $table->string('contact_name', 120)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->string('email', 160)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('tax_id', 60)->nullable();
                $table->string('payment_terms', 120)->nullable();
                $table->string('status', 20)->default('active');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'name'], 'retail_suppliers_company_name_idx');
                $table->index(['company_id', 'status'], 'retail_suppliers_company_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_units'))) {
            Schema::create($this->moduleTable('retail_units'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 20);
                $table->string('label', 60);
                $table->decimal('conversion_factor', 12, 3)->default(1);
                $table->boolean('is_base')->default(false);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'retail_units_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_purchase_orders'))) {
            Schema::create($this->moduleTable('retail_purchase_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('supplier_id');
                $table->string('reference', 40);
                $table->string('status', 30)->default('draft');
                $table->timestamp('expected_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->unsignedBigInteger('total_minor')->nullable();
                $table->char('currency', 3)->default('XOF');
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'retail_purchase_orders_company_reference_unique');
                $table->index(['company_id', 'supplier_id'], 'retail_purchase_orders_company_supplier_idx');
                $table->index(['company_id', 'location_id', 'status'], 'retail_purchase_orders_company_location_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_purchase_order_items'))) {
            Schema::create($this->moduleTable('retail_purchase_order_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3);
                $table->decimal('received_quantity', 12, 3)->default(0);
                $table->unsignedBigInteger('unit_price_minor');
                $table->unsignedBigInteger('line_total_minor');
                $table->timestamps();

                $table->index(['company_id', 'purchase_order_id'], 'retail_purchase_order_items_company_order_idx');
                $table->unique(['company_id', 'purchase_order_id', 'product_id'], 'retail_purchase_order_items_company_order_product_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_receivings'))) {
            Schema::create($this->moduleTable('retail_receivings'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('purchase_order_id')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('reference', 40);
                $table->string('document_ref', 80)->nullable();
                $table->timestamp('received_at')->useCurrent();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('received_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'retail_receivings_company_reference_unique');
                $table->index(['company_id', 'purchase_order_id'], 'retail_receivings_company_order_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_receiving_items'))) {
            Schema::create($this->moduleTable('retail_receiving_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('receiving_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3);
                $table->unsignedBigInteger('unit_cost_minor')->nullable();
                $table->unsignedBigInteger('movement_id')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'receiving_id'], 'retail_receiving_items_company_receiving_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_inventory_counts'))) {
            Schema::create($this->moduleTable('retail_inventory_counts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->timestamp('counted_at')->useCurrent();
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('counted_by_user_id')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'location_id', 'status'], 'retail_inventory_counts_company_location_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_inventory_count_items'))) {
            Schema::create($this->moduleTable('retail_inventory_count_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('count_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('expected_qty', 12, 3)->nullable();
                $table->decimal('counted_qty', 12, 3)->nullable();
                $table->decimal('variance_qty', 12, 3)->nullable();
                $table->string('reason_code', 30)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'count_id'], 'retail_inventory_count_items_company_count_idx');
                $table->unique(['company_id', 'count_id', 'product_id'], 'retail_inventory_count_items_company_count_product_unique');
            });
        }

        // RESTO-PUB-01 (#10217) — miroir de la migration tenant
        // 2026_12_04_000500_10217_create_restaurant_product_allergens_table.
        if (! Schema::hasTable($this->moduleTable('restaurant_product_allergens'))) {
            Schema::create($this->moduleTable('restaurant_product_allergens'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('product_id');
                $table->string('allergen_code', 40);
                $table->string('presence', 20)->default('contains');
                $table->timestamps();

                $table->unique(
                    ['company_id', 'product_id', 'allergen_code'],
                    'restaurant_product_allergens_company_product_code_unique',
                );
                $table->index(
                    ['company_id', 'product_id'],
                    'restaurant_product_allergens_company_product_idx',
                );
            });
        }

        // BC-44 EVENTS (#10284) -- miroir de la migration tenant
        // 2026_12_05_000100_10284_create_events_tables. Sans ces 9 tables,
        // tout test passant par CreatesMvpSchema explose en 42P01
        // (regression #5418, garde #5443).
        if (! Schema::hasTable($this->moduleTable('events'))) {
            Schema::create($this->moduleTable('events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('slug', 160)->nullable();
                $table->string('title', 190);
                $table->string('type', 30)->default('other');
                $table->string('ticketing_mode', 20)->default('ticket');
                $table->text('description')->nullable();
                $table->text('program')->nullable();
                $table->string('venue_name', 190)->nullable();
                $table->string('venue_address', 255)->nullable();
                $table->string('city', 120)->nullable();
                $table->string('country', 2)->nullable();
                $table->timestamp('starts_at')->nullable();
                $table->timestamp('ends_at')->nullable();
                $table->string('timezone', 64)->default('UTC');
                $table->unsignedInteger('capacity')->nullable();
                $table->string('currency', 3)->default('EUR');
                $table->string('cover_image_path', 255)->nullable();
                $table->string('contact_email', 190)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->string('status', 20)->default('draft');
                $table->boolean('rsvp_public')->default(false);
                $table->timestamp('published_at')->nullable();
                $table->timestamp('archived_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'status'], 'events_company_status_index');
                $table->index(['company_id', 'starts_at'], 'events_company_starts_index');
                $table->unique(['company_id', 'slug'], 'events_company_slug_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_ticket_types'))) {
            Schema::create($this->moduleTable('event_ticket_types'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->bigInteger('price_minor')->default(0);
                $table->string('currency', 3)->default('EUR');
                $table->unsignedInteger('quota')->nullable();
                $table->unsignedInteger('sold_count')->default(0);
                $table->unsignedSmallInteger('max_per_order')->default(10);
                $table->unsignedSmallInteger('min_per_order')->default(1);
                $table->timestamp('sales_start_at')->nullable();
                $table->timestamp('sales_end_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();

                $table->index(['company_id', 'event_id', 'is_active'], 'event_ticket_types_company_event_active_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_ticket_orders'))) {
            Schema::create($this->moduleTable('event_ticket_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('reference', 32);
                $table->string('buyer_name', 190);
                $table->string('buyer_email', 190)->nullable();
                $table->string('buyer_phone', 40)->nullable();
                $table->bigInteger('total_minor')->default(0);
                $table->string('currency', 3)->default('EUR');
                $table->string('status', 20)->default('pending');
                $table->string('payment_method', 20)->default('free');
                $table->string('idempotency_key', 120)->nullable();
                $table->text('notes')->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('cancelled_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'event_ticket_orders_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'event_ticket_orders_company_idempotency_unique');
                $table->index(['company_id', 'event_id', 'status'], 'event_ticket_orders_company_event_status_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_tickets'))) {
            Schema::create($this->moduleTable('event_tickets'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->unsignedBigInteger('order_id');
                $table->unsignedBigInteger('ticket_type_id');
                $table->string('code', 40);
                $table->string('holder_name', 190)->nullable();
                $table->string('status', 20)->default('valid');
                $table->timestamp('checked_in_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'event_tickets_company_code_unique');
                $table->index(['company_id', 'event_id', 'status'], 'event_tickets_company_event_status_index');
                $table->index(['company_id', 'order_id'], 'event_tickets_company_order_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_guests'))) {
            Schema::create($this->moduleTable('event_guests'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('name', 190);
                $table->string('email', 190)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('group_label', 120)->nullable();
                $table->unsignedSmallInteger('seats')->default(1);
                $table->string('rsvp_status', 20)->default('pending');
                $table->text('notes')->nullable();
                $table->string('rsvp_token', 64)->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'event_id', 'rsvp_status'], 'event_guests_company_event_status_index');
                $table->unique(['company_id', 'rsvp_token'], 'event_guests_company_token_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_tasks'))) {
            Schema::create($this->moduleTable('event_tasks'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('title', 190);
                $table->text('description')->nullable();
                $table->string('priority', 20)->default('normal');
                $table->timestamp('due_at')->nullable();
                $table->unsignedBigInteger('assigned_employee_id')->nullable();
                $table->boolean('is_done')->default(false);
                $table->timestamp('completed_at')->nullable();
                $table->unsignedSmallInteger('position')->default(0);
                $table->timestamps();

                $table->index(['company_id', 'event_id', 'is_done'], 'event_tasks_company_event_done_index');
                $table->index(['company_id', 'due_at'], 'event_tasks_company_due_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_budget_lines'))) {
            Schema::create($this->moduleTable('event_budget_lines'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('label', 190);
                $table->string('category', 30)->default('other');
                $table->bigInteger('planned_minor')->default(0);
                $table->bigInteger('actual_minor')->default(0);
                $table->string('currency', 3)->default('EUR');
                $table->unsignedBigInteger('vendor_id')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'event_id', 'category'], 'event_budget_lines_company_event_category_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_vendors'))) {
            Schema::create($this->moduleTable('event_vendors'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('name', 190);
                $table->string('category', 30)->default('other');
                $table->string('contact_name', 190)->nullable();
                $table->string('phone', 40)->nullable();
                $table->string('email', 190)->nullable();
                $table->bigInteger('amount_minor')->default(0);
                $table->string('currency', 3)->default('EUR');
                $table->string('status', 20)->default('prospect');
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'event_id', 'status'], 'event_vendors_company_event_status_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('event_check_ins'))) {
            Schema::create($this->moduleTable('event_check_ins'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->unsignedBigInteger('ticket_id')->nullable();
                $table->string('scanned_code', 60);
                $table->string('result', 30);
                $table->unsignedBigInteger('scanned_by')->nullable();
                $table->timestamp('scanned_at');
                $table->timestamps();

                $table->index(['company_id', 'event_id', 'result'], 'event_check_ins_company_event_result_index');
                $table->index(['company_id', 'ticket_id'], 'event_check_ins_company_ticket_index');
            });
        }

    }

    private function createVerticalParityTables(): void
    {

        if (! Schema::hasTable($this->moduleTable('crm_automations'))) {
            Schema::create($this->moduleTable('crm_automations'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('crm_automation_states'))) {
            Schema::create($this->moduleTable('crm_automation_states'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // Travel (#7734) — travel_distributor_keys manquait à la fixture (guard
        // #5443 rouge sur main, réparé au passage par #7818).
        if (! Schema::hasTable($this->moduleTable('travel_distributor_keys'))) {
            Schema::create($this->moduleTable('travel_distributor_keys'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // HealthManager (BC-31, #7786..#7791) — parité fixture ↔ migrations tenant (#5443).
        if (! Schema::hasTable($this->moduleTable('health_departments'))) {
            Schema::create($this->moduleTable('health_departments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_rooms'))) {
            Schema::create($this->moduleTable('health_rooms'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_beds'))) {
            Schema::create($this->moduleTable('health_beds'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_specialties'))) {
            Schema::create($this->moduleTable('health_specialties'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_practitioners'))) {
            Schema::create($this->moduleTable('health_practitioners'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_practitioner_specialties'))) {
            Schema::create($this->moduleTable('health_practitioner_specialties'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_staff_roles'))) {
            Schema::create($this->moduleTable('health_staff_roles'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // BC-32 HOSPITALITY (HOSP-002 #7944) — référentiel établissements /
        // types de chambres / unités (miroir des migrations tenant 000014).
        if (! Schema::hasTable($this->moduleTable('hospitality_properties'))) {
            Schema::create($this->moduleTable('hospitality_properties'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('hospitality_room_types'))) {
            Schema::create($this->moduleTable('hospitality_room_types'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('hospitality_units'))) {
            Schema::create($this->moduleTable('hospitality_units'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // BC-32 (HOSP-003 #7945) — équipe par établissement (pivot soft delete).
        if (! Schema::hasTable($this->moduleTable('hospitality_property_staff'))) {
            Schema::create($this->moduleTable('hospitality_property_staff'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // BC-32 (HOSP-004 #7946) — réservations.
        if (! Schema::hasTable($this->moduleTable('hospitality_reservations'))) {
            Schema::create($this->moduleTable('hospitality_reservations'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_patients'))) {
            Schema::create($this->moduleTable('health_patients'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_appointments'))) {
            Schema::create($this->moduleTable('health_appointments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_consultations'))) {
            Schema::create($this->moduleTable('health_consultations'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_prescriptions'))) {
            Schema::create($this->moduleTable('health_prescriptions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_prescription_items'))) {
            Schema::create($this->moduleTable('health_prescription_items'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_admissions'))) {
            Schema::create($this->moduleTable('health_admissions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_care_acts'))) {
            Schema::create($this->moduleTable('health_care_acts'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_invoices'))) {
            Schema::create($this->moduleTable('health_invoices'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_invoice_items'))) {
            Schema::create($this->moduleTable('health_invoice_items'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('health_invoice_payments'))) {
            Schema::create($this->moduleTable('health_invoice_payments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_accounting_entries'))) {
            Schema::create($this->moduleTable('edu_accounting_entries'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_admission_followups'))) {
            Schema::create($this->moduleTable('edu_admission_followups'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_class_enrollments'))) {
            Schema::create($this->moduleTable('edu_class_enrollments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_fee_charges'))) {
            Schema::create($this->moduleTable('edu_fee_charges'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_fee_payments'))) {
            Schema::create($this->moduleTable('edu_fee_payments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_fee_types'))) {
            Schema::create($this->moduleTable('edu_fee_types'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_guardian_access_links'))) {
            Schema::create($this->moduleTable('edu_guardian_access_links'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_guardian_access_tokens'))) {
            Schema::create($this->moduleTable('edu_guardian_access_tokens'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_guardian_portal_links'))) {
            Schema::create($this->moduleTable('edu_guardian_portal_links'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_outbox_events'))) {
            Schema::create($this->moduleTable('edu_outbox_events'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('edu_portal_access_logs'))) {
            Schema::create($this->moduleTable('edu_portal_access_logs'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_account_visits'))) {
            Schema::create($this->moduleTable('fuel_account_visits'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_reconciliation_runs'))) {
            Schema::create($this->moduleTable('fuel_reconciliation_runs'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // #7452 — tables restaurées par 2026_09_19_120100 (retirées à tort par
        // la dédup #7572 alors qu'aucune autre migration ne les déclarait).
        if (! Schema::hasTable($this->moduleTable('fuel_deliveries'))) {
            Schema::create($this->moduleTable('fuel_deliveries'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_stock_movements'))) {
            Schema::create($this->moduleTable('fuel_stock_movements'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_stock_reconciliations'))) {
            Schema::create($this->moduleTable('fuel_stock_reconciliations'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_report_exports'))) {
            Schema::create($this->moduleTable('fuel_report_exports'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_report_snapshots'))) {
            Schema::create($this->moduleTable('fuel_report_snapshots'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_stock_daily_openings'))) {
            Schema::create($this->moduleTable('fuel_stock_daily_openings'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('fuel_stock_entries'))) {
            Schema::create($this->moduleTable('fuel_stock_entries'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('restaurant_delivery_app_configs'))) {
            Schema::create($this->moduleTable('restaurant_delivery_app_configs'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('restaurant_public_shop_tokens'))) {
            Schema::create($this->moduleTable('restaurant_public_shop_tokens'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // #7747 (RESTO-902) — avis clients publics : colonnes réelles (et pas un
        // stub minimal) car RestaurantPublicDirectoryController sous-requête
        // branch_id/company_id/status/rating sur cette table.
        if (! Schema::hasTable($this->moduleTable('restaurant_reviews'))) {
            Schema::create($this->moduleTable('restaurant_reviews'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('branch_id');
                $table->string('order_reference', 40);
                $table->unsignedTinyInteger('rating');
                $table->text('comment')->nullable();
                $table->string('author_name', 120);
                $table->string('status', 20)->default('pending');
                // #9713 — réponse publique du restaurateur.
                $table->text('reply')->nullable();
                $table->timestamp('replied_at')->nullable();
                $table->unsignedBigInteger('replied_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'order_reference']);
                $table->index(['branch_id', 'status']);
                $table->index(['company_id', 'status']);
            });
        }

        // #7909 — affectations staff ↔ succursale restaurant : colonnes réelles
        // (unicité + soft delete portées par le service d'affectation).
        if (! Schema::hasTable($this->moduleTable('restaurant_branch_staff'))) {
            Schema::create($this->moduleTable('restaurant_branch_staff'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('branch_id');
                $table->unsignedBigInteger('employee_id');
                $table->string('role', 80)->nullable();
                $table->timestamp('assigned_at')->nullable();
                $table->timestamps();
                $table->softDeletes();

                $table->index(['company_id', 'branch_id']);
                $table->unique(['company_id', 'branch_id', 'employee_id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_advert_positions'))) {
            Schema::create($this->moduleTable('travel_advert_positions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_advert_prices'))) {
            Schema::create($this->moduleTable('travel_advert_prices'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_adverts'))) {
            Schema::create($this->moduleTable('travel_adverts'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_article_categories'))) {
            Schema::create($this->moduleTable('travel_article_categories'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_articles'))) {
            Schema::create($this->moduleTable('travel_articles'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_bookings'))) {
            Schema::create($this->moduleTable('travel_bookings'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_cancellation_policies'))) {
            Schema::create($this->moduleTable('travel_cancellation_policies'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_carrier_api_keys'))) {
            Schema::create($this->moduleTable('travel_carrier_api_keys'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_classes'))) {
            Schema::create($this->moduleTable('travel_classes'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_currency_rates'))) {
            Schema::create($this->moduleTable('travel_currency_rates'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // #7641 — clés API de lecture des distributeurs (TRAVEL-DISTRIBUTION) :
        // miroir des colonnes réelles de la migration tenant 2026_09_20_000200.
        if (! Schema::hasTable($this->moduleTable('travel_distributor_keys'))) {
            Schema::create($this->moduleTable('travel_distributor_keys'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();

                $table->string('name', 120);
                $table->string('api_key_hash', 64);
                $table->json('scopes');
                $table->boolean('enabled')->default(true);
                $table->timestamp('last_used_at')->nullable();
                $table->unsignedBigInteger('usage_count')->default(0);
                $table->timestamp('rotated_at')->nullable();
                $table->timestamp('revoked_at')->nullable();
                $table->unsignedBigInteger('created_by_user_id')->nullable();

                $table->timestamps();

                $table->unique(['company_id', 'api_key_hash']);
                $table->index(['company_id', 'enabled']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_hotels'))) {
            Schema::create($this->moduleTable('travel_hotels'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_loyalty_accounts'))) {
            Schema::create($this->moduleTable('travel_loyalty_accounts'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_loyalty_movements'))) {
            Schema::create($this->moduleTable('travel_loyalty_movements'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_offices'))) {
            Schema::create($this->moduleTable('travel_offices'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_outbox_events'))) {
            Schema::create($this->moduleTable('travel_outbox_events'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                // #8209 — aligne sur la migration de production
                // (2026_08_29_000610_6024) : la colonne payload s'appelle
                // `payload_redacted` (minimisation PII) et il n'y a pas
                // d'agregats. Un stub a 4 colonnes masquait toute divergence.
                $table->string('event_type', 80);
                $table->jsonb('payload_redacted');
                $table->string('status', 20)->default('pending');
                $table->unsignedSmallInteger('attempts')->default(0);
                $table->timestampTz('available_at')->useCurrent();
                $table->text('last_error')->nullable();
                $table->string('idempotency_key', 255);
                $table->timestamps();

                $table->unique(['company_id', 'idempotency_key'], 'travel_outbox_company_key_unique');
                $table->index(['company_id', 'status', 'available_at'], 'travel_outbox_company_status_due_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_payments'))) {
            Schema::create($this->moduleTable('travel_payments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_payment_methods'))) {
            Schema::create($this->moduleTable('travel_payment_methods'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_quiz_answers'))) {
            Schema::create($this->moduleTable('travel_quiz_answers'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_quiz_options'))) {
            Schema::create($this->moduleTable('travel_quiz_options'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_quiz_participations'))) {
            Schema::create($this->moduleTable('travel_quiz_participations'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_quiz_questions'))) {
            Schema::create($this->moduleTable('travel_quiz_questions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_quiz_sites'))) {
            Schema::create($this->moduleTable('travel_quiz_sites'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_quizzes'))) {
            Schema::create($this->moduleTable('travel_quizzes'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_rental_bookings'))) {
            Schema::create($this->moduleTable('travel_rental_bookings'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_rental_vehicles'))) {
            Schema::create($this->moduleTable('travel_rental_vehicles'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_reviews'))) {
            Schema::create($this->moduleTable('travel_reviews'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_round_trips'))) {
            Schema::create($this->moduleTable('travel_round_trips'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_site_contacts'))) {
            Schema::create($this->moduleTable('travel_site_contacts'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_site_photos'))) {
            Schema::create($this->moduleTable('travel_site_photos'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_sites'))) {
            Schema::create($this->moduleTable('travel_sites'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_staff_assignments'))) {
            Schema::create($this->moduleTable('travel_staff_assignments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_stations'))) {
            Schema::create($this->moduleTable('travel_stations'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_webhook_subscriptions'))) {
            Schema::create($this->moduleTable('travel_webhook_subscriptions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_carriers'))) {
            Schema::create($this->moduleTable('travel_carriers'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_routes'))) {
            Schema::create($this->moduleTable('travel_routes'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_trips'))) {
            Schema::create($this->moduleTable('travel_trips'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_tickets'))) {
            Schema::create($this->moduleTable('travel_tickets'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_quotes'))) {
            Schema::create($this->moduleTable('travel_quotes'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // #8544 (TRAVEL-OS) — trace des mises a disposition du billet
        // (emission + reimpressions). Parite stricte avec la migration tenant
        // 2026_10_16_000002_8544 (garde #5443).
        if (! Schema::hasTable($this->moduleTable('travel_ticket_print_events'))) {
            Schema::create($this->moduleTable('travel_ticket_print_events'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('ticket_id');
                $table->unsignedBigInteger('employee_id')->nullable();
                $table->string('channel', 32)->default('api');
                $table->unsignedInteger('reprint_number')->default(0);
                $table->boolean('is_reprint')->default(false);
                $table->timestamps();

                $table->index(['company_id', 'ticket_id']);
                $table->index(['company_id', 'created_at']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_advert_bookings'))) {
            Schema::create($this->moduleTable('travel_advert_bookings'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_carrier_tokens'))) {
            Schema::create($this->moduleTable('travel_carrier_tokens'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_cash_sessions'))) {
            Schema::create($this->moduleTable('travel_cash_sessions'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_cities'))) {
            Schema::create($this->moduleTable('travel_cities'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_comments'))) {
            Schema::create($this->moduleTable('travel_comments'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_corporate_accounts'))) {
            Schema::create($this->moduleTable('travel_corporate_accounts'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_countries'))) {
            Schema::create($this->moduleTable('travel_countries'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_daily_sales'))) {
            Schema::create($this->moduleTable('travel_daily_sales'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_export_assets'))) {
            Schema::create($this->moduleTable('travel_export_assets'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_hotel_rooms'))) {
            Schema::create($this->moduleTable('travel_hotel_rooms'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        // M4 (evaluation leopardo-hr) — inventaire hotelier PAR DATE et
        // reservations. Miroir de la migration tenant
        // 2026_11_23_000101_9800_create_travel_hotel_inventory_tables.
        // Sans ces deux tables, tout test utilisant CreatesMvpSchema echoue en
        // « relation ... does not exist » (regression #5418).
        if (! Schema::hasTable($this->moduleTable('travel_hotel_room_inventories'))) {
            Schema::create($this->moduleTable('travel_hotel_room_inventories'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();

                $table->unsignedBigInteger('room_id');
                $table->date('stay_date');
                $table->unsignedInteger('rooms_total')->default(1);
                $table->unsignedInteger('rooms_booked')->default(0);
                $table->string('status', 20)->default('active');

                $table->timestamps();

                $table->unique(['company_id', 'room_id', 'stay_date'], 'travel_hotel_inventory_company_room_date_unique');
                $table->index(['company_id', 'stay_date'], 'travel_hotel_inventory_company_date_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_hotel_bookings'))) {
            Schema::create($this->moduleTable('travel_hotel_bookings'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();

                $table->string('reference', 40);
                $table->unsignedBigInteger('room_id');
                $table->date('check_in');
                $table->date('check_out');
                $table->unsignedInteger('rooms')->default(1);
                $table->unsignedInteger('nights');
                $table->unsignedInteger('total_amount_minor');
                $table->char('currency', 3);
                $table->string('status', 20)->default('pending');
                $table->string('idempotency_key', 255);

                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'travel_hotel_bookings_company_reference_unique');
                $table->unique(['company_id', 'idempotency_key'], 'travel_hotel_bookings_company_idempotency_unique');
                $table->index(['company_id', 'room_id', 'check_in'], 'travel_hotel_bookings_company_room_checkin_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_likes'))) {
            Schema::create($this->moduleTable('travel_likes'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_loyalty_entries'))) {
            Schema::create($this->moduleTable('travel_loyalty_entries'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_loyalty_rewards'))) {
            Schema::create($this->moduleTable('travel_loyalty_rewards'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_notification_consents'))) {
            Schema::create($this->moduleTable('travel_notification_consents'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_notification_logs'))) {
            Schema::create($this->moduleTable('travel_notification_logs'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_public_shop_tokens'))) {
            Schema::create($this->moduleTable('travel_public_shop_tokens'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_ratings'))) {
            Schema::create($this->moduleTable('travel_ratings'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_refunds'))) {
            Schema::create($this->moduleTable('travel_refunds'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_rental_vehicle_images'))) {
            Schema::create($this->moduleTable('travel_rental_vehicle_images'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_report_exports'))) {
            Schema::create($this->moduleTable('travel_report_exports'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_route_stops'))) {
            Schema::create($this->moduleTable('travel_route_stops'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_sales_settlements'))) {
            Schema::create($this->moduleTable('travel_sales_settlements'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_shares'))) {
            Schema::create($this->moduleTable('travel_shares'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_tourist_sites'))) {
            Schema::create($this->moduleTable('travel_tourist_sites'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_trip_occupancy'))) {
            Schema::create($this->moduleTable('travel_trip_occupancy'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_trip_prices'))) {
            Schema::create($this->moduleTable('travel_trip_prices'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_trip_seats'))) {
            Schema::create($this->moduleTable('travel_trip_seats'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('travel_vehicles'))) {
            Schema::create($this->moduleTable('travel_vehicles'), function (Blueprint $table): void {
                $table->bigIncrements('id');
                $table->uuid('company_id')->index();
                $table->timestamps();

                $table->index(['company_id', 'id']);
            });
        }
    }

    private function dropMvpTables(): void
    {
        if (DB::getDriverName() === 'pgsql') {
            return;
        }

        $cascade = DB::getDriverName() === 'pgsql' ? ' CASCADE' : '';

        DB::statement('DROP TABLE IF EXISTS "user_invitations"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "public_device_tokens"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "marketing_leads"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "platform_announcement_companies"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "platform_impersonation_sessions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "platform_support_messages"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "platform_support_tickets"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "platform_announcements"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "super_admins"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "personal_access_tokens"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "attendance_kiosks"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "biometric_enrollment_requests"'.$cascade);
        // Issue #9115 — tables biométriques créées par les migrations tenant
        // #6764 / #6773 : sans ces DROP, un rebuild de la fixture laisse les
        // tables en place et le `CREATE TABLE` suivant échoue en 42P07.
        DB::statement('DROP TABLE IF EXISTS "biometric_audit_logs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "biometric_enrollments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "attendance_correction_requests"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "attendance_period_closures"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "camera_access_logs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "camera_permissions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "camera_access_tokens"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "cameras"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "zkteco_devices"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "calendar_events"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "calendar_connections"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "device_tokens"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "company_sso_configs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "vehicle_maintenances"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "vehicle_alerts"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "vehicle_trips"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "vehicle_assignments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "vehicles"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "expense_items"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "expense_claims"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "loan_repayments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "employee_loans"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "training_enrollments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "training_sessions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "training_courses"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "interviews"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "applicant_status_events"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ats_saved_filters"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "applicants"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "job_postings"'.$cascade);
        // BC-10 (#9100) — tables publiques du portail d'offres.
        DB::statement('DROP TABLE IF EXISTS "external_job_offers"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "job_sources"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "pay_slip_lines"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ledger_entries"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "payment_confirmations"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "payment_items"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "payment_batches"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "bank_exports"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "payment_documents"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "pay_slips"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "privacy_requests"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "contract_amendments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "contracts"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "salary_structures"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "payroll_runs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "company_announcements"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "conversation_messages"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "conversation_threads"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_events"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_reply_policies"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_pending_replies"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_follow_up_rules"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_follow_up_steps"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_follow_ups"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_follow_up_opt_outs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_follow_up_logs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_categories"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_contact_proposals"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "communication_threads"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "notification_preferences"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "crm_imports"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "crm_outbox_events"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "client_events"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_dead_letter_queue"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_exports"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_tool_executions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_write_idempotency"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_pending_actions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_audit_logs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_conversations"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "ai_tool_registry"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "payments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "invoices"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "subscriptions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "user_lookups"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "attendance_correction_requests"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "attendance_period_closures"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "attendance_logs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "salary_advances"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "evaluations"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "audit_logs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "features"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "leave_balance_logs"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "leave_balances"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "absences"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "notifications"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "task_comments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "tasks"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "projects"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "sites"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "positions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "departments"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "cabinet_documents"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "cabinet_folders"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "absence_types"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "employees"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "schedules"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "companies"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "languages"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "plans"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "hr_model_templates"'.$cascade);
        // Tables SmartAttendance
        DB::statement('DROP TABLE IF EXISTS "employee_location_events"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "geo_attendance_sessions"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "employee_attendance_preferences"'.$cascade);
        DB::statement('DROP TABLE IF EXISTS "attendance_mode_settings"'.$cascade);
    }

    /**
     * #7452 — restaure la table `public.edge_nodes` CANONIQUE de la fixture
     * après qu'un test l'a remplacée par un schéma legacy (bigint + node_id,
     * cf. EdgeSilentNodeDetectionTest & co). Depuis le cache de fixture
     * (#6928), le prochain setUpMvpSchema() ne rebâtit plus la structure : sans
     * cette restauration, toutes les classes MVP suivantes du worker échouent
     * en « relation "edge_nodes" does not exist ». Le DROP CASCADE emporte les
     * FKs de sync_logs / sync_queue / edge_licenses : elles sont re-posées
     * (gardées par pg_constraint). Beaucoup moins coûteux qu'une invalidation
     * du marqueur (rebuild complet ~30 s par test).
     */
    protected function recreateCanonicalEdgeNodesTable(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP TABLE IF EXISTS edge_nodes CASCADE');

        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS public.edge_nodes (
                id uuid PRIMARY KEY,
                company_id uuid NOT NULL,
                name varchar(255) NOT NULL,
                slug varchar(255) NOT NULL UNIQUE,
                site_address varchar(255) NULL,
                status varchar(50) NOT NULL DEFAULT 'active',
                mode varchar(50) NOT NULL DEFAULT 'hybrid',
                license_key varchar(255) NULL UNIQUE,
                license_expires_at timestamptz NULL,
                last_sync_at timestamptz NULL,
                last_seen_at timestamptz NULL,
                local_ip varchar(45) NULL,
                public_ip varchar(45) NULL,
                edge_version varchar(50) NOT NULL DEFAULT '1.0.0',
                capabilities jsonb NOT NULL DEFAULT '{}',
                metadata jsonb NOT NULL DEFAULT '{}',
                created_at timestamptz NULL,
                updated_at timestamptz NULL
            )
            SQL);
        DB::statement('CREATE INDEX IF NOT EXISTS edge_nodes_company_id_status_idx ON public.edge_nodes (company_id, status)');

        // Tables satellites potentiellement droppées par un tearDown legacy
        // (sync_logs) — recréées à l'identique de la fixture si absentes.
        DB::statement(<<<'SQL'
            CREATE TABLE IF NOT EXISTS public.sync_logs (
                id uuid PRIMARY KEY,
                edge_node_id uuid NOT NULL REFERENCES public.edge_nodes(id) ON DELETE CASCADE,
                direction varchar(50) NOT NULL,
                status varchar(50) NOT NULL,
                records_sent integer NOT NULL DEFAULT 0,
                records_received integer NOT NULL DEFAULT 0,
                conflicts_detected integer NOT NULL DEFAULT 0,
                conflicts_resolved integer NOT NULL DEFAULT 0,
                error_message text NULL,
                summary jsonb NOT NULL DEFAULT '{}',
                started_at timestamptz NOT NULL,
                finished_at timestamptz NULL,
                created_at timestamptz NULL,
                updated_at timestamptz NULL
            )
            SQL);

        foreach ([
            'sync_logs' => 'sync_logs_edge_node_id_fkey',
            'sync_queue' => 'sync_queue_edge_node_id_fkey',
            'edge_licenses' => 'edge_licenses_edge_node_id_fkey',
        ] as $table => $constraint) {
            $tableExists = DB::selectOne("SELECT to_regclass('public.{$table}') AS t");

            if ($tableExists === null || $tableExists->t === null) {
                continue;
            }

            if (DB::selectOne('SELECT 1 FROM pg_constraint WHERE conname = ?', [$constraint]) !== null) {
                continue;
            }

            DB::statement("ALTER TABLE public.{$table} ADD CONSTRAINT {$constraint} FOREIGN KEY (edge_node_id) REFERENCES public.edge_nodes(id) ON DELETE CASCADE");
        }
    }

    private function restoreDefaultSearchPath(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        $this->setPostgresSearchPath('shared_tenants,public');
    }

    private function setPostgresSearchPath(string $path): void
    {
        $defaultConnection = config('database.default', 'pgsql');
        $connection = is_string($defaultConnection) && $defaultConnection !== ''
            ? $defaultConnection
            : 'pgsql';

        config(["database.connections.{$connection}.search_path" => $path]);

        DB::purge($connection);
        DB::reconnect($connection);
        DB::statement("SET search_path TO {$path}");

        // Le schéma tenant peut manquer sur une base fraîche (jobs CI qui ne
        // passent pas par `.github/actions/setup-backend-db`, ex. « Golden
        // tests paie DZ » de payroll-ci.yml) : les tables tenant déclarées
        // ci-dessous (`accounting_*`, `bank_*`, `payroll_payment_*`,
        // `employee_attendance_preferences`, `marketing_*` de #8528) sont
        // créées via `Schema::create('shared_tenants.<table>')` et échouaient
        // en SQLSTATE 3F000 — soit « schema does not exist », soit « no schema
        // has been selected to create in » quand le search_path n'a aucune
        // entrée existante. Garde idempotente, même idiome que
        // `loadPostgresFixtureDrops()` et `preparePostgresSchemas()`.
        DB::statement('CREATE SCHEMA IF NOT EXISTS shared_tenants');

        // #7937 — tables de facturation : sans elles, FacturXGeneratorTest ne
        // peut pas construire une facture reelle (et la fixture masquerait
        // toute regression du generateur).
        if (! Schema::hasTable($this->tenantTable('accounting_contacts'))) {
            Schema::create($this->tenantTable('accounting_contacts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('type', 20)->default('customer');
                $table->string('name', 255);
                $table->string('legal_name', 255)->nullable();
                $table->text('tax_id')->nullable();
                $table->string('email', 255)->nullable();
                $table->string('phone', 50)->nullable();
                $table->string('address', 500)->nullable();
                $table->string('currency', 10)->nullable();
                $table->string('payment_terms', 60)->nullable();
                $table->string('language', 10)->nullable();
                $table->string('source', 30)->default('manual');
                $table->unsignedBigInteger('marketing_lead_id')->nullable()->index();
                $table->text('metadata')->nullable();
                $table->timestamps();
                $table->index(['company_id', 'type']);
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_documents'))) {
            Schema::create($this->tenantTable('accounting_documents'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('type', 30);
                $table->string('number', 60);
                $table->string('status', 30)->default('draft');
                $table->unsignedBigInteger('contact_id')->nullable()->index();
                $table->string('project_ref', 120)->nullable();
                $table->date('issue_date');
                $table->date('due_date')->nullable();
                $table->date('delivery_date')->nullable();
                $table->string('currency', 10)->nullable();
                $table->decimal('exchange_rate', 15, 6)->nullable();
                $table->decimal('subtotal_ht', 15, 2)->default(0);
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->decimal('total_ttc', 15, 2)->default(0);
                $table->decimal('tva_rate', 8, 4)->nullable();
                $table->text('notes')->nullable();
                $table->text('footer_mentions')->nullable();
                $table->text('metadata')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_document_lines'))) {
            Schema::create($this->tenantTable('accounting_document_lines'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('document_id')->index();
                $table->string('description', 500);
                $table->decimal('quantity', 15, 4)->default(1);
                $table->decimal('unit_price', 15, 2)->default(0);
                $table->decimal('discount', 15, 2)->default(0);
                $table->decimal('tva_rate', 8, 4)->nullable();
                // #9376 — référentiel de taxes : référence logique + taux et
                // montant dénormalisés sur la ligne.
                $table->unsignedBigInteger('tax_rate_id')->nullable();
                $table->decimal('tax_rate', 7, 4)->nullable();
                $table->decimal('tax_amount', 15, 2)->default(0);
                $table->unsignedInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_chart_accounts'))) {
            Schema::create($this->tenantTable('accounting_chart_accounts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 20);
                $table->string('label', 255);
                // Nature comptable : asset|liability|equity|revenue|expense.
                $table->string('type', 20);
                // Classe PCG/SCF : 1 capitaux, 2 immobilisations, 3 stocks,
                // 4 tiers, 5 financier, 6 charges, 7 produits, 8 comptes spéciaux.
                $table->unsignedTinyInteger('class')->default(0);
                // Comptes système (provisionnés) — non supprimables, modifiables.
                $table->boolean('is_system')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'chart_company_code_unique');
                $table->index(['company_id', 'type'], 'chart_company_type_idx');
                $table->index(['company_id', 'class'], 'chart_company_class_idx');
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_closed_periods'))) {
            Schema::create($this->tenantTable('accounting_closed_periods'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->char('period', 7);
                $table->string('closed_by', 255)->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'period'], 'closed_period_company_unique');
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_fiscal_years'))) {
            Schema::create($this->tenantTable('accounting_fiscal_years'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedSmallInteger('year');
                // open | closed
                $table->string('status', 10)->default('open');
                $table->string('closed_by', 255)->nullable();
                $table->timestamp('closed_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'year'], 'fiscal_year_company_unique');
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_journal_entries'))) {
            Schema::create($this->tenantTable('accounting_journal_entries'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->date('entry_date');
                // Période comptable YYYY-MM dérivée de entry_date — indexée pour le journal.
                $table->char('period', 7);
                // #9370 — journal FEC explicite (VE, AC, BQ, OD…).
                $table->string('journal_code', 6)->nullable();
                // #9369 — numéro de ligne dans l'écriture + discriminant du
                // groupe d'écriture manuelle.
                $table->unsignedSmallInteger('line_no')->default(1);
                $table->uuid('manual_ref')->nullable();
                // #9375 — axe analytique (référence logique, nullable).
                $table->unsignedBigInteger('cost_center_id')->nullable();
                // document | payment
                $table->string('source_type', 20);
                $table->unsignedBigInteger('source_id');
                // Plan comptable PCF/SYSCOHADA simplifié (cf. JournalPostingService).
                $table->string('account_code', 20);
                $table->string('account_label', 255);
                $table->decimal('debit', 15, 2)->default(0);
                $table->decimal('credit', 15, 2)->default(0);
                // Pièce comptable (n° document ou PAY-{id}) — colonne d'export
                // utilisée par l'expert-comptable (libre de référence).
                $table->string('piece', 64)->nullable();
                $table->string('description', 500)->nullable();
                // #9373 — devise de comptabilisation + devise d'origine + taux.
                // Sans ces colonnes, FinancialStatementService (bilan / balance /
                // resultat) echoue en 42703 (`column "currency" does not exist`).
                // Schema identique a la migration tenant 2026_11_10_002000_9373.
                $table->char('currency', 3)->nullable();
                $table->char('amount_currency', 3)->nullable();
                $table->decimal('exchange_rate', 18, 8)->default(1);
                $table->timestamps();

                $table->index(['company_id', 'period']);
                $table->index(['company_id', 'entry_date']);
                // Idempotence du re-posting : une ligne par (source, compte, ligne).
                $table->unique(['company_id', 'source_type', 'source_id', 'account_code', 'line_no'], 'journal_source_account_line_unique');
            });
        }

        if (! Schema::hasTable($this->tenantTable('bank_statement_lines'))) {
            Schema::create($this->tenantTable('bank_statement_lines'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('statement_id')->index();
                $table->uuid('company_id')->index();
                $table->unsignedInteger('line_number');
                $table->date('line_date');
                $table->string('label', 255);
                $table->decimal('amount', 14, 2);            // signé (débit/crédit selon signe configuré)
                $table->string('external_reference', 120)->nullable();
                $table->string('category', 60)->nullable();
                $table->string('status', 20)->default('pending'); // pending|matched
                // #5435 — FK vers accounting_payments.id (bigint) : le type doit
                // correspondre (uuid cassait le matching, jamais vérifié par CI).
                $table->unsignedBigInteger('matched_payment_id')->nullable()->index();
                $table->unsignedSmallInteger('confidence')->nullable(); // score 0-100
                $table->text('metadata')->nullable();
                $table->timestamps();

                $table->unique(['statement_id', 'line_number'], 'bank_statement_lines_number_unique');
            });
        }

        if (! Schema::hasTable($this->tenantTable('bank_statements'))) {
            Schema::create($this->tenantTable('bank_statements'), function (Blueprint $table): void {
                $table->uuid('id')->primary();
                $table->uuid('company_id')->index();
                $table->string('statement_period', 20);      // ex. "2026-08"
                $table->string('import_reference', 120);     // réf. externe du relevé
                $table->decimal('opening_balance', 14, 2)->nullable();
                $table->decimal('closing_balance', 14, 2)->nullable();
                $table->string('status', 20)->default('imported'); // imported|reconciling|reconciled
                $table->string('file_hash', 64)->nullable();
                $table->text('metadata')->nullable();        // cast encrypted:array
                $table->timestamps();

                $table->unique(['company_id', 'statement_period', 'import_reference'], 'bank_statements_import_unique');
            });
        }

        if (! Schema::hasTable($this->tenantTable('payroll_payment_order_items'))) {
            Schema::create($this->tenantTable('payroll_payment_order_items'), function (Blueprint $table): void {
                $table->id();
                $table->unsignedBigInteger('payment_order_id')->index();
                $table->unsignedBigInteger('employee_id')->index();
                $table->decimal('net_amount', 14, 2);
                $table->string('iban', 64)->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable($this->tenantTable('payroll_payment_orders'))) {
            Schema::create($this->tenantTable('payroll_payment_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('payroll_run_id')->index();
                $table->string('status', 24)->default('prepared')->index();
                $table->string('format', 32);
                $table->string('file_path', 512)->nullable();
                $table->decimal('total_amount', 14, 2)->default(0);
                $table->unsignedInteger('transfer_count')->default(0);
                $table->string('bank_reference', 128)->nullable();
                $table->unsignedBigInteger('executed_by')->nullable();
                $table->timestamp('executed_at')->nullable();
                $table->timestamp('reconciled_at')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();
            });
        }

        // F-13 #1543 — tables tenant récentes sans couverture RefreshTenantDatabase :
        // ajoutées à la fixture (schémas alignés sur les migrations réelles) pour
        // vider l'allowlist de check-mvp-schema-parity.sh (#5511).
        if (! Schema::hasTable($this->tenantTable('accounting_payment_reminders'))) {
            Schema::create($this->tenantTable('accounting_payment_reminders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('document_id');
                $table->unsignedSmallInteger('stage');
                $table->timestamp('sent_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'document_id', 'stage'], 'payment_reminder_stage_unique');
                $table->index(['company_id', 'document_id']);
            });
        }

        // BC-22-D10 (issue #6243) — snapshots horodatés des read models.
        if (! Schema::hasTable($this->tenantTable('accounting_reporting_snapshots'))) {
            Schema::create($this->tenantTable('accounting_reporting_snapshots'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('report', 60);
                $table->date('period_from');
                $table->date('period_to');
                $table->unsignedInteger('version')->default(1);
                $table->jsonb('payload');
                $table->timestamp('refreshed_at');
                $table->timestamps();

                $table->unique(
                    ['company_id', 'report', 'period_from', 'period_to'],
                    'acc_reporting_snapshots_company_report_period_unique',
                );
            });
        }

        // Lot comptable #9367-#9381 (migrations tenant 2026_11_10_*) — garde de
        // parité #5443 : ces tables sont créées par des migrations récentes et
        // doivent exister ici, sinon les tests passant par CreatesMvpSchema
        // échouent en « relation ... does not exist » (régression #5418).
        if (! Schema::hasTable($this->tenantTable('accounting_settings'))) {
            Schema::create($this->tenantTable('accounting_settings'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->unique();
                $table->json('number_series')->nullable();
                $table->json('tva_rates')->nullable();
                $table->text('legal_mentions')->nullable();
                $table->string('template_style', 60)->nullable();
                $table->string('currency', 10)->nullable();
                $table->string('payment_terms', 60)->nullable();
                $table->string('document_language', 10)->default('fr');
                $table->timestamps();
            });
        }

        // #9370 — journal comptable explicite (code FEC, libellé, type).
        if (! Schema::hasTable($this->tenantTable('accounting_journals'))) {
            Schema::create($this->tenantTable('accounting_journals'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 6);
                $table->string('label', 120);
                $table->string('type', 20);
                $table->string('default_account_code', 20)->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_journals_company_code_unique');
                $table->index(['company_id', 'type']);
            });
        }

        // #9369 — écritures manuelles (OD) : une ligne par écriture, groupées
        // par `manual_ref`.
        if (! Schema::hasTable($this->tenantTable('accounting_manual_entries'))) {
            Schema::create($this->tenantTable('accounting_manual_entries'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->uuid('manual_ref');
                $table->date('entry_date');
                $table->char('period', 7);
                $table->string('journal_code', 6)->nullable();
                $table->string('piece', 64);
                $table->string('description', 500)->nullable();
                $table->string('created_by', 255)->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'piece'], 'manual_entries_company_piece_unique');
                $table->index(['company_id', 'period']);
            });
        }

        // #9376 — référentiel de taux de TVA par tenant.
        if (! Schema::hasTable($this->tenantTable('accounting_tax_rates'))) {
            Schema::create($this->tenantTable('accounting_tax_rates'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('label', 120);
                $table->decimal('rate', 7, 4);
                $table->char('country', 2)->nullable();
                $table->string('kind', 20)->default('standard');
                $table->boolean('is_default')->default(false);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_tax_rates_company_code_unique');
                $table->index(['company_id', 'is_active']);
            });
        }

        // #9378 — immobilisations et dotations aux amortissements.
        if (! Schema::hasTable($this->tenantTable('accounting_fixed_assets'))) {
            Schema::create($this->tenantTable('accounting_fixed_assets'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('label', 180);
                $table->date('in_service_date');
                $table->decimal('acquisition_cost', 15, 2);
                $table->decimal('residual_value', 15, 2)->default(0);
                $table->unsignedSmallInteger('useful_life_months');
                $table->string('method', 20)->default('linear');
                $table->char('currency', 3)->nullable();
                $table->string('status', 20)->default('active');
                $table->date('disposed_on')->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_fixed_assets_company_code_unique');
                $table->index(['company_id', 'status']);
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_depreciations'))) {
            Schema::create($this->tenantTable('accounting_depreciations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('fixed_asset_id')->index();
                $table->string('period', 7);
                $table->date('entry_date');
                $table->decimal('amount', 15, 2);
                $table->decimal('accumulated_after', 15, 2);
                $table->decimal('net_book_value_after', 15, 2);
                $table->char('currency', 3)->nullable();
                $table->unsignedBigInteger('journal_entry_source_id')->nullable();
                $table->timestamps();

                $table->unique(['fixed_asset_id', 'period'], 'accounting_depreciations_asset_period_unique');
                $table->index(['company_id', 'period']);
            });
        }

        // #9375 — comptabilité analytique : axes de coût et budgets.
        if (! Schema::hasTable($this->tenantTable('accounting_cost_centers'))) {
            Schema::create($this->tenantTable('accounting_cost_centers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 40);
                $table->string('label', 120);
                $table->boolean('is_active')->default(true);
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'accounting_cost_centers_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->tenantTable('accounting_budgets'))) {
            Schema::create($this->tenantTable('accounting_budgets'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('cost_center_id')->nullable();
                $table->unsignedSmallInteger('year');
                $table->string('account_prefix', 10)->nullable();
                $table->decimal('amount', 15, 2);
                $table->string('label', 120)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'year']);
            });
        }

        if (! Schema::hasTable($this->tenantTable('employee_attendance_preferences'))) {
            Schema::create($this->tenantTable('employee_attendance_preferences'), function (Blueprint $table): void {
                $table->increments('id');
                $table->unsignedInteger('employee_id');
                $table->uuid('company_id');
                $table->string('preferred_mode', 20)->default('manual');
                $table->boolean('gps_consent_given')->default(false);
                $table->timestampTz('gps_consent_at')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();

                $table->unique('employee_id');
                $table->index('company_id');
            });
        }

        // Marketing OS (issue #8528) — miroir de la migration tenant
        // 2026_10_15_000100_8528_create_marketing_os_tables.php. Garde de
        // parité #5443 : toute table tenant récente doit être déclarée ici.
        if (! Schema::hasTable($this->moduleTable('marketing_campaigns'))) {
            Schema::create($this->moduleTable('marketing_campaigns'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->string('objective', 30)->default('notoriete')->index();
                $table->text('audience')->nullable();
                $table->string('sector', 60)->nullable()->index();
                $table->string('product', 120)->nullable();
                $table->text('key_message')->nullable();
                $table->string('channel', 60)->nullable();
                $table->string('locale', 10)->default('fr');
                $table->timestampTz('starts_at')->nullable();
                $table->timestampTz('ends_at')->nullable();
                $table->unsignedBigInteger('owner_id')->nullable();
                $table->decimal('budget_amount', 14, 2)->nullable();
                $table->string('budget_currency', 3)->default('EUR');
                $table->string('status', 20)->default('draft')->index();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();

                $table->index(['company_id', 'status']);
                $table->index(['company_id', 'sector']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('content_ideas'))) {
            Schema::create($this->moduleTable('content_ideas'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('campaign_id')->nullable()->index();
                $table->string('title', 180);
                $table->text('description')->nullable();
                $table->string('objective', 30)->nullable();
                $table->string('format', 30)->default('other')->index();
                $table->string('channel', 60)->nullable();
                $table->string('locale', 10)->default('fr');
                $table->text('audience')->nullable();
                $table->string('product', 120)->nullable();
                $table->string('sector', 60)->nullable()->index();
                $table->text('key_message')->nullable();
                $table->timestampTz('production_due_at')->nullable();
                $table->timestampTz('publish_due_at')->nullable();
                $table->unsignedBigInteger('owner_id')->nullable();
                $table->decimal('budget_amount', 14, 2)->nullable();
                $table->string('budget_currency', 3)->default('EUR');
                $table->string('status', 24)->default('idea')->index();
                $table->text('next_action')->nullable();
                $table->json('brief')->nullable();
                $table->unsignedBigInteger('production_task_id')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();

                $table->index(['company_id', 'status']);
                $table->index(['company_id', 'campaign_id']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('marketing_assets'))) {
            Schema::create($this->moduleTable('marketing_assets'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('campaign_id')->nullable()->index();
                $table->unsignedBigInteger('content_idea_id')->nullable()->index();
                $table->string('name', 200);
                $table->text('description')->nullable();
                $table->string('kind', 24)->default('other')->index();
                $table->string('mime_type', 120)->nullable();
                $table->string('extension', 12)->nullable();
                $table->unsignedBigInteger('size')->nullable();
                // #8675 — nom d'origine conserve pour proposer un nom lisible au
                // telechargement (migration tenant 2026_10_18_120000_8675).
                $table->string('original_name', 180)->nullable();
                $table->string('disk', 40)->nullable();
                $table->string('path', 512)->nullable();
                $table->string('preview_path', 512)->nullable();
                $table->string('thumbnail_path', 512)->nullable();
                $table->string('locale', 10)->default('fr')->index();
                $table->string('product', 120)->nullable()->index();
                $table->string('objective', 30)->nullable();
                $table->string('sector', 60)->nullable()->index();
                $table->json('platforms')->nullable();
                $table->json('tags')->nullable();
                $table->unsignedInteger('version')->default(1);
                $table->string('validation_status', 20)->default('draft')->index();
                $table->unsignedBigInteger('author_id')->nullable();
                $table->text('rights')->nullable();
                $table->timestampTz('rights_expires_at')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();

                $table->index(['company_id', 'kind']);
                $table->index(['company_id', 'validation_status']);
                $table->unique(['company_id', 'name', 'version'], 'marketing_assets_name_version_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('marketing_production_tasks'))) {
            Schema::create($this->moduleTable('marketing_production_tasks'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('content_idea_id')->index();
                $table->string('title', 200);
                $table->text('description')->nullable();
                $table->date('due_date');
                $table->string('priority', 16)->default('normal');
                $table->string('category', 60)->default('marketing');
                $table->string('status', 20)->default('todo');
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();
            });
        }

        // Mission Farm OS (BC-37@@FARM@@) — miroir tenant de la migration
        // 2026_10_16_000100_8379_create_farm_os_tables.php : les suites qui
        // n'utilisent pas RefreshTenantDatabase doivent pouvoir creer le schema
        // Farm OS (socle, parcellaire, cycles culturaux, interventions, equipes).
        if (! Schema::hasTable($this->moduleTable('farm_sites'))) {
            Schema::create($this->moduleTable('farm_sites'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 160);
                $table->string('reference', 40);
                $table->string('kind', 24)->default('production');
                $table->char('country_code', 2)->nullable();
                $table->string('region', 120)->nullable();
                $table->string('address', 240)->nullable();
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
                $table->string('timezone', 64)->default('UTC');
                $table->decimal('total_area_value', 14, 4)->nullable();
                $table->string('total_area_unit', 8)->nullable();
                $table->string('total_area_source', 16)->nullable();
                $table->string('status', 16)->default('active');
                $table->jsonb('metadata')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'reference']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_activities'))) {
            Schema::create($this->moduleTable('farm_activities'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('activity', 40);
                $table->boolean('is_primary')->default(false);
                $table->timestampTz('declared_at');
                $table->timestampTz('ended_at')->nullable();
                $table->jsonb('metadata')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'activity']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_capabilities'))) {
            Schema::create($this->moduleTable('farm_capabilities'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('capability', 40);
                $table->boolean('enabled')->default(false);
                $table->string('source', 16)->default('settings');
                $table->unsignedBigInteger('decided_by')->nullable();
                $table->timestampTz('decided_at');
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'capability']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_teams'))) {
            Schema::create($this->moduleTable('farm_teams'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('farm_site_id')->nullable();
                $table->string('name', 120);
                $table->unsignedBigInteger('lead_id')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_team_members'))) {
            Schema::create($this->moduleTable('farm_team_members'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('farm_team_id');
                $table->unsignedBigInteger('employee_id');
                $table->timestampTz('joined_at');
                $table->timestampTz('left_at')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_parcels'))) {
            Schema::create($this->moduleTable('farm_parcels'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('farm_site_id');
                $table->string('name', 160);
                $table->string('reference', 40);
                $table->decimal('area_value', 14, 4)->nullable();
                $table->string('area_unit', 8)->nullable();
                $table->string('area_source', 16)->nullable();
                $table->text('geometry_wkt')->nullable();
                $table->string('geometry_source', 16)->nullable();
                $table->string('soil_type', 60)->nullable();
                $table->string('irrigation_type', 40)->nullable();
                $table->string('status', 16)->default('active');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'reference']);
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_crop_cycles'))) {
            Schema::create($this->moduleTable('farm_crop_cycles'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('parcel_id');
                $table->string('crop_code', 60);
                $table->string('crop_variety', 80)->nullable();
                $table->string('season_label', 40)->nullable();
                $table->date('planned_sowing_on')->nullable();
                $table->date('actual_sowing_on')->nullable();
                $table->date('planned_harvest_on')->nullable();
                $table->date('actual_harvest_on')->nullable();
                $table->decimal('expected_yield_value', 14, 4)->nullable();
                $table->string('expected_yield_unit', 16)->nullable();
                $table->decimal('actual_yield_value', 14, 4)->nullable();
                $table->string('actual_yield_unit', 16)->nullable();
                $table->string('status', 16)->default('planned');
                $table->text('notes')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_operations'))) {
            Schema::create($this->moduleTable('farm_operations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('farm_site_id');
                $table->unsignedBigInteger('parcel_id')->nullable();
                $table->unsignedBigInteger('crop_cycle_id')->nullable();
                $table->string('op_type', 40);
                $table->string('title', 160);
                $table->text('instructions')->nullable();
                $table->string('status', 16)->default('planned');
                $table->string('priority', 8)->default('normal');
                $table->timestampTz('planned_start_at')->nullable();
                $table->timestampTz('planned_end_at')->nullable();
                $table->timestampTz('started_at')->nullable();
                $table->timestampTz('finished_at')->nullable();
                $table->unsignedBigInteger('assigned_to')->nullable();
                $table->unsignedBigInteger('farm_team_id')->nullable();
                $table->unsignedBigInteger('responsible_id')->nullable();
                $table->decimal('quantity_value', 14, 4)->nullable();
                $table->string('quantity_unit', 16)->nullable();
                $table->decimal('progress_percent', 5, 2)->nullable();
                $table->text('notes')->nullable();
                $table->string('client_operation_id', 64)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                // Idempotence terrain : unicite PAR TENANT (le rejeu mobile ne
                // cree pas de doublon, y compris en schema partage).
                $table->unique(['company_id', 'client_operation_id']);
            });
        }

        // Mission Farm OS (BC-37@@FARM@@) — T2.1 intrants et stocks. Miroir de
        // la migration tenant 2026_10_17_000200_8554_create_farm_os_input_stock_tables.php
        // (issue #5443 : une table tenant recente doit exister dans la fixture,
        // sinon les tests utilisant CreatesMvpSchema echouent en CI).
        if (! Schema::hasTable($this->moduleTable('farm_inputs'))) {
            Schema::create($this->moduleTable('farm_inputs'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('name', 160);
                $table->string('reference', 60)->nullable();
                $table->string('category', 40);
                $table->string('unit', 24);
                $table->string('packaging', 80)->nullable();
                $table->decimal('alert_threshold', 14, 3)->nullable();
                $table->boolean('is_regulated')->default(false);
                $table->text('notes')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'name'], 'farm_inputs_company_name_unique');
                $table->index(['company_id', 'category'], 'farm_inputs_company_category_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_input_lots'))) {
            Schema::create($this->moduleTable('farm_input_lots'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_input_id');
                $table->string('lot_number', 80);
                $table->date('expiry_date')->nullable();
                $table->decimal('quantity', 14, 3)->default(0);
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->timestampTz('received_at')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'farm_input_id', 'lot_number'], 'farm_input_lots_unique');
                $table->index(['company_id', 'expiry_date'], 'farm_input_lots_expiry_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_input_stock_movements'))) {
            Schema::create($this->moduleTable('farm_input_stock_movements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_input_id');
                $table->unsignedBigInteger('farm_input_lot_id')->nullable();
                $table->string('movement_type', 24);
                $table->decimal('quantity', 14, 3);
                $table->decimal('quantity_after', 14, 3);
                $table->unsignedBigInteger('farm_operation_id')->nullable();
                $table->unsignedBigInteger('parcel_id')->nullable();
                $table->string('reason', 200)->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_movement_id', 80)->nullable();
                $table->timestampTz('occurred_at');
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_movement_id'], 'farm_input_movements_client_unique');
                $table->index(['company_id', 'farm_input_id', 'occurred_at'], 'farm_input_movements_input_index');
            });
        }

        // Mission Farm OS (BC-37@@FARM@@) -- T2.2 materiel agricole. Miroir de
        // la migration tenant 2026_10_18_000300_8701_create_farm_os_equipment_tables.php
        // (issue #5443 : une table tenant recente doit exister dans la fixture,
        // sinon les tests utilisant CreatesMvpSchema echouent en CI).
        if (! Schema::hasTable($this->moduleTable('farm_equipment'))) {
            Schema::create($this->moduleTable('farm_equipment'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_site_id')->nullable();
                $table->string('name', 160);
                $table->string('reference', 60)->nullable();
                $table->string('kind', 40);
                $table->string('brand', 80)->nullable();
                $table->string('model', 80)->nullable();
                $table->string('serial_number', 80)->nullable();
                $table->string('plate_number', 32)->nullable();
                $table->date('acquired_on')->nullable();
                $table->decimal('acquisition_cost', 14, 2)->nullable();
                $table->char('currency', 3)->nullable();
                $table->string('meter_type', 16)->default('none');
                $table->decimal('meter_value', 14, 2)->nullable();
                $table->string('meter_source', 16)->nullable();
                $table->string('status', 16)->default('active');
                $table->unsignedBigInteger('assigned_team_id')->nullable();
                $table->unsignedBigInteger('assigned_employee_id')->nullable();
                $table->text('notes')->nullable();
                $table->string('client_equipment_id', 80)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_equipment_id'], 'farm_equipment_client_unique');
                $table->index(['company_id', 'status'], 'farm_equipment_company_status_index');
                $table->index(['company_id', 'kind'], 'farm_equipment_company_kind_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_equipment_usage_logs'))) {
            Schema::create($this->moduleTable('farm_equipment_usage_logs'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_equipment_id');
                $table->decimal('meter_value', 14, 2);
                $table->decimal('meter_delta', 14, 2)->nullable();
                $table->string('meter_source', 16)->default('manual');
                $table->unsignedBigInteger('farm_operation_id')->nullable();
                $table->unsignedBigInteger('parcel_id')->nullable();
                $table->unsignedBigInteger('operator_id')->nullable();
                $table->string('reason', 200)->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_usage_id', 80)->nullable();
                $table->timestampTz('occurred_at');
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_usage_id'], 'farm_equipment_usage_client_unique');
                $table->index(['company_id', 'farm_equipment_id', 'occurred_at'], 'farm_equipment_usage_equipment_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_equipment_maintenances'))) {
            Schema::create($this->moduleTable('farm_equipment_maintenances'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_equipment_id');
                $table->string('maintenance_type', 16);
                $table->string('status', 16)->default('planned');
                $table->string('title', 160);
                $table->text('description')->nullable();
                $table->timestampTz('planned_at')->nullable();
                $table->timestampTz('performed_at')->nullable();
                $table->decimal('meter_value_at', 14, 2)->nullable();
                $table->decimal('cost_amount', 14, 2)->nullable();
                $table->char('currency', 3)->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('breakdown_id')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_maintenance_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_maintenance_id'], 'farm_equipment_maintenance_client_unique');
                $table->index(['company_id', 'farm_equipment_id', 'status'], 'farm_equipment_maintenance_equipment_index');
                $table->index(['company_id', 'planned_at'], 'farm_equipment_maintenance_planned_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_equipment_breakdowns'))) {
            Schema::create($this->moduleTable('farm_equipment_breakdowns'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_equipment_id');
                $table->string('severity', 16)->default('minor');
                $table->string('title', 160);
                $table->text('description')->nullable();
                $table->timestampTz('occurred_at');
                $table->timestampTz('resolved_at')->nullable();
                $table->decimal('downtime_hours', 10, 2)->nullable();
                $table->decimal('cost_amount', 14, 2)->nullable();
                $table->char('currency', 3)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('reported_by')->nullable();
                $table->string('client_breakdown_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_breakdown_id'], 'farm_equipment_breakdown_client_unique');
                $table->index(['company_id', 'farm_equipment_id', 'occurred_at'], 'farm_equipment_breakdown_equipment_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_equipment_documents'))) {
            Schema::create($this->moduleTable('farm_equipment_documents'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_equipment_id');
                $table->string('document_type', 32)->default('other');
                $table->string('title', 160);
                $table->unsignedBigInteger('file_id')->nullable();
                $table->string('external_url', 500)->nullable();
                $table->date('issued_on')->nullable();
                $table->date('expires_on')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->index(['company_id', 'farm_equipment_id'], 'farm_equipment_documents_equipment_index');
                $table->index(['company_id', 'expires_on'], 'farm_equipment_documents_expiry_index');
            });
        }

        // Mission Farm OS (BC-37@@FARM@@) -- T3.1 elevage. Miroir de la migration
        // tenant 2026_10_18_000400_8702_create_farm_os_livestock_tables.php
        // (issue #5443).
        if (! Schema::hasTable($this->moduleTable('farm_livestock_batches'))) {
            Schema::create($this->moduleTable('farm_livestock_batches'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_site_id')->nullable();
                $table->string('name', 160);
                $table->string('reference', 60)->nullable();
                $table->string('species', 24);
                $table->string('breed', 80)->nullable();
                $table->string('sex', 16)->default('unknown');
                $table->unsignedInteger('head_count')->default(0);
                $table->string('location', 160)->nullable();
                $table->date('started_on')->nullable();
                $table->string('status', 16)->default('active');
                $table->text('notes')->nullable();
                $table->string('client_batch_id', 80)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_batch_id'], 'farm_livestock_batches_client_unique');
                $table->index(['company_id', 'species'], 'farm_livestock_batches_species_index');
                $table->index(['company_id', 'status'], 'farm_livestock_batches_status_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_animals'))) {
            Schema::create($this->moduleTable('farm_animals'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->unsignedBigInteger('farm_site_id')->nullable();
                $table->string('tag_number', 80);
                $table->string('name', 120)->nullable();
                $table->string('species', 24);
                $table->string('breed', 80)->nullable();
                $table->string('sex', 16)->default('unknown');
                $table->date('birth_date')->nullable();
                $table->string('origin', 24)->default('unknown');
                $table->string('location', 160)->nullable();
                $table->string('status', 16)->default('active');
                $table->text('notes')->nullable();
                $table->string('client_animal_id', 80)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'tag_number'], 'farm_animals_tag_unique');
                $table->unique(['company_id', 'client_animal_id'], 'farm_animals_client_unique');
                $table->index(['company_id', 'status'], 'farm_animals_status_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_livestock_events'))) {
            Schema::create($this->moduleTable('farm_livestock_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->unsignedBigInteger('farm_animal_id')->nullable();
                $table->string('event_type', 24);
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedInteger('head_count_after')->nullable();
                $table->timestampTz('occurred_at');
                $table->unsignedBigInteger('counterparty_id')->nullable();
                $table->decimal('unit_price', 14, 2)->nullable();
                $table->char('currency', 3)->nullable();
                $table->string('reason', 200)->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_event_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_event_id'], 'farm_livestock_events_client_unique');
                $table->index(['company_id', 'farm_livestock_batch_id', 'occurred_at'], 'farm_livestock_events_batch_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_animal_health_events'))) {
            Schema::create($this->moduleTable('farm_animal_health_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->unsignedBigInteger('farm_animal_id')->nullable();
                $table->string('event_type', 24);
                $table->string('title', 160);
                $table->string('product_name', 160)->nullable();
                $table->string('dosage', 80)->nullable();
                $table->timestampTz('administered_at');
                $table->timestampTz('next_due_at')->nullable();
                $table->date('withdrawal_until')->nullable();
                $table->unsignedBigInteger('veterinarian_id')->nullable();
                $table->decimal('cost_amount', 14, 2)->nullable();
                $table->char('currency', 3)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_health_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_health_id'], 'farm_animal_health_client_unique');
                $table->index(['company_id', 'next_due_at'], 'farm_animal_health_due_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_reproduction_events'))) {
            Schema::create($this->moduleTable('farm_reproduction_events'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->unsignedBigInteger('farm_animal_id')->nullable();
                $table->string('event_type', 24);
                $table->timestampTz('occurred_at');
                $table->timestampTz('expected_due_at')->nullable();
                $table->unsignedInteger('gestation_days')->nullable();
                $table->unsignedInteger('offspring_count')->nullable();
                $table->unsignedBigInteger('sire_animal_id')->nullable();
                $table->string('method', 40)->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_reproduction_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_reproduction_id'], 'farm_reproduction_client_unique');
                $table->index(['company_id', 'expected_due_at'], 'farm_reproduction_due_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_production_records'))) {
            Schema::create($this->moduleTable('farm_production_records'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->unsignedBigInteger('farm_animal_id')->nullable();
                $table->string('production_type', 24);
                $table->decimal('quantity', 14, 3);
                $table->string('unit', 24);
                $table->string('quality_grade', 40)->nullable();
                $table->timestampTz('produced_at');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_production_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_production_id'], 'farm_production_client_unique');
                $table->index(['company_id', 'production_type', 'produced_at'], 'farm_production_type_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_feed_records'))) {
            Schema::create($this->moduleTable('farm_feed_records'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->unsignedBigInteger('farm_animal_id')->nullable();
                $table->string('feed_name', 160);
                $table->unsignedBigInteger('farm_input_id')->nullable();
                $table->decimal('quantity', 14, 3);
                $table->string('unit', 24);
                $table->decimal('cost_amount', 14, 2)->nullable();
                $table->char('currency', 3)->nullable();
                $table->timestampTz('fed_at');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_feed_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_feed_id'], 'farm_feed_client_unique');
                $table->index(['company_id', 'fed_at'], 'farm_feed_date_index');
            });
        }

        // Mission Farm OS (BC-37@@FARM@@) -- T3.2 recoltes / entreposage /
        // tracabilite. Miroir de la migration tenant
        // 2026_10_18_000500_8703_create_farm_os_harvest_tables.php (issue #5443).
        if (! Schema::hasTable($this->moduleTable('farm_storage_locations'))) {
            Schema::create($this->moduleTable('farm_storage_locations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_site_id')->nullable();
                $table->string('name', 160);
                $table->string('reference', 60)->nullable();
                $table->string('location_type', 32)->default('other');
                $table->decimal('capacity', 14, 3)->nullable();
                $table->string('capacity_unit', 24)->nullable();
                $table->text('notes')->nullable();
                $table->string('client_location_id', 80)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_location_id'], 'farm_storage_locations_client_unique');
                $table->index(['company_id', 'name'], 'farm_storage_locations_name_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_harvest_lots'))) {
            Schema::create($this->moduleTable('farm_harvest_lots'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('parcel_id')->nullable();
                $table->unsignedBigInteger('crop_cycle_id')->nullable();
                $table->unsignedBigInteger('farm_site_id')->nullable();
                $table->unsignedBigInteger('farm_operation_id')->nullable();
                $table->string('lot_code', 80);
                $table->string('crop_name', 160)->nullable();
                $table->decimal('quantity_harvested', 14, 3);
                $table->string('unit', 24);
                $table->string('quality_grade', 40)->nullable();
                $table->unsignedBigInteger('storage_location_id')->nullable();
                $table->timestampTz('harvested_at');
                $table->decimal('quantity_remaining', 14, 3);
                $table->string('status', 16)->default('open');
                $table->text('notes')->nullable();
                $table->string('client_harvest_id', 80)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'lot_code'], 'farm_harvest_lots_code_unique');
                $table->unique(['company_id', 'client_harvest_id'], 'farm_harvest_lots_client_unique');
                $table->index(['company_id', 'parcel_id', 'harvested_at'], 'farm_harvest_lots_parcel_index');
                $table->index(['company_id', 'status'], 'farm_harvest_lots_status_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_storage_movements'))) {
            Schema::create($this->moduleTable('farm_storage_movements'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_harvest_lot_id');
                $table->string('movement_type', 24);
                $table->decimal('quantity', 14, 3);
                $table->decimal('quantity_after', 14, 3);
                $table->unsignedBigInteger('from_location_id')->nullable();
                $table->unsignedBigInteger('to_location_id')->nullable();
                $table->unsignedBigInteger('sale_document_id')->nullable();
                $table->unsignedBigInteger('sale_line_id')->nullable();
                $table->unsignedBigInteger('counterparty_id')->nullable();
                $table->decimal('unit_price', 14, 2)->nullable();
                $table->char('currency', 3)->nullable();
                $table->string('reason', 200)->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_movement_id', 80)->nullable();
                $table->timestampTz('occurred_at');
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_movement_id'], 'farm_storage_movements_client_unique');
                $table->index(['company_id', 'farm_harvest_lot_id', 'occurred_at'], 'farm_storage_movements_lot_index');
                $table->index(['company_id', 'sale_document_id'], 'farm_storage_movements_sale_index');
            });
        }

        // Mission Farm OS (BC-37@@FARM@@) -- T4.1 achats / ventes / depenses /
        // rentabilite. Miroir de la migration tenant
        // 2026_10_18_000600_8704_create_farm_os_finance_tables.php (issue #5443).
        // AUCUN document commercial ici : Farm OS ne fait que REFERENCER les
        // documents des services de ventes / achats existants.
        if (! Schema::hasTable($this->moduleTable('farm_campaigns'))) {
            Schema::create($this->moduleTable('farm_campaigns'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('name', 160);
                $table->unsignedSmallInteger('start_year');
                $table->date('starts_on')->nullable();
                $table->date('ends_on')->nullable();
                $table->string('status', 16)->default('open');
                $table->text('notes')->nullable();
                $table->string('client_campaign_id', 80)->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'name'], 'farm_campaigns_name_unique');
                $table->unique(['company_id', 'client_campaign_id'], 'farm_campaigns_client_unique');
                $table->index(['company_id', 'start_year'], 'farm_campaigns_year_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_expenses'))) {
            Schema::create($this->moduleTable('farm_expenses'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_site_id')->nullable();
                $table->unsignedBigInteger('parcel_id')->nullable();
                $table->unsignedBigInteger('crop_cycle_id')->nullable();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->unsignedBigInteger('farm_equipment_id')->nullable();
                $table->unsignedBigInteger('farm_campaign_id')->nullable();
                $table->string('category', 40);
                $table->string('label', 200);
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->boolean('is_estimated')->default(false);
                $table->date('spent_on');
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->unsignedBigInteger('purchase_document_id')->nullable();
                $table->unsignedBigInteger('farm_input_id')->nullable();
                $table->decimal('quantity', 14, 3)->nullable();
                $table->string('unit', 24)->nullable();
                $table->unsignedBigInteger('file_id')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_expense_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_expense_id'], 'farm_expenses_client_unique');
                $table->index(['company_id', 'spent_on'], 'farm_expenses_date_index');
                $table->index(['company_id', 'category'], 'farm_expenses_category_index');
                $table->index(['company_id', 'parcel_id'], 'farm_expenses_parcel_index');
                $table->index(['company_id', 'farm_livestock_batch_id'], 'farm_expenses_batch_index');
                $table->index(['company_id', 'farm_campaign_id'], 'farm_expenses_campaign_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_sales_links'))) {
            Schema::create($this->moduleTable('farm_sales_links'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('sale_document_id');
                $table->unsignedBigInteger('sale_line_id')->nullable();
                $table->unsignedBigInteger('farm_harvest_lot_id')->nullable();
                $table->unsignedBigInteger('farm_livestock_batch_id')->nullable();
                $table->decimal('quantity', 14, 3)->nullable();
                $table->string('unit', 24)->nullable();
                $table->decimal('amount', 14, 2);
                $table->char('currency', 3);
                $table->unsignedBigInteger('customer_id')->nullable();
                $table->date('sold_on');
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('recorded_by')->nullable();
                $table->string('client_sale_link_id', 80)->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_sale_link_id'], 'farm_sales_links_client_unique');
                $table->unique(['company_id', 'sale_document_id', 'farm_harvest_lot_id'], 'farm_sales_links_doc_lot_unique');
                $table->index(['company_id', 'sold_on'], 'farm_sales_links_date_index');
                $table->index(['company_id', 'farm_harvest_lot_id'], 'farm_sales_links_lot_index');
                $table->index(['company_id', 'farm_livestock_batch_id'], 'farm_sales_links_batch_index');
            });
        }

        // T5.2 (mission Farm OS) -- file d'operations hors ligne + conflits.
        // Parite avec la migration tenant
        // 2026_10_18_000700_8705_create_farm_os_offline_sync_tables
        // (issue #5443 : une table tenant recente doit exister dans la fixture).
        if (! Schema::hasTable($this->moduleTable('farm_sync_operations'))) {
            Schema::create($this->moduleTable('farm_sync_operations'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->string('client_operation_id', 100);
                $table->string('operation_type', 60);
                $table->string('payload_hash', 64);
                $table->json('payload');
                $table->string('status', 16)->default('pending');
                $table->unsignedSmallInteger('attempt_count')->default(0);
                $table->text('last_error')->nullable();
                $table->string('applied_entity_type', 60)->nullable();
                $table->unsignedBigInteger('applied_entity_id')->nullable();
                $table->unsignedBigInteger('device_id')->nullable();
                $table->unsignedBigInteger('submitted_by')->nullable();
                $table->timestampTz('occurred_at');
                $table->timestampTz('applied_at')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->unique(['company_id', 'client_operation_id'], 'farm_sync_operations_client_unique');
                $table->index(['company_id', 'status'], 'farm_sync_operations_status_index');
                $table->index(['company_id', 'operation_type'], 'farm_sync_operations_type_index');
            });
        }

        if (! Schema::hasTable($this->moduleTable('farm_sync_conflicts'))) {
            Schema::create($this->moduleTable('farm_sync_conflicts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->nullable()->index();
                $table->unsignedBigInteger('farm_sync_operation_id');
                $table->string('entity_type', 60);
                $table->unsignedBigInteger('entity_id')->nullable();
                $table->string('strategy', 40);
                $table->json('local_value')->nullable();
                $table->json('server_value')->nullable();
                $table->string('resolution', 40)->nullable();
                $table->unsignedBigInteger('resolved_by')->nullable();
                $table->timestampTz('resolved_at')->nullable();
                $table->text('note')->nullable();
                $table->timestampTz('created_at')->nullable();
                $table->timestampTz('updated_at')->nullable();

                $table->index(['company_id', 'farm_sync_operation_id'], 'farm_sync_conflicts_operation_index');
                $table->index(['company_id', 'resolution'], 'farm_sync_conflicts_resolution_index');
            });
        }

        // P0-1 (audit FuelStation) -- catalogue de prix serveur. Parite avec la
        // migration tenant 2026_10_16_120000_9001_create_fuel_product_prices_table
        // (issue #5443 : une table tenant recente doit exister dans la fixture,
        // sinon les tests utilisant CreatesMvpSchema echouent en CI).
        if (! Schema::hasTable($this->moduleTable('fuel_product_prices'))) {
            Schema::create($this->moduleTable('fuel_product_prices'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('product_code', 80);
                $table->string('unit_code', 20)->default('l');
                $table->unsignedBigInteger('unit_price_minor');
                $table->timestampTz('effective_from')->useCurrent();
                $table->timestampTz('effective_to')->nullable();
                $table->string('status', 20)->default('active');
                $table->unsignedInteger('created_by')->nullable()->index();
                $table->text('notes')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();

                $table->unique(
                    ['company_id', 'product_code', 'unit_code', 'effective_from'],
                    'fuel_product_prices_effective_unique'
                );
                $table->index(
                    ['company_id', 'product_code', 'unit_code', 'effective_from'],
                    'fuel_product_prices_resolution_idx'
                );
            });
        }

        // Marketing OS (#8531) — miroir de la migration tenant
        // 2026_10_16_000400_8531_create_marketing_visibility_objectives_table.php.
        // Garde de parité #5443 (Hygiene Guards) : toute table tenant récente
        // doit être déclarée ici sous peine de « relation ... does not exist »
        // dans les tests utilisant CreatesMvpSchema.
        if (! Schema::hasTable($this->moduleTable('marketing_visibility_objectives'))) {
            Schema::create($this->moduleTable('marketing_visibility_objectives'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('campaign_id')->nullable();
                $table->unsignedBigInteger('content_idea_id')->nullable();
                $table->unsignedBigInteger('marketing_asset_id')->nullable();
                $table->unsignedBigInteger('marketing_publication_id')->nullable();
                $table->string('channel', 16);
                $table->string('keyword', 191)->nullable();
                $table->string('search_intent', 32)->nullable();
                $table->string('destination_url', 512)->nullable();
                $table->string('ad_campaign_ref', 191)->nullable();
                $table->string('locale', 8)->default('fr');
                $table->string('sector', 64)->nullable();
                $table->jsonb('questions_answered')->nullable();
                $table->jsonb('metrics')->nullable();
                $table->string('metrics_source', 16)->default('unavailable');
                $table->text('metrics_note')->nullable();
                $table->text('notes')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestampTz('created_at')->useCurrent();
                $table->timestampTz('updated_at')->useCurrent();

                $table->index(['company_id', 'channel']);
                $table->index(['company_id', 'campaign_id']);
                $table->index(['company_id', 'content_idea_id']);
                $table->index(['company_id', 'marketing_asset_id']);
            });
        }

        // BC-40 LIBRARY (#9225) — progression de lecture persistée côté serveur.
        // Miroir de la migration tenant
        // 2026_11_09_000100_9231_create_library_reading_progress.php.
        // Garde de parité #5443 (Hygiene Guards) : toute table tenant récente
        // doit être déclarée ici sous peine de « relation ... does not exist »
        // dans les tests utilisant CreatesMvpSchema.
        if (! Schema::hasTable($this->moduleTable('library_reading_progress'))) {
            Schema::create($this->moduleTable('library_reading_progress'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('employee_id');
                $table->unsignedBigInteger('resource_id');
                $table->unsignedInteger('page')->default(1);
                $table->unsignedInteger('total_pages')->nullable();
                $table->timestamps();

                $table->unique(
                    ['company_id', 'employee_id', 'resource_id'],
                    'library_reading_progress_company_employee_resource_unique',
                );
                $table->index(
                    ['company_id', 'employee_id', 'updated_at'],
                    'library_reading_progress_recent_idx',
                );
            });
        }

        // BC-40 LIBRARY / BC-38 PAIEMENTS (#9238) — vente à l'unité et en gros.
        // Miroir de la migration tenant
        // 2026_11_10_000600_9238_create_library_purchases.php.
        // Garde de parité #5443 (Hygiene Guards).
        if (! Schema::hasTable($this->moduleTable('library_purchases'))) {
            Schema::create($this->moduleTable('library_purchases'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('employee_id');
                $table->unsignedBigInteger('resource_id');
                $table->unsignedInteger('quantity')->default(1);
                $table->unsignedBigInteger('unit_price_minor');
                $table->unsignedBigInteger('total_minor');
                $table->unsignedBigInteger('net_minor');
                $table->unsignedBigInteger('vat_minor')->default(0);
                $table->decimal('vat_rate', 5, 4)->default(0);
                $table->char('currency', 3);
                $table->string('status', 20)->default('pending');
                $table->string('idempotency_key', 191);
                $table->unsignedBigInteger('payment_transaction_id')->nullable()->index();
                $table->string('payment_reference', 191)->nullable();
                $table->string('invoice_number', 40)->nullable();
                $table->timestamp('paid_at')->nullable();
                $table->timestamp('refunded_at')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'idempotency_key'], 'library_purchases_company_idempotency_unique');
                $table->unique(['company_id', 'invoice_number'], 'library_purchases_company_invoice_unique');
                $table->index(['company_id', 'employee_id', 'resource_id'], 'library_purchases_buyer_idx');
                $table->index(['company_id', 'resource_id', 'status'], 'library_purchases_access_idx');
            });
        }

        $this->createSalonAndRetailTables();
    }

    /**
     * Salon (#10238) + Retail supply chain (#10161) + allergènes Restaurant
     * (#10217) — tables tenant récentes absentes de la fixture, ce qui faisait
     * échouer la garde de parité MVP (#5443) et les tests qui les utilisent.
     * Miroir fidèle des migrations correspondantes (colonnes, index, uniques).
     */
    private function createSalonAndRetailTables(): void
    {
        // --- Salon (#10238) -------------------------------------------------
        if (! Schema::hasTable($this->moduleTable('salon_profiles'))) {
            Schema::create($this->moduleTable('salon_profiles'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('user_id');
                $table->string('user_type', 16)->default('user');
                $table->string('role', 16)->default('client');
                $table->string('full_name', 160);
                $table->string('phone', 40)->nullable();
                $table->text('notes')->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_profiles_id_company_unique');
                $table->unique(['company_id', 'user_type', 'user_id'], 'salon_profiles_company_user_unique');
                $table->index(['company_id', 'role'], 'salon_profiles_company_role_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_services'))) {
            Schema::create($this->moduleTable('salon_services'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('name', 120);
                $table->text('description')->nullable();
                $table->unsignedSmallInteger('duration_min')->default(30);
                $table->unsignedInteger('price_cents')->default(0);
                $table->boolean('active')->default(true);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_services_id_company_unique');
                $table->index(['company_id', 'active', 'sort_order'], 'salon_services_company_active_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_staff_members'))) {
            Schema::create($this->moduleTable('salon_staff_members'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('user_id')->nullable();
                $table->string('name', 160);
                $table->string('title', 80)->nullable();
                $table->text('bio')->nullable();
                $table->string('color', 16)->default('#B87333');
                $table->boolean('active')->default(true);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_staff_members_id_company_unique');
                $table->index(['company_id', 'active'], 'salon_staff_members_company_active_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_staff_invites'))) {
            Schema::create($this->moduleTable('salon_staff_invites'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->string('email', 160);
                $table->string('name', 160);
                $table->string('role', 16)->default('staff');
                $table->timestampTz('accepted_at')->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_staff_invites_id_company_unique');
                $table->unique(['company_id', 'email'], 'salon_staff_invites_company_email_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_hours'))) {
            Schema::create($this->moduleTable('salon_hours'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedTinyInteger('weekday');
                $table->unsignedSmallInteger('open_min')->default(540);
                $table->unsignedSmallInteger('close_min')->default(1140);
                $table->boolean('closed')->default(false);
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_hours_id_company_unique');
                $table->unique(['company_id', 'weekday'], 'salon_hours_company_weekday_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('salon_time_off'))) {
            Schema::create($this->moduleTable('salon_time_off'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('staff_id')->nullable();
                $table->timestampTz('start_at');
                $table->timestampTz('end_at');
                $table->string('reason', 160)->nullable();
                $table->timestamps();

                $table->unique(['id', 'company_id'], 'salon_time_off_id_company_unique');
                $table->index(['company_id', 'start_at', 'end_at'], 'salon_time_off_company_window_idx');
            });
        }

        // --- Retail supply chain (#10161) -----------------------------------
        if (! Schema::hasTable($this->moduleTable('retail_suppliers'))) {
            Schema::create($this->moduleTable('retail_suppliers'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('name', 160);
                $table->string('contact_name', 120)->nullable();
                $table->string('contact_phone', 40)->nullable();
                $table->string('email', 160)->nullable();
                $table->string('address', 255)->nullable();
                $table->string('tax_id', 60)->nullable();
                $table->string('payment_terms', 120)->nullable();
                $table->string('status', 20)->default('active');
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'name'], 'retail_suppliers_company_name_idx');
                $table->index(['company_id', 'status'], 'retail_suppliers_company_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_units'))) {
            Schema::create($this->moduleTable('retail_units'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->string('code', 20);
                $table->string('label', 60);
                $table->decimal('conversion_factor', 12, 3)->default(1);
                $table->boolean('is_base')->default(false);
                $table->string('status', 20)->default('active');
                $table->timestamps();

                $table->unique(['company_id', 'code'], 'retail_units_company_code_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_purchase_orders'))) {
            Schema::create($this->moduleTable('retail_purchase_orders'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('supplier_id');
                $table->string('reference', 40);
                $table->string('status', 30)->default('draft');
                $table->timestamp('expected_at')->nullable();
                $table->timestamp('received_at')->nullable();
                $table->unsignedBigInteger('total_minor')->nullable();
                $table->char('currency', 3)->default('XOF');
                $table->text('note')->nullable();
                $table->unsignedBigInteger('created_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'retail_purchase_orders_company_reference_unique');
                $table->index(['company_id', 'supplier_id'], 'retail_purchase_orders_company_supplier_idx');
                $table->index(['company_id', 'location_id', 'status'], 'retail_purchase_orders_company_location_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_purchase_order_items'))) {
            Schema::create($this->moduleTable('retail_purchase_order_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('purchase_order_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3);
                $table->decimal('received_quantity', 12, 3)->default(0);
                $table->unsignedBigInteger('unit_price_minor');
                $table->unsignedBigInteger('line_total_minor');
                $table->timestamps();

                $table->index(['company_id', 'purchase_order_id'], 'retail_purchase_order_items_company_order_idx');
                $table->unique(['company_id', 'purchase_order_id', 'product_id'], 'retail_purchase_order_items_company_order_product_unique');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_receivings'))) {
            Schema::create($this->moduleTable('retail_receivings'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->unsignedBigInteger('purchase_order_id')->nullable();
                $table->unsignedBigInteger('supplier_id')->nullable();
                $table->string('reference', 40);
                $table->string('document_ref', 80)->nullable();
                $table->timestamp('received_at')->useCurrent();
                $table->text('note')->nullable();
                $table->unsignedBigInteger('received_by')->nullable();
                $table->timestamps();

                $table->unique(['company_id', 'reference'], 'retail_receivings_company_reference_unique');
                $table->index(['company_id', 'purchase_order_id'], 'retail_receivings_company_order_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_receiving_items'))) {
            Schema::create($this->moduleTable('retail_receiving_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('receiving_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('quantity', 12, 3);
                $table->unsignedBigInteger('unit_cost_minor')->nullable();
                $table->unsignedBigInteger('movement_id')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'receiving_id'], 'retail_receiving_items_company_receiving_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_inventory_counts'))) {
            Schema::create($this->moduleTable('retail_inventory_counts'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('location_id');
                $table->timestamp('counted_at')->useCurrent();
                $table->string('status', 20)->default('draft');
                $table->unsignedBigInteger('counted_by_user_id')->nullable();
                $table->unsignedBigInteger('approved_by')->nullable();
                $table->timestamp('approved_at')->nullable();
                $table->text('note')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'location_id', 'status'], 'retail_inventory_counts_company_location_status_idx');
            });
        }

        if (! Schema::hasTable($this->moduleTable('retail_inventory_count_items'))) {
            Schema::create($this->moduleTable('retail_inventory_count_items'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('count_id');
                $table->unsignedBigInteger('product_id');
                $table->decimal('expected_qty', 12, 3)->nullable();
                $table->decimal('counted_qty', 12, 3)->nullable();
                $table->decimal('variance_qty', 12, 3)->nullable();
                $table->string('reason_code', 30)->nullable();
                $table->timestamps();

                $table->index(['company_id', 'count_id'], 'retail_inventory_count_items_company_count_idx');
                $table->unique(['company_id', 'count_id', 'product_id'], 'retail_inventory_count_items_company_count_product_unique');
            });
        }

        // --- Restaurant allergènes (#10217) ---------------------------------
        if (! Schema::hasTable($this->moduleTable('restaurant_product_allergens'))) {
            Schema::create($this->moduleTable('restaurant_product_allergens'), function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id')->index();
                $table->unsignedBigInteger('product_id');
                $table->string('allergen_code', 40);
                $table->string('presence', 20)->default('contains');
                $table->timestamps();

                $table->unique(
                    ['company_id', 'product_id', 'allergen_code'],
                    'restaurant_product_allergens_company_product_code_unique',
                );
                $table->index(
                    ['company_id', 'product_id'],
                    'restaurant_product_allergens_company_product_idx',
                );
            });
        }
    }
}
