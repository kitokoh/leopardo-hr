<?php

return [
    'order' => [
        'quantity_positive' => 'Quantité strictement positive requise.',
    ],
    'notifications' => [
        'order_ready_title' => 'Commande prête',
        'order_ready_body' => 'Commande %s prête à être servie (table %s).',
    ],
    'reservation' => [
        'deposit_exists' => 'Un dépôt existe déjà pour cette réservation.',
        'deposit_on_terminated' => "Impossible d'enregistrer un dépôt sur une réservation terminée.",
    ],
    'loyalty' => [
        'opt_in_required' => "L'opt-in RGPD est requis pour activer la fidélité.",
    ],
    'commands' => [
        'outbox_description' => "Consomme les événements d'outbox RestaurantManager dus (idempotent, retry avec backoff, dead-letter).",
        'stock_alert_description' => 'Publie les alertes de seuil de stock RestaurantManager (idempotent, une par jour).',
        'reservation_jobs_description' => 'No-show + rappels de réservation RestaurantManager (idempotent).',
        'stock_alert_scan_result' => '%s (%s) : %d alerte(s) créée(s), %d doublon(s) ignoré(s).',
        'stock_alert_total' => 'Total : %d alerte(s) créée(s), %d doublon(s).',
    ],
    // RESTO-805 (#6226) / RESTO-902 (#7747) — commande en ligne publique.
    'public_shop' => [
        'product_unavailable' => "Ce produit n'est pas disponible à la commande en ligne.",
        'product_not_served' => "Ce produit n'est pas servi par cet établissement.",
        'currency_mismatch' => 'La devise du produit ne correspond pas à celle de la commande.',
        'quantity_invalid' => 'Quantité strictement positive requise.',
        'empty_order' => 'Le panier est vide.',
        'delivery_zone_required' => "Choisissez une zone de livraison pour être livré.",
        'delivery_zone_invalid' => "Cette zone de livraison n'est pas desservie par cet établissement.",
        'delivery_minimum_not_reached' => "Le montant minimum de commande de cette zone n'est pas atteint.",
    ],
    // RESTO-902 (#7747) — avis clients publics.
    'public_reviews' => [
        'order_not_eligible' => "Un avis n'est possible que pour une commande servie ou livrée.",
        'already_reviewed' => 'Un avis a déjà été déposé pour cette commande.',
    ],
    // #10165 — réservation de table en ligne publique.
    'public_reservation' => [
        'slot_full' => 'Ce créneau est complet. Choisissez un autre horaire.',
        'invalid_date' => 'La date demandée est invalide.',
    ],
    // #10217 — libellés du référentiel d'allergènes (INCO 1169/2011).
    'allergens' => [
        'unknown_code' => "Code d'allergène inconnu.",
        'gluten' => 'Gluten',
        'crustaceans' => 'Crustacés',
        'eggs' => 'Œufs',
        'fish' => 'Poisson',
        'peanuts' => 'Arachides',
        'soybeans' => 'Soja',
        'milk' => 'Lait',
        'nuts' => 'Fruits à coque',
        'celery' => 'Céleri',
        'mustard' => 'Moutarde',
        'sesame' => 'Sésame',
        'sulphites' => 'Sulfites',
        'lupin' => 'Lupin',
        'molluscs' => 'Mollusques',
    ],
];
