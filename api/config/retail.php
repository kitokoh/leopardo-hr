<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Retail — Paiement en ligne marketplace (BC-17 RETAIL, #7812)
    |--------------------------------------------------------------------------
    |
    | Le code d'adaptateur est configuré globalement; les secrets et le mode
    | Chargily viennent obligatoirement du profil de paiement du vendeur.
    | Aucun credential plateforme ne sert de fallback aux commandes publiques.
    |
    | AUCUN secret en dur : toutes les valeurs sensibles passent par env().
    |
    */

    'payments' => [
        // Provider réel par défaut. `mock` n'est autorisé qu'en local/tests.
        // COD (`cash`) reste le défaut du checkout et ne passe pas par ici.
        'provider' => env('RETAIL_PAY_PROVIDER', 'chargily'),

        // Reconciliation : age minimal (minutes) d'un intent pending/
        // processing avant re-verification aupres du provider.
        'reconcile_after_minutes' => (int) env('RETAIL_PAY_RECONCILE_AFTER_MINUTES', 30),

        // Page de retour du web client marketplace (front/marketplace,
        // /paiement/retour) — le PSP y redirige apres paiement.
        'return_url' => env('RETAIL_PAY_RETURN_URL', 'https://leopardo-marche.vercel.app/paiement/retour'),

        // Provider simule (tests Feature / dev local) — le secret sert a
        // signer les webhooks simules (HMAC-SHA256, header `signature`).
        'mock' => [
            'webhook_secret' => env('RETAIL_PAY_MOCK_WEBHOOK_SECRET'),
        ],
    ],
];
