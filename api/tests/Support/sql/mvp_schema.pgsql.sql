-- Issue #9482 : ces 9 tables sont CREATE plus bas dans ce fichier mais
-- n'avaient pas de DROP correspondant. `loadPostgresFixtureDrops()` ne
-- supprime que les tables listées ici : sur une base où la fixture avait déjà
-- été construite (marqueur `__mvp_fixture_ready` invalidé par un
-- RefreshTenantDatabase), le CREATE rejoué échouait en
-- `42P07 relation "user_employee_links" already exists` — observé sur
-- CommissionServiceTest en suite complète. La liste DROP doit rester le
-- miroir exact de la liste CREATE.
DROP TABLE IF EXISTS public.user_employee_links CASCADE;
DROP TABLE IF EXISTS public.platform_identity_provider_settings CASCADE;
DROP TABLE IF EXISTS public.platform_password_reset_tokens CASCADE;
DROP TABLE IF EXISTS public.company_sso_configs CASCADE;
DROP TABLE IF EXISTS public.platform_oauth_configs CASCADE;
DROP TABLE IF EXISTS public.platform_alert_dismissals CASCADE;
DROP TABLE IF EXISTS public.feature_flag_audits CASCADE;
DROP TABLE IF EXISTS public.edge_nodes CASCADE;
DROP TABLE IF EXISTS public.edge_licenses CASCADE;
DROP TABLE IF EXISTS public.sync_queue CASCADE;
DROP TABLE IF EXISTS public.sync_logs CASCADE;
DROP TABLE IF EXISTS public.user_invitations CASCADE;
DROP TABLE IF EXISTS public.public_device_tokens CASCADE;
DROP TABLE IF EXISTS public.platform_announcement_companies CASCADE;
DROP TABLE IF EXISTS public.platform_impersonation_sessions CASCADE;
DROP TABLE IF EXISTS public.platform_announcements CASCADE;
DROP TABLE IF EXISTS public.marketing_leads CASCADE;
DROP TABLE IF EXISTS public.super_admins CASCADE;
DROP TABLE IF EXISTS public.user_lookups CASCADE;
DROP TABLE IF EXISTS public.webhook_events CASCADE;
DROP TABLE IF EXISTS public.personal_access_tokens CASCADE;
DROP TABLE IF EXISTS public.languages CASCADE;
DROP TABLE IF EXISTS public.partner_referrals CASCADE;
DROP TABLE IF EXISTS public.partner_audit_logs CASCADE;
DROP TABLE IF EXISTS public.commissions CASCADE;
DROP TABLE IF EXISTS public.partner_payout_requests CASCADE;
DROP TABLE IF EXISTS public.partners CASCADE;
DROP TABLE IF EXISTS public.companies CASCADE;
DROP TABLE IF EXISTS public.users CASCADE;
DROP TABLE IF EXISTS public.plans CASCADE;
DROP TABLE IF EXISTS shared_tenants.evaluations CASCADE;
DROP TABLE IF EXISTS shared_tenants.features CASCADE;
DROP TABLE IF EXISTS shared_tenants.payrolls CASCADE;
DROP TABLE IF EXISTS shared_tenants.projects CASCADE;
DROP TABLE IF EXISTS shared_tenants.tasks CASCADE;
DROP TABLE IF EXISTS shared_tenants.notifications CASCADE;
DROP TABLE IF EXISTS shared_tenants.departments CASCADE;
DROP TABLE IF EXISTS shared_tenants.positions CASCADE;
DROP TABLE IF EXISTS shared_tenants.sites CASCADE;
DROP TABLE IF EXISTS shared_tenants.salary_advances CASCADE;
DROP TABLE IF EXISTS shared_tenants.leave_balance_logs CASCADE;
DROP TABLE IF EXISTS shared_tenants.leave_balances CASCADE;
DROP TABLE IF EXISTS shared_tenants.absences CASCADE;
DROP TABLE IF EXISTS shared_tenants.absence_types CASCADE;
DROP TABLE IF EXISTS shared_tenants.camera_access_logs CASCADE;
DROP TABLE IF EXISTS shared_tenants.camera_permissions CASCADE;
DROP TABLE IF EXISTS shared_tenants.camera_access_tokens CASCADE;
DROP TABLE IF EXISTS shared_tenants.cameras CASCADE;
DROP TABLE IF EXISTS shared_tenants.attendance_kiosks CASCADE;
DROP TABLE IF EXISTS shared_tenants.biometric_enrollment_requests CASCADE;
DROP TABLE IF EXISTS shared_tenants.attendance_correction_requests CASCADE;
DROP TABLE IF EXISTS shared_tenants.attendance_logs CASCADE;
DROP TABLE IF EXISTS shared_tenants.employees CASCADE;
DROP TABLE IF EXISTS shared_tenants.schedules CASCADE;
DROP TABLE IF EXISTS shared_tenants.onboarding_steps CASCADE;
DROP TABLE IF EXISTS shared_tenants.social_contributions CASCADE;
DROP TABLE IF EXISTS shared_tenants.employee_documents CASCADE;

CREATE TABLE public.plans (
    id serial PRIMARY KEY,
    name varchar(50) NOT NULL,
    price_monthly numeric(10, 2) NOT NULL DEFAULT 0,
    price_yearly numeric(10, 2) NOT NULL DEFAULT 0,
    max_employees integer NULL,
    features jsonb NULL DEFAULT '{}'::jsonb,
    trial_days smallint NOT NULL DEFAULT 14,
    is_active boolean NOT NULL DEFAULT true
);

