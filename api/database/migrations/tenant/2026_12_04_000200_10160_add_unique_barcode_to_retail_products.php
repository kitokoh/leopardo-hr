<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * #10160 (BC-17 RETAIL) — unicite du code-barres par tenant.
 *
 * Le catalogue Retail portait un simple INDEX sur `(company_id, barcode)`
 * (migration #7672) : deux produits du meme tenant pouvaient donc partager
 * le meme code-barres. Consequence mesuree a l'audit : un scan en caisse
 * resout le produit par une recherche `ilike '%code%'` et peut renvoyer
 * plusieurs lignes — le vendeur encaisse alors le mauvais article, et la
 * reception mobile ne sait pas quel produit incrementer.
 *
 * La resolution EXACTE par code-barres (`GET /retail/products/by-barcode/{code}`)
 * n'est fiable que si le code est unique. On pose donc un index UNIQUE
 * PARTIEL : `barcode IS NOT NULL` (un produit sans code-barres reste
 * autorise, et plusieurs produits peuvent ne pas en avoir).
 *
 * Les doublons eventuels sont neutralises AVANT la creation de l'index : on
 * conserve le code-barres du plus petit `id` (le produit le plus ancien) et
 * on remet les suivants a `NULL`. Une migration qui echouerait sur des
 * donnees existantes bloquerait tout le tenant ; on prefere une perte
 * explicite et tracee (le produit reste identifiable par son SKU).
 *
 * Gardes F-17 : `schemaTableExists()`, idempotente (verifie l'existence de
 * l'index), `down()` ne detruit que ce que `up()` a cree.
 */
return new class extends Migration
{
    private const INDEX = 'retail_products_company_barcode_unique';

    public function up(): void
    {
        if (! schemaTableExists('retail_products')) {
            return;
        }

        if ($this->indexExists()) {
            return;
        }

        // Neutralise les doublons : garde le plus petit id par (tenant, code).
        DB::statement(
            'UPDATE retail_products AS p SET barcode = NULL '
            .'WHERE p.barcode IS NOT NULL AND EXISTS ('
            .'  SELECT 1 FROM retail_products AS q '
            .'  WHERE q.company_id = p.company_id AND q.barcode = p.barcode AND q.id < p.id'
            .')'
        );

        DB::statement(
            'CREATE UNIQUE INDEX '.self::INDEX
            .' ON retail_products (company_id, barcode) WHERE barcode IS NOT NULL'
        );
    }

    public function down(): void
    {
        if (! schemaTableExists('retail_products')) {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS '.self::INDEX);
    }

    private function indexExists(): bool
    {
        $schema = resolveTableSchema('retail_products');

        $row = DB::selectOne(
            'SELECT 1 FROM pg_indexes WHERE schemaname = ? AND indexname = ?',
            [$schema ?? 'public', self::INDEX]
        );

        return $row !== null;
    }
};
