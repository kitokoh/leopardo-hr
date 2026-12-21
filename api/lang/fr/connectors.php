<?php

declare(strict_types=1);

// Messages du module Connectors (BC-14).
return [
    'schema_violation' => 'La configuration ne respecte pas le schéma du connecteur.',
    'type_removed' => 'Ce type de connecteur n\'existe plus dans le catalogue : la connexion ne peut plus être modifiée.',
    'not_ai' => 'Cette connexion n\'est pas un modèle d\'IA : aucune consommation de tokens à suivre.',
    'usage_invalid' => 'Les compteurs de tokens doivent être des entiers positifs ou nuls.',
    'smtp_test_required' => 'Testez avec succès cette connexion SMTP dans les dernières 24 heures avant de l’activer.',
    'whatsapp_test_required' => 'Vérifiez avec succès le jeton et le numéro WhatsApp Business dans les dernières 24 heures avant activation.',
];