-- Growth module: users (required by partners)
-- #7975 — miroir EXACT des migrations publiques 2026_05_02_100001 (création)
-- + 2026_08_26_000003 (personal_statuses) : pas de DEFAULT '' sur les noms,
-- provider DEFAULT 'email', google_id UNIQUE, personal_statuses jsonb.
CREATE TABLE public.users (
    id bigserial PRIMARY KEY,
    first_name varchar(255) NOT NULL,
    last_name varchar(255) NOT NULL,
    email varchar(255) NOT NULL,
    password_hash varchar(255) NULL,
    phone varchar(255) NULL,
    google_id varchar(255) NULL,
    avatar_url varchar(255) NULL,
    provider varchar(255) NOT NULL DEFAULT 'email',
    preferred_language varchar(2) NOT NULL DEFAULT 'fr',
    status varchar(255) NOT NULL DEFAULT 'active',
    personal_statuses jsonb NULL,
    email_verified_at timestamp NULL,
    phone_e164 varchar(16) NULL,
    phone_verified_at timestamp NULL,
    deletion_requested_at timestamp NULL,
    purge_scheduled_at timestamp NULL,
    last_login_at timestamp NULL,
    failed_login_attempts integer NOT NULL DEFAULT 0,
    locked_until timestamp NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX users_email_unique ON public.users (email);
CREATE UNIQUE INDEX users_google_id_unique ON public.users (google_id);
CREATE UNIQUE INDEX users_phone_e164_unique ON public.users (phone_e164) WHERE phone_e164 IS NOT NULL;

CREATE TABLE public.public_device_tokens (
    id bigserial PRIMARY KEY,
    user_id bigint NOT NULL,
    token varchar(255) NOT NULL UNIQUE,
    platform varchar(20) NOT NULL DEFAULT 'unknown',
    device_name varchar(120) NULL,
    last_seen_at timestamp NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX public_device_tokens_user_id_index ON public.public_device_tokens (user_id);


CREATE TABLE public.companies (
    id uuid PRIMARY KEY,
    name varchar(255) NOT NULL,
    slug varchar(255) NOT NULL,
    sector varchar(255) NOT NULL,
    country char(2) NOT NULL,
    city varchar(255) NOT NULL,
    address varchar(255) NULL,
    email varchar(255) NOT NULL,
    phone varchar(255) NULL,
    plan_id integer NULL,
    referrer_partner_id bigint NULL,
    schema_name varchar(63) NOT NULL,
    tenancy_type varchar(20) NOT NULL DEFAULT 'shared',
    status varchar(20) NOT NULL DEFAULT 'active',
    subscription_start date NULL,
    subscription_end date NULL,
    language char(2) NOT NULL DEFAULT 'fr',
    timezone varchar(50) NOT NULL DEFAULT 'Africa/Algiers',
    currency char(3) NOT NULL DEFAULT 'DZD',
    -- BOS-O-01 / #8625 : intention Trade portee jusqu'au tenant.
    -- Sans ces colonnes, toute creation de company via le modele reel echoue.
    market_type varchar(20) NULL,
    trade_profile varchar(20) NULL,
    notes text NULL,
    features jsonb NOT NULL DEFAULT '{}'::jsonb,
    metadata jsonb NOT NULL DEFAULT '{}'::jsonb,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX companies_slug_unique ON public.companies (slug);
CREATE UNIQUE INDEX companies_email_unique ON public.companies (email);


-- Lien employé ↔ compte utilisateur (migration 2026_05_02_100001,
-- table publique lue par PlatformUsersController /admin/users).
-- Créée après public.companies (FK uuid) et public.users.
CREATE TABLE public.user_employee_links (
    id bigserial PRIMARY KEY,
    user_id bigint NOT NULL REFERENCES public.users(id) ON DELETE CASCADE,
    employee_id bigint NOT NULL,
    company_id uuid NOT NULL REFERENCES public.companies(id),
    status varchar(20) NOT NULL DEFAULT 'pending',
    linked_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE UNIQUE INDEX user_employee_links_user_id_company_id_unique ON public.user_employee_links (user_id, company_id);

-- Audit des bascules de feature flags par tenant (migration 2026_08_30_000001,
-- MAT-010 #5868 — écrite par FeatureFlagAuditRecorder via PlatformCompanyFeatureController).
CREATE TABLE public.feature_flag_audits (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    flag_key varchar(80) NOT NULL,
    previous_value boolean NOT NULL,
    new_value boolean NOT NULL,
    source varchar(40) NOT NULL DEFAULT 'platform_controller',
    actor_user_id bigint NULL,
    created_at timestamptz NOT NULL DEFAULT now()
);

CREATE INDEX feature_flag_audits_company_id_index ON public.feature_flag_audits (company_id);
CREATE INDEX feature_flag_audits_company_key_idx ON public.feature_flag_audits (company_id, flag_key, created_at);

-- Growth module tables
CREATE TABLE public.partners (
    id bigserial PRIMARY KEY,
    user_id bigint NOT NULL,
    referral_code varchar(255) NOT NULL,
    default_commission_rate integer NOT NULL DEFAULT 1000,
    tax_rate integer NOT NULL DEFAULT 0,
    status varchar(30) NOT NULL DEFAULT 'active',
    application_status varchar(30) NOT NULL DEFAULT 'pending',
    payment_details text NULL,
    payout_threshold integer NOT NULL DEFAULT 5000,
    payout_cycle varchar(30) NOT NULL DEFAULT 'monthly',
    type varchar(30) NOT NULL DEFAULT 'individual',
    name varchar(150) NULL,
    email varchar(150) NULL,
    phone varchar(40) NULL,
    website varchar(255) NULL,
    company_id uuid NULL,
    employee_id bigint NULL,
    commission_rate numeric(6,4) NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE UNIQUE INDEX partners_referral_code_unique ON public.partners (referral_code);

CREATE TABLE public.commissions (
    id bigserial PRIMARY KEY,
    partner_id bigint NOT NULL,
    company_id uuid NOT NULL,
    payment_id bigint NOT NULL,
    amount integer NOT NULL,
    net_amount integer NULL,
    currency char(3) NOT NULL DEFAULT 'DZD',
    applied_rate integer NOT NULL,
    exchange_rate numeric(15, 8) NOT NULL DEFAULT 1.0,
    original_amount integer NULL,
    original_currency char(3) NULL,
    status varchar(30) NOT NULL DEFAULT 'pending',
    approved_at timestamptz NULL,
    paid_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE TABLE public.partner_payout_requests (
    id bigserial PRIMARY KEY,
    partner_id bigint NOT NULL,
    amount integer NOT NULL,
    currency char(3) NOT NULL,
    status varchar(30) NOT NULL DEFAULT 'pending',
    admin_notes text NULL,
    processed_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE TABLE public.partner_referrals (
    id bigserial PRIMARY KEY,
    partner_id bigint NOT NULL,
    company_id uuid NOT NULL,
    referred_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

-- #8523 (gotcha 7) \u2014 piste d'audit des d\u00e9cisions plateforme sur les partenaires.
-- La table \u00e9tait cr\u00e9\u00e9e UNIQUEMENT dans la branche sqlite de
-- CreatesMvpSchema (code mort en CI, qui tourne en pgsql) : tout test
-- v\u00e9rifiant qu'une d\u00e9cision de commission/versement est audit\u00e9e \u00e9chouait en
-- `relation "partner_audit_logs" does not exist`. Le trou masquait un bug
-- r\u00e9el : l'audit n'\u00e9tait jamais \u00e9crit (voir GrowthAdminController).
CREATE TABLE public.partner_audit_logs (
    id bigserial PRIMARY KEY,
    admin_id bigint NOT NULL,
    auditable_type varchar(255) NOT NULL,
    auditable_id varchar(255) NOT NULL,
    event varchar(255) NOT NULL,
    old_values jsonb NULL,
    new_values jsonb NULL,
    reason text NULL,
    ip_address varchar(45) NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX partner_audit_logs_auditable_index
    ON public.partner_audit_logs (auditable_type, auditable_id);


CREATE TABLE public.languages (
    code char(2) PRIMARY KEY,
    name_fr varchar(50) NOT NULL,
    name_native varchar(50) NOT NULL,
    is_rtl boolean NOT NULL DEFAULT false,
    is_active boolean NOT NULL DEFAULT true,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE TABLE shared_tenants.schedules (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    site_id integer NULL,
    name varchar(100) NOT NULL,
    start_time time NOT NULL,
    end_time time NOT NULL,
    break_minutes smallint NOT NULL DEFAULT 60,
    break_rules jsonb NULL,
    work_days jsonb NULL,
    rest_days jsonb NULL,
    leave_rules jsonb NULL,
    assignment_notes text NULL,
    late_tolerance_minutes smallint NOT NULL DEFAULT 15,
    overtime_threshold_daily numeric(4, 2) NOT NULL DEFAULT 8.00,
    overtime_threshold_weekly numeric(5, 2) NOT NULL DEFAULT 40.00,
    is_default boolean NOT NULL DEFAULT false,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX schedules_company_id_index ON shared_tenants.schedules (company_id);

CREATE TABLE shared_tenants.onboarding_steps (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    step_key varchar(50) NOT NULL,
    title varchar(200) NOT NULL,
    description text NULL,
    status varchar(20) NOT NULL DEFAULT 'pending',
    completed_at timestamptz NULL,
    completed_by integer NULL,
    "order" smallint NOT NULL DEFAULT 0,
    required boolean NOT NULL DEFAULT true,
    metadata jsonb NOT NULL DEFAULT '{}'::jsonb,
    created_at timestamptz NULL,
    updated_at timestamptz NULL,
    CONSTRAINT onboarding_steps_company_step_unique UNIQUE (company_id, step_key)
);

CREATE INDEX onboarding_steps_company_id_index ON shared_tenants.onboarding_steps (company_id);

CREATE TABLE shared_tenants.social_contributions (
    id bigserial PRIMARY KEY,
    company_id uuid NULL,
    country_code varchar(2) NOT NULL,
    name varchar(150) NOT NULL,
    code varchar(50) NOT NULL,
    type varchar(20) NOT NULL,
    rate numeric(8, 4) NOT NULL,
    cap numeric(14, 2) NULL,
    effective_from date NOT NULL,
    effective_to date NULL,
    legal_reference varchar(255) NULL,
    validation_status varchar(20) NOT NULL DEFAULT 'approved',
    validated_by integer NULL,
    validated_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL,
    CONSTRAINT social_contributions_code_unique UNIQUE (code)
);

CREATE INDEX social_contributions_country_type_effective_index
    ON shared_tenants.social_contributions (country_code, type, effective_from);

CREATE TABLE shared_tenants.employees (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    schedule_id integer NULL,
    department_id integer NULL,
    position_id integer NULL,
    site_id integer NULL,
    matricule varchar(20) NULL,
    zkteco_id varchar(50) NULL,
    badge_number varchar(50) NULL,
    first_name varchar(100) NOT NULL DEFAULT '',
    middle_name varchar(100) NULL,
    last_name varchar(100) NOT NULL DEFAULT '',
    preferred_name varchar(100) NULL,
    email varchar(150) NOT NULL,
    -- #6531 (2026_08_31_000006) : identite Google (sub) liee a l'employe.
    -- La fixture pgsql ne l'avait pas alors que le chemin sqlite avait ete
    -- resynchronise en #8004 : 16 tests Google SSO echouaient en 42703.
    google_id varchar(255) NULL,
    personal_email varchar(150) NULL,
    recovery_email varchar(150) NULL,
    phone varchar(30) NULL,
    personal_phone varchar(30) NULL,
    password_hash varchar(255) NOT NULL,
    date_of_birth date NULL,
    place_of_birth varchar(120) NULL,
    gender char(1) NULL,
    nationality char(2) NULL,
    marital_status varchar(30) NULL,
    address_line varchar(255) NULL,
    postal_code varchar(20) NULL,
    contract_type varchar(20) NOT NULL DEFAULT 'CDI',
    contract_start date NOT NULL DEFAULT CURRENT_DATE,
    contract_end date NULL,
    salary_type varchar(20) NOT NULL DEFAULT 'fixed',
    salary_base numeric(10, 2) NOT NULL DEFAULT 0,
    hourly_rate numeric(10, 2) NULL,
    payment_method varchar(50) NOT NULL DEFAULT 'bank_transfer',
    role varchar(20) NOT NULL DEFAULT 'employee',
    manager_role varchar(30) NULL,
    manager_id integer NULL,
    leave_balance numeric(6, 2) NOT NULL DEFAULT 0,
    status varchar(20) NOT NULL DEFAULT 'active',
    two_fa_secret varchar(32) NULL,
    two_fa_enabled_at timestamptz NULL,
    two_fa_recovery_codes json NULL,
    preferred_language char(2) NULL,
    photo_path varchar(255) NULL,
    iban varchar(255) NULL,
    bank_account varchar(255) NULL,
    national_id varchar(255) NULL,
    pas_rate numeric(5,2) NULL,
    pas_identifier varchar(64) NULL,
    biometric_face_enabled boolean NOT NULL DEFAULT false,
    biometric_fingerprint_enabled boolean NOT NULL DEFAULT false,
    biometric_face_reference_path varchar(255) NULL,
    biometric_fingerprint_reference_path varchar(255) NULL,
    biometric_consent_at timestamptz NULL,
    invitation_accepted_at timestamptz NULL,
    emergency_contact_name varchar(150) NULL,
    emergency_contact_phone varchar(30) NULL,
    emergency_contact_relation varchar(60) NULL,
    failed_login_attempts smallint NOT NULL DEFAULT 0,
    locked_until timestamptz NULL,
    last_login_at timestamptz NULL,
    email_verified_at timestamptz NULL,
    email_bounced_at timestamptz NULL,
    email_bounce_reason varchar(255) NULL,
    extra_data jsonb NULL,
    metadata jsonb NOT NULL DEFAULT '{}'::jsonb,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX employees_email_unique ON shared_tenants.employees (email);
CREATE UNIQUE INDEX employees_company_id_matricule_unique ON shared_tenants.employees (company_id, matricule);
-- #6531 : PostgreSQL autorise plusieurs NULL sur un index unique.
CREATE UNIQUE INDEX employees_google_id_unique ON shared_tenants.employees (google_id);

CREATE TABLE shared_tenants.attendance_logs (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    employee_id integer NOT NULL,
    schedule_id integer NULL,
    date date NOT NULL,
    session_number smallint NOT NULL DEFAULT 1,
    check_in timestamptz NULL,
    check_out timestamptz NULL,
    method varchar(20) NOT NULL DEFAULT 'mobile',
    source_device_code varchar(40) NULL,
    external_event_id varchar(100) NULL,
    biometric_type varchar(20) NULL,
    synced_from_offline boolean NOT NULL DEFAULT false,
    work_type varchar(30) NOT NULL DEFAULT 'normal',
    punch_note text NULL,
    punch_meta jsonb NULL,
    punch_photo_path varchar(255) NULL,
    status varchar(20) NOT NULL DEFAULT 'incomplete',
    hours_worked numeric(5, 2) NULL,
    overtime_hours numeric(5, 2) NOT NULL DEFAULT 0,
    late_minutes smallint NOT NULL DEFAULT 0,
    gps_lat numeric(10, 8) NULL,
    gps_lng numeric(11, 8) NULL,
    corrected_by integer NULL,
    correction_note text NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX attendance_logs_external_event_id_unique
    ON shared_tenants.attendance_logs (external_event_id);
CREATE UNIQUE INDEX attendance_logs_employee_id_date_session_number_unique
    ON shared_tenants.attendance_logs (employee_id, date, session_number);
CREATE INDEX attendance_logs_employee_id_date_index
    ON shared_tenants.attendance_logs (employee_id, date);
CREATE INDEX attendance_logs_company_id_index
    ON shared_tenants.attendance_logs (company_id);

CREATE TABLE shared_tenants.attendance_correction_requests (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    attendance_log_id bigint NULL,
    date date NOT NULL,
    requested_check_in timestamptz NOT NULL,
    requested_check_out timestamptz NULL,
    reason text NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'pending',
    reviewed_by integer NULL,
    reviewed_at timestamptz NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX attendance_correction_requests_company_id_index
    ON shared_tenants.attendance_correction_requests (company_id);
CREATE INDEX attendance_correction_requests_employee_id_index
    ON shared_tenants.attendance_correction_requests (employee_id);
CREATE INDEX attendance_correction_requests_status_index
    ON shared_tenants.attendance_correction_requests (status);
CREATE INDEX attendance_correction_requests_date_index
    ON shared_tenants.attendance_correction_requests (date);

CREATE TABLE shared_tenants.attendance_period_closures (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    period_start date NOT NULL,
    period_end date NOT NULL,
    closed_by integer NULL,
    closed_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT attendance_period_closures_unique UNIQUE (company_id, period_start, period_end)
);

CREATE INDEX attendance_period_closures_company_id_index
    ON shared_tenants.attendance_period_closures (company_id);

CREATE TABLE shared_tenants.biometric_enrollment_requests (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    approver_employee_id integer NULL,
    status varchar(20) NOT NULL DEFAULT 'pending',
    requested_face_enabled boolean NOT NULL DEFAULT false,
    requested_fingerprint_enabled boolean NOT NULL DEFAULT false,
    requested_face_reference_path varchar(255) NULL,
    requested_fingerprint_reference_path varchar(255) NULL,
    requested_fingerprint_device_id varchar(100) NULL,
    request_source varchar(30) NOT NULL DEFAULT 'mobile',
    employee_note text NULL,
    manager_note text NULL,
    submitted_at timestamptz NULL,
    approved_at timestamptz NULL,
    rejected_at timestamptz NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX biometric_enrollment_requests_company_id_index
    ON shared_tenants.biometric_enrollment_requests (company_id);
CREATE INDEX biometric_enrollment_requests_employee_id_index
    ON shared_tenants.biometric_enrollment_requests (employee_id);
CREATE INDEX biometric_enrollment_requests_approver_employee_id_index
    ON shared_tenants.biometric_enrollment_requests (approver_employee_id);

CREATE TABLE shared_tenants.attendance_kiosks (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    name varchar(100) NOT NULL,
    location_label varchar(120) NULL,
    device_code varchar(64) NOT NULL,
    sync_token_hash varchar(255) NULL,
    status varchar(20) NOT NULL DEFAULT 'active',
    biometric_mode varchar(30) NOT NULL DEFAULT 'fingerprint',
    trusted_device_label varchar(120) NULL,
    last_seen_at timestamptz NULL,
    last_sync_at timestamptz NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX attendance_kiosks_device_code_unique
    ON shared_tenants.attendance_kiosks (device_code);
CREATE INDEX attendance_kiosks_company_id_index
    ON shared_tenants.attendance_kiosks (company_id);

CREATE TABLE shared_tenants.cameras (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    name varchar(100) NOT NULL,
    rtsp_url text NOT NULL,
    location varchar(200) NULL,
    is_active boolean NOT NULL DEFAULT true,
    thumbnail_path varchar(255) NULL,
    sort_order smallint NOT NULL DEFAULT 0,
    created_by integer NOT NULL,
    stream_path_override varchar(100) NULL,
    metadata jsonb NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL,
    deleted_at timestamp NULL
);

CREATE TABLE shared_tenants.camera_access_tokens (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    camera_id integer NOT NULL,
    token varchar(64) NOT NULL,
    label varchar(150) NULL,
    granted_to_email varchar(150) NULL,
    granted_to_name varchar(100) NULL,
    granted_by integer NOT NULL,
    permissions jsonb NULL,
    expires_at timestamptz NOT NULL,
    last_used_at timestamptz NULL,
    use_count integer NOT NULL DEFAULT 0,
    is_revoked boolean NOT NULL DEFAULT false,
    ip_whitelist jsonb NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX camera_access_tokens_token_unique
    ON shared_tenants.camera_access_tokens (token);

CREATE TABLE shared_tenants.camera_permissions (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    camera_id integer NOT NULL,
    employee_id integer NOT NULL,
    can_view boolean NOT NULL DEFAULT true,
    can_share boolean NOT NULL DEFAULT false,
    can_manage boolean NOT NULL DEFAULT false,
    granted_by integer NOT NULL,
    granted_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at timestamptz NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX camera_permissions_camera_id_employee_id_unique
    ON shared_tenants.camera_permissions (camera_id, employee_id);

CREATE TABLE shared_tenants.camera_access_logs (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    camera_id integer NOT NULL,
    employee_id integer NULL,
    access_token_id integer NULL,
    actor_type varchar(20) NOT NULL,
    action varchar(40) NOT NULL,
    reason varchar(60) NULL,
    ip_address varchar(45) NULL,
    user_agent varchar(255) NULL,
    metadata jsonb NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE shared_tenants.audit_logs (
    id bigserial PRIMARY KEY,
    company_id uuid NULL,
    user_id integer NULL,
    action varchar(100) NOT NULL,
    module varchar(100) NULL,
    request_id varchar(64) NULL,
    auditable_type varchar(100) NULL,
    auditable_id bigint NULL,
    old_values jsonb NULL,
    new_values jsonb NULL,
    ip_address varchar(45) NULL,
    user_agent varchar(255) NULL,
    metadata jsonb NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX audit_logs_company_id_created_at_index
    ON shared_tenants.audit_logs (company_id, created_at);
CREATE INDEX audit_logs_auditable_type_auditable_id_index
    ON shared_tenants.audit_logs (auditable_type, auditable_id);
CREATE INDEX audit_logs_module_index
    ON shared_tenants.audit_logs (module);
CREATE INDEX audit_logs_request_id_index
    ON shared_tenants.audit_logs (request_id);

-- Issue #5326 (G3) : registre des documents du dossier employé. Table ajoutée
-- au fixture MVP car la fiche employé (EmployeeResource) calcule le badge
-- « dossier complet » sur la relation employeeDocuments (#5365 a créé le
-- fixture avant cette migration tenant — miroir de
-- 2026_08_23_000010_create_employee_documents_table).
CREATE TABLE shared_tenants.employee_documents (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    type varchar(40) NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'received',
    document_date date NULL,
    reference varchar(100) NULL,
    url text NULL,
    notes text NULL,
    uploaded_by integer NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);
CREATE INDEX employee_documents_company_id_employee_id_index
    ON shared_tenants.employee_documents (company_id, employee_id);
CREATE INDEX employee_documents_company_id_index
    ON shared_tenants.employee_documents (company_id);
CREATE INDEX employee_documents_employee_id_index
    ON shared_tenants.employee_documents (employee_id);

CREATE TABLE shared_tenants.absence_types (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    name varchar(100) NOT NULL,
    code varchar(30) NOT NULL,
    is_paid boolean NOT NULL DEFAULT true,
    deducts_leave boolean NOT NULL DEFAULT true,
    requires_proof boolean NOT NULL DEFAULT false,
    max_days_once integer NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

-- Issue #5967 : index unique composite (company_id, code) — chaque tenant a
-- ses propres codes standards sans collision inter-tenant (remplace l'ancien
-- index unique global sur `code` seul qui cassait le seed multi-tenant).
CREATE UNIQUE INDEX absence_types_company_id_code_unique
    ON shared_tenants.absence_types (company_id, code);

CREATE TABLE shared_tenants.absences (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    absence_type_id integer NOT NULL,
    start_date date NOT NULL,
    end_date date NOT NULL,
    days_count smallint NOT NULL DEFAULT 1,
    status varchar(20) NOT NULL DEFAULT 'pending',
    reason text NULL,
    proof_path varchar(255) NULL,
    approved_by integer NULL,
    rejected_reason text NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

-- #9077 — `leave_balances` manquait alors que la migration tenant
-- `2026_05_10_000003_create_leave_management_tables.php` la crée en production.
-- Trois tests AI (`EmployeeLeaveBalanceToolTest`) échouaient en QueryException
-- sur une table qui n'existe qu'en test. La fixture doit refléter le schéma
-- réel, pas un sous-ensemble commode.
CREATE TABLE shared_tenants.leave_balances (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    absence_type_id integer NOT NULL,
    balance numeric(6, 2) NOT NULL DEFAULT 0,
    used numeric(6, 2) NOT NULL DEFAULT 0,
    pending numeric(6, 2) NOT NULL DEFAULT 0,
    year smallint NOT NULL,
    updated_at timestamptz NOT NULL DEFAULT now(),
    CONSTRAINT leave_balances_employee_type_year_unique
        UNIQUE (employee_id, absence_type_id, year)
);

CREATE TABLE shared_tenants.leave_balance_logs (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    delta numeric(8, 2) NOT NULL,
    reason varchar(60) NOT NULL,
    reference_id integer NOT NULL DEFAULT 0,
    balance_after numeric(8, 2) NOT NULL,
    created_at timestamptz NULL
);

CREATE TABLE shared_tenants.salary_advances (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    amount numeric(12, 2) NOT NULL,
    currency char(3) NULL,
    reason text NULL,
    proof_path varchar(255) NULL,
    status varchar(20) NOT NULL DEFAULT 'pending',
    approved_by integer NULL,
    manager_approved_at timestamptz NULL,
    manager_approved_by bigint NULL,
    payment_declared_at timestamptz NULL,
    payment_declared_by bigint NULL,
    payment_reference varchar(255) NULL,
    payment_note text NULL,
    employee_confirmed_at timestamptz NULL,
    dispute_reason text NULL,
    disputed_at timestamptz NULL,
    dispute_resolved_at timestamptz NULL,
    dispute_resolved_by bigint NULL,
    dispute_resolution_note text NULL,
    validation_status varchar(32) NOT NULL DEFAULT 'pending',
    decision_comment text NULL,
    repayment_months smallint NOT NULL DEFAULT 1,
    monthly_deduction numeric(12, 2) NULL,
    amount_remaining numeric(12, 2) NOT NULL DEFAULT 0,
    repayment_plan jsonb NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE TABLE shared_tenants.evaluations (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id integer NOT NULL,
    evaluator_id integer NOT NULL,
    period varchar(20) NOT NULL,
    score numeric(4, 2) NULL,
    criteria jsonb NOT NULL DEFAULT '[]'::jsonb,
    strengths text NULL,
    improvements text NULL,
    overall_comment text NULL,
    status varchar(20) NOT NULL DEFAULT 'draft',
    acknowledged_at timestamptz NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX evaluations_employee_id_period_evaluator_id_unique
    ON shared_tenants.evaluations (employee_id, period, evaluator_id);

CREATE TABLE shared_tenants.features (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    key varchar(100) NOT NULL,
    title varchar(200) NOT NULL,
    description text NOT NULL,
    endpoint varchar(500) NOT NULL,
    http_methods jsonb NOT NULL,
    parameters jsonb NOT NULL,
    response_schema jsonb NOT NULL,
    permissions jsonb NOT NULL,
    mobile_version_min varchar(20) NOT NULL,
    mobile_version_max varchar(20) NULL,
    api_version varchar(20) NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'active',
    metadata jsonb NOT NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE UNIQUE INDEX features_key_unique ON shared_tenants.features (key);
CREATE UNIQUE INDEX features_company_id_key_unique
    ON shared_tenants.features (company_id, key);
CREATE INDEX features_company_id_status_index
    ON shared_tenants.features (company_id, status);
CREATE INDEX features_status_index ON shared_tenants.features (status);
CREATE INDEX features_api_version_index ON shared_tenants.features (api_version);
CREATE INDEX features_mobile_version_min_index
    ON shared_tenants.features (mobile_version_min);
CREATE INDEX features_status_api_version_index
    ON shared_tenants.features (status, api_version);

CREATE TABLE shared_tenants.payrolls (
    id bigserial PRIMARY KEY,
    company_id uuid NULL,
    employee_id integer NOT NULL,
    period_month smallint NOT NULL,
    period_year smallint NOT NULL,
    gross_salary numeric(12, 2) NOT NULL DEFAULT 0,
    net_salary numeric(12, 2) NOT NULL DEFAULT 0,
    status varchar(20) NOT NULL DEFAULT 'draft',
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX payrolls_company_id_index ON shared_tenants.payrolls (company_id);

CREATE TABLE shared_tenants.projects (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    name varchar(150) NOT NULL,
    created_by integer NOT NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX projects_company_id_index ON shared_tenants.projects (company_id);

CREATE TABLE shared_tenants.tasks (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    title varchar(200) NOT NULL,
    created_by integer NOT NULL,
    assigned_to jsonb NOT NULL DEFAULT '[]'::jsonb,
    priority varchar(20) NOT NULL DEFAULT 'normal',
    status varchar(20) NOT NULL DEFAULT 'todo',
    category varchar(100) NULL,
    checklist jsonb NULL,
    visibility varchar(20) NOT NULL DEFAULT 'visible',
    description text NULL,
    due_date timestamptz NOT NULL,
    estimated_minutes integer NULL,
    completed_minutes integer NULL,
    completed_at timestamptz NULL,
    completion_note text NULL,
    performance_score numeric(5, 2) NULL,
    recurrence_rule varchar(120) NULL,
    template_key varchar(100) NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX tasks_company_id_index ON shared_tenants.tasks (company_id);

CREATE TABLE shared_tenants.task_comments (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    task_id integer NOT NULL,
    author_id integer NOT NULL,
    content text NOT NULL,
    created_at timestamptz NULL
);

CREATE INDEX task_comments_task_id_created_at_index ON shared_tenants.task_comments (task_id, created_at);

CREATE TABLE shared_tenants.notifications (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    employee_id integer NOT NULL,
    type varchar(100) NOT NULL,
    title varchar(200) NOT NULL,
    body text NOT NULL,
    data jsonb NULL,
    is_read boolean NOT NULL DEFAULT false,
    read_at timestamptz NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX notifications_company_id_index ON shared_tenants.notifications (company_id);
CREATE INDEX notifications_employee_id_is_read_index
    ON shared_tenants.notifications (employee_id, is_read);
CREATE INDEX notifications_created_at_index ON shared_tenants.notifications (created_at);

CREATE TABLE shared_tenants.departments (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    name varchar(150) NOT NULL,
    manager_id integer NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX departments_company_id_index ON shared_tenants.departments (company_id);

CREATE TABLE shared_tenants.positions (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    name varchar(150) NOT NULL,
    department_id integer NOT NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX positions_company_id_index ON shared_tenants.positions (company_id);

CREATE TABLE shared_tenants.sites (
    id serial PRIMARY KEY,
    company_id uuid NULL,
    name varchar(150) NOT NULL,
    -- BOS-T-01 / #8624 : miroir de 2026_10_17_120000_8624_sites_first_class.
    -- Sans ces colonnes, un site cree par le modele reel (provisioning, CRUD)
    -- echoue en "column does not exist".
    code varchar(30) NULL,
    site_type varchar(30) NULL,
    status varchar(20) NOT NULL DEFAULT 'active',
    timezone varchar(50) NULL,
    currency char(3) NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX sites_company_id_index ON shared_tenants.sites (company_id);

CREATE TABLE public.personal_access_tokens (
    id bigserial PRIMARY KEY,
    tokenable_type varchar(255) NOT NULL,
    tokenable_id bigint NOT NULL,
    name varchar(255) NOT NULL,
    token varchar(64) NOT NULL,
    abilities text NULL,
    last_used_at timestamp NULL,
    expires_at timestamp NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE UNIQUE INDEX personal_access_tokens_token_unique
    ON public.personal_access_tokens (token);

CREATE TABLE public.user_lookups (
    email varchar(150) PRIMARY KEY,
    company_id uuid NOT NULL,
    schema_name varchar(63) NOT NULL,
    employee_id integer NOT NULL,
    role varchar(20) NOT NULL
);

CREATE TABLE public.webhook_events (
    id bigserial PRIMARY KEY,
    source varchar(32) NOT NULL,
    event_id varchar(191) NOT NULL,
    payload_hash char(64) NOT NULL,
    response_code smallint NOT NULL DEFAULT 0,
    response_body text NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE UNIQUE INDEX webhook_events_source_event_id_unique ON public.webhook_events (source, event_id);

CREATE TABLE public.super_admins (
    id serial PRIMARY KEY,
    name varchar(100) NOT NULL,
    email varchar(150) NOT NULL,
    password_hash varchar(255) NOT NULL,
    status varchar(20) NOT NULL DEFAULT 'active',
    platform_role varchar(32) NOT NULL DEFAULT 'super_admin',
    two_fa_secret varchar(32) NULL,
    last_login_at timestamptz NULL,
    created_at timestamptz NULL
);

CREATE UNIQUE INDEX super_admins_email_unique ON public.super_admins (email);

-- Platform identity provider settings and password recovery (platform admin auth).
CREATE TABLE public.platform_identity_provider_settings (
    id smallint PRIMARY KEY CHECK (id = 1),
    settings text NOT NULL,
    updated_by varchar(180) NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE public.platform_password_reset_tokens (
    id bigserial PRIMARY KEY,
    super_admin_id integer NOT NULL REFERENCES public.super_admins(id) ON DELETE CASCADE,
    token_hash char(64) NOT NULL UNIQUE,
    expires_at timestamptz NOT NULL,
    used_at timestamptz NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE INDEX platform_password_reset_admin_expiry_index
    ON public.platform_password_reset_tokens (super_admin_id, expires_at);

CREATE TABLE public.user_invitations (
    id uuid PRIMARY KEY,
    company_id uuid NOT NULL,
    schema_name varchar(63) NOT NULL,
    employee_id integer NOT NULL,
    email varchar(150) NOT NULL,
    role varchar(20) NOT NULL,
    manager_role varchar(30) NULL,
    invited_by_type varchar(20) NOT NULL,
    invited_by_email varchar(150) NOT NULL,
    token_hash varchar(64) NOT NULL,
    expires_at timestamptz NOT NULL,
    accepted_at timestamptz NULL,
    last_sent_at timestamptz NULL,
    metadata jsonb NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE UNIQUE INDEX user_invitations_token_hash_unique
    ON public.user_invitations (token_hash);

-- PA2-COMM-005 — Platform-wide announcements (public schema).
CREATE TABLE public.platform_announcements (
    id bigserial PRIMARY KEY,
    created_by integer NOT NULL,
    title varchar(200) NOT NULL,
    body text NOT NULL,
    category varchar(20) NOT NULL DEFAULT 'news',
    severity varchar(20) NOT NULL DEFAULT 'normal',
    audience_type varchar(20) NOT NULL DEFAULT 'all',
    published_at timestamptz NULL,
    expires_at timestamptz NULL,
    companies_count integer NOT NULL DEFAULT 0,
    recipients_count integer NOT NULL DEFAULT 0,
    created_at timestamp NULL,
    updated_at timestamp NULL
);

CREATE INDEX platform_announcements_published_at_index ON public.platform_announcements (published_at);
CREATE INDEX platform_announcements_audience_type_index ON public.platform_announcements (audience_type);

CREATE TABLE public.platform_announcement_companies (
    id bigserial PRIMARY KEY,
    platform_announcement_id bigint NOT NULL REFERENCES public.platform_announcements(id) ON DELETE CASCADE,
    company_id uuid NOT NULL,
    created_at timestamptz NULL
);

CREATE UNIQUE INDEX platform_announcement_companies_unique
    ON public.platform_announcement_companies (platform_announcement_id, company_id);
CREATE INDEX platform_announcement_companies_company_id_index
    ON public.platform_announcement_companies (company_id);

-- PA2-MKT-007 — Marketing acquisition leads (public schema, not tenant-scoped).
CREATE TABLE public.marketing_leads (
    id bigserial PRIMARY KEY,
    external_id varchar(80) NOT NULL,
    type varchar(30) NOT NULL,
    email varchar(255) NOT NULL,
    locale varchar(5) NOT NULL DEFAULT 'fr',
    country varchar(2) NULL,
    page varchar(300) NULL,
    source varchar(120) NULL,
    campaign varchar(120) NULL,
    ip varchar(64) NULL,
    referrer varchar(500) NULL,
    payload jsonb NULL,
    status varchar(20) NOT NULL DEFAULT 'new',
    note text NULL,
    converted_company_id uuid NULL,
    crm_forwarded boolean NOT NULL DEFAULT false,
    email_forwarded boolean NOT NULL DEFAULT false,
    captured_at timestamptz NULL,
    created_at timestamp NULL,
    updated_at timestamp NULL,
    -- Etat migre final : `2026_07_26_000001` cree la contrainte avec les 4
    -- types d'origine, puis `2026_09_01_000001_6692` (`solution_survey`) et
    -- `2026_10_13_000100_8440` (`equity_interest`) la remplacent. La fixture
    -- doit refleter la liste FINALE, sinon un lead `solution_survey` echoue
    -- avec `violates check constraint "marketing_leads_type_check"`.
    CONSTRAINT marketing_leads_type_check CHECK (type IN ('signup', 'demo_request', 'newsletter', 'contact', 'solution_survey', 'equity_interest')),
    CONSTRAINT marketing_leads_status_check CHECK (status IN ('new', 'contacted', 'qualified', 'converted', 'rejected'))
);

CREATE UNIQUE INDEX marketing_leads_external_id_unique ON public.marketing_leads (external_id);
CREATE INDEX marketing_leads_type_index ON public.marketing_leads (type);
CREATE INDEX marketing_leads_source_index ON public.marketing_leads (source);
CREATE INDEX marketing_leads_status_index ON public.marketing_leads (status);
CREATE INDEX marketing_leads_created_at_index ON public.marketing_leads (created_at);

-- PA2-ADM-006 — Secure super-admin impersonation sessions (public schema).
CREATE TABLE public.platform_impersonation_sessions (
    id bigserial PRIMARY KEY,
    super_admin_id integer NOT NULL,
    company_id uuid NOT NULL,
    employee_id bigint NOT NULL,
    personal_access_token_id bigint NULL,
    company_name varchar(200) NULL,
    employee_name varchar(200) NULL,
    employee_email varchar(150) NULL,
    reason varchar(500) NOT NULL,
    ip_address varchar(45) NULL,
    expires_at timestamptz NOT NULL,
    ended_at timestamptz NULL,
    ended_by integer NULL,
    created_at timestamptz NULL
);

CREATE INDEX platform_impersonation_sessions_super_admin_id_index ON public.platform_impersonation_sessions (super_admin_id);
CREATE INDEX platform_impersonation_sessions_company_id_index ON public.platform_impersonation_sessions (company_id);
CREATE INDEX platform_impersonation_sessions_employee_id_index ON public.platform_impersonation_sessions (employee_id);
CREATE INDEX platform_impersonation_sessions_expires_at_index ON public.platform_impersonation_sessions (expires_at);

-- SSO configs (public, FK to companies)
CREATE TABLE IF NOT EXISTS public.company_sso_configs (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    provider varchar(20) NOT NULL,
    config jsonb NOT NULL DEFAULT '{}',
    is_active boolean NOT NULL DEFAULT false,
    created_at timestamptz NULL,
    updated_at timestamptz NULL,
    UNIQUE (company_id)
);

-- Device tokens (shared_tenants)
CREATE TABLE IF NOT EXISTS shared_tenants.device_tokens (
    id bigserial PRIMARY KEY,
    employee_id bigint NOT NULL,
    company_id uuid NOT NULL,
    token varchar(512) NOT NULL,
    platform varchar(20) NOT NULL,
    device_name varchar(120) NULL,
    is_active boolean NOT NULL DEFAULT true,
    last_used_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL,
    UNIQUE (employee_id, token)
);

-- Calendar connections (shared_tenants)
CREATE TABLE IF NOT EXISTS shared_tenants.calendar_connections (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id bigint NOT NULL,
    provider varchar(20) NOT NULL,
    access_token text NULL,
    refresh_token text NULL,
    calendar_id varchar(255) NULL,
    token_expires_at timestamptz NULL,
    sync_leaves boolean NOT NULL DEFAULT true,
    sync_training boolean NOT NULL DEFAULT true,
    is_active boolean NOT NULL DEFAULT true,
    last_synced_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL,
    UNIQUE (employee_id, provider)
);

-- Calendar events (shared_tenants)
CREATE TABLE IF NOT EXISTS shared_tenants.calendar_events (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    employee_id bigint NOT NULL,
    external_event_id varchar(255) NULL,
    provider varchar(20) NOT NULL DEFAULT 'google',
    title varchar(255) NOT NULL,
    description text NULL,
    starts_at timestamptz NOT NULL,
    ends_at timestamptz NOT NULL,
    all_day boolean NOT NULL DEFAULT false,
    source_type varchar(30) NOT NULL,
    source_id bigint NOT NULL,
    sync_status varchar(20) NOT NULL DEFAULT 'pending',
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

-- ZKTeco devices (shared_tenants)
CREATE TABLE IF NOT EXISTS shared_tenants.zkteco_devices (
    id bigserial PRIMARY KEY,
    company_id uuid NOT NULL,
    serial_number varchar(100) NOT NULL UNIQUE,
    sync_token_hash varchar(255) NULL,
    name varchar(120) NOT NULL,
    ip_address varchar(45) NULL,
    port smallint NOT NULL DEFAULT 4370,
    protocol varchar(20) NOT NULL DEFAULT 'tcp',
    location_label varchar(120) NULL,
    status varchar(20) NOT NULL DEFAULT 'offline',
    model varchar(60) NULL,
    firmware_version varchar(60) NULL,
    employee_capacity integer NOT NULL DEFAULT 1000,
    fingerprint_capacity integer NOT NULL DEFAULT 3000,
    face_capacity integer NOT NULL DEFAULT 500,
    last_heartbeat_at timestamptz NULL,
    last_sync_at timestamptz NULL,
    capabilities jsonb NULL,
    punch_methods jsonb NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE TABLE IF NOT EXISTS shared_tenants.company_settings (
    key varchar(100) PRIMARY KEY,
    value text NOT NULL,
    value_type varchar(20) NOT NULL DEFAULT 'string',
    updated_at timestamptz NULL
);

CREATE TABLE IF NOT EXISTS shared_tenants.zkteco_sync_logs (
    id bigserial PRIMARY KEY,
    zkteco_device_id bigint NOT NULL REFERENCES shared_tenants.zkteco_devices(id) ON DELETE CASCADE,
    direction varchar(10) NOT NULL DEFAULT 'pull',
    sync_type varchar(20) NOT NULL DEFAULT 'attendance',
    records_count integer NOT NULL DEFAULT 0,
    errors_count integer NOT NULL DEFAULT 0,
    status varchar(20) NOT NULL DEFAULT 'started',
    error_message text NULL,
    started_at timestamptz NOT NULL,
    completed_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);
CREATE INDEX IF NOT EXISTS zkteco_sync_logs_device_created_idx ON shared_tenants.zkteco_sync_logs (zkteco_device_id, created_at);

-- EdgeSync module tables (public schema — shared across tenants)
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
);

CREATE INDEX IF NOT EXISTS edge_nodes_company_id_status_idx ON public.edge_nodes (company_id, status);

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
);

CREATE TABLE IF NOT EXISTS public.sync_queue (
    id uuid PRIMARY KEY,
    edge_node_id uuid NOT NULL REFERENCES public.edge_nodes(id) ON DELETE CASCADE,
    entity_type varchar(100) NOT NULL,
    entity_id varchar(255) NOT NULL,
    operation varchar(20) NOT NULL,
    payload jsonb NOT NULL,
    status varchar(50) NOT NULL DEFAULT 'pending',
    attempt_count integer NOT NULL DEFAULT 0,
    conflict_resolution varchar(50) NULL,
    conflict_note text NULL,
    -- #7452 — parité avec la migration tenant #6554 : clé de dédup des rejeux
    -- PushEdgeRecords (insertOrIgnore absorbé par l'unique ci-dessous).
    dedup_key varchar(64) NULL,
    synced_at timestamptz NULL,
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

CREATE UNIQUE INDEX IF NOT EXISTS sync_queue_dedup_unique ON public.sync_queue (edge_node_id, dedup_key);
CREATE INDEX IF NOT EXISTS sync_queue_edge_node_status_idx ON public.sync_queue (edge_node_id, status);
CREATE INDEX IF NOT EXISTS sync_queue_entity_idx ON public.sync_queue (entity_type, entity_id);

CREATE TABLE IF NOT EXISTS public.edge_licenses (
    id uuid PRIMARY KEY,
    company_id uuid NOT NULL,
    edge_node_id uuid NOT NULL UNIQUE REFERENCES public.edge_nodes(id) ON DELETE CASCADE,
    license_key varchar(255) NOT NULL UNIQUE,
    signed_payload text NOT NULL,
    allowed_features jsonb NOT NULL DEFAULT '[]',
    max_employees integer NOT NULL DEFAULT 50,
    issued_at timestamptz NOT NULL,
    expires_at timestamptz NOT NULL,
    last_validated_at timestamptz NULL,
    validation_status varchar(50) NOT NULL DEFAULT 'valid',
    created_at timestamptz NULL,
    updated_at timestamptz NULL
);

-- Cockpit super-admin (contrat SPA admin, issue #1764)
CREATE TABLE IF NOT EXISTS public.platform_alert_dismissals (
    id bigserial PRIMARY KEY,
    alert_key varchar(120) NOT NULL UNIQUE,
    dismissed_by bigint NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS public.platform_oauth_configs (
    provider varchar(40) PRIMARY KEY,
    client_id varchar(255) NULL,
    client_secret_encrypted text NULL,
    redirect_uri varchar(500) NULL,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- Module Marketing Phase 1 (migration 2026_07_16_000001) : connexion d'un
-- tenant a un profil d'agregateur de publication. Absente de la fixture pgsql
-- alors que le chemin sqlite l'avait : 42P01 « relation social_accounts does
-- not exist » sur les tests de connexion sociale.
CREATE TABLE IF NOT EXISTS shared_tenants.social_accounts (
    id serial PRIMARY KEY,
    company_id uuid NOT NULL,
    provider varchar(30) NOT NULL DEFAULT 'ayrshare',
    provider_profile_ref text NOT NULL,
    connected_platforms jsonb NULL,
    display_name varchar(120) NULL,
    status varchar(20) NOT NULL DEFAULT 'active',
    last_error text NULL,
    connected_at timestamptz NULL,
    created_by integer NULL,
    created_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at timestamptz NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX social_accounts_company_id_index ON shared_tenants.social_accounts (company_id);
CREATE UNIQUE INDEX social_accounts_company_id_provider_unique ON shared_tenants.social_accounts (company_id, provider);
