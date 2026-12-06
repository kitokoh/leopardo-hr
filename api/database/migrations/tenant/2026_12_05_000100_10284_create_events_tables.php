<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Verticale EVENTS (#10284) — schema tenant complet.
 *
 * ## Pourquoi une seule migration pour 9 tables
 *
 * Les tables forment UN agregat de lecture : un evenement sans ses types de
 * billets, ses commandes, ses invites, son budget et sa checklist n'a aucun
 * sens. Les separer en 9 migrations donnerait 9 etats intermediaires ou le
 * schema est incoherent — et 9 occasions d'oublier la RLS sur l'une d'elles
 * (lecon #9897 : une table oubliee est une fuite silencieuse).
 *
 * ## Conventions respectees
 *
 * - `company_id` uuid, **sans FK** (conventions migrations tenant §2.6) ;
 * - index nommes explicitement (`{table}_{colonnes}_index`) ;
 * - idempotente (`schemaTableExists`) ;
 * - `down()` ne detruit QUE ce que ce fichier cree (lecon #8207) ;
 * - RLS posee dans le MEME lot que la creation (ADR-9879).
 *
 * ## Le choix des montants en `bigInteger`
 *
 * Tous les montants sont des ENTIERS de centimes (`price_minor`,
 * `amount_minor`). Un `decimal` ou un `float` sur de l'argent finit par
 * produire des ecarts d'arrondi qui font echouer une reconciliation de
 * caisse ; un entier ne peut pas deriver. La devise accompagne toujours le
 * montant : un total sans devise n'est pas un montant.
 */
return new class extends Migration
{
    /** Tables creees par ce fichier, dans l'ordre de dependance logique. */
    private const TABLES = [
        'events',
        'event_ticket_types',
        'event_ticket_orders',
        'event_tickets',
        'event_guests',
        'event_tasks',
        'event_budget_lines',
        'event_vendors',
        'event_check_ins',
    ];

    public function up(): void
    {
        if (! schemaTableExists('events')) {
            Schema::create('events', function (Blueprint $table): void {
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

        if (! schemaTableExists('event_ticket_types')) {
            Schema::create('event_ticket_types', function (Blueprint $table): void {
                $table->id();
                $table->uuid('company_id');
                $table->unsignedBigInteger('event_id');
                $table->string('name', 120);
                $table->text('description')->nullable();
                // Entier de centimes : jamais de flottant sur de l'argent.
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

        if (! schemaTableExists('event_ticket_orders')) {
            Schema::create('event_ticket_orders', function (Blueprint $table): void {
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

        if (! schemaTableExists('event_tickets')) {
            Schema::create('event_tickets', function (Blueprint $table): void {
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

        if (! schemaTableExists('event_guests')) {
            Schema::create('event_guests', function (Blueprint $table): void {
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
                // Jeton de reponse publique : opaque, jamais l'id.
                $table->string('rsvp_token', 64)->nullable();
                $table->timestamp('responded_at')->nullable();
                $table->timestamps();

                $table->index(['company_id', 'event_id', 'rsvp_status'], 'event_guests_company_event_status_index');
                $table->unique(['company_id', 'rsvp_token'], 'event_guests_company_token_unique');
            });
        }

        if (! schemaTableExists('event_tasks')) {
            Schema::create('event_tasks', function (Blueprint $table): void {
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

        if (! schemaTableExists('event_budget_lines')) {
            Schema::create('event_budget_lines', function (Blueprint $table): void {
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

        if (! schemaTableExists('event_vendors')) {
            Schema::create('event_vendors', function (Blueprint $table): void {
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

        if (! schemaTableExists('event_check_ins')) {
            Schema::create('event_check_ins', function (Blueprint $table): void {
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

        $this->applyRowLevelSecurity();
    }

    /**
     * ADR-9879 — la politique est posee au moment de la creation.
     *
     * Une table creee sans politique est une table qu'on oublie : le lot
     * #9896 a du « reparer des politiques manquantes » precisement parce que
     * la RLS avait ete traitee comme une etape ulterieure.
     */
    private function applyRowLevelSecurity(): void
    {
        foreach (self::TABLES as $table) {
            if (! schemaTableExists($table)) {
                continue;
            }

            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY");

            DB::statement("DROP POLICY IF EXISTS {$table}_tenant_isolation ON {$table}");
            DB::statement(<<<SQL
                CREATE POLICY {$table}_tenant_isolation
                ON {$table}
                USING (company_id::text = current_setting('app.current_company_id', true))
                WITH CHECK (company_id::text = current_setting('app.current_company_id', true))
                SQL);
        }
    }

    public function down(): void
    {
        // Ordre inverse : les lignes avant les entetes.
        foreach (array_reverse(self::TABLES) as $table) {
            Schema::dropIfExists($table);
        }
    }
};
