<?php

return [
    'task_comment_added_title' => 'Nouveau commentaire sur « :task »',
    'task_comment_added_body' => ':author a ajouté un nouveau commentaire sur une tâche qui vous concerne.',
    'conversation_group_added_title' => 'Ajouté à la conversation « :thread »',
    'conversation_group_added_body' => 'Vous avez été ajouté à une conversation de groupe.',
    'attendance_geofence_alert_title' => 'Pointage hors zone : :employee',
    'attendance_geofence_alert_body' => ':employee a :phase hors de la zone de travail attendue (:distance m, rayon autorisé :radius m).',
    'attendance_geofence_alert_phase_check_in' => 'pointé son arrivée',
    'attendance_geofence_alert_phase_check_out' => 'pointé son départ',

    'generic_title' => 'Notification Leopardo RH',
    'accounting_payment_reminder_title' => 'Relance de paiement',
    'accounting_payment_reminder_body' => 'La facture {document_number} ({document_total}) est impayée depuis {due_date} — relance J+{days_overdue}.',
    'generic_body' => 'Une nouvelle information est disponible dans votre espace.',
    'fuel_incident_reported_title' => 'Incident signalé (station :station_id)',
    'fuel_incident_reported_body' => 'Un incident de sévérité :severity a été signalé pour la station :station_id.',
    'fuel_stock_low_title' => 'Stock bas (station :station_id)',
    'fuel_stock_low_body' => 'Le produit :product est sous le seuil (:level L) pour la station :station_id.',

    'absence_approved_title' => 'Demande d’absence approuvée',
    'absence_approved_body' => 'Votre demande d’absence a été approuvée.',

    'absence_rejected_title' => 'Demande d’absence refusée',
    'absence_rejected_body' => 'Votre demande d’absence a été refusée.',

    'payroll_ready_title' => 'Bulletin de paie disponible',
    'payroll_ready_body' => 'Votre nouveau bulletin de paie est disponible dans votre espace.',
    'payroll_ready_body_with_period' => 'Votre bulletin de paie :period est prêt.',

    'security_alert_title' => 'Alerte de sécurité',
    'security_alert_body' => 'Une action sensible vient d’être détectée sur votre compte.',

    'platform_announcement_title' => 'Annonce de la plateforme Leopardo',
    'platform_announcement_body' => 'Une nouvelle annonce de la plateforme est disponible.',

    // SUPERAPP-P1 (#8760) — demande de contact recue sur la passerelle publique.
    'public_contact_request_title' => 'Nouvelle demande de contact publique',
    'public_contact_request_body' => ':sender_name vous a contacte depuis votre profil public (:target_slug).',

    'company_announcement_title' => 'Annonce de l’entreprise',
    'company_announcement_body' => 'Une nouvelle annonce a été publiée dans votre entreprise.',

    'payment_document_ready_title' => 'Document prêt',
    'payment_document_ready_body' => 'Votre document de paiement est généré et disponible au téléchargement.',
    'weekly_manager_digest_title' => 'Digest hebdomadaire de votre équipe',
    'weekly_manager_digest_body' => 'Semaine du :week_start — Équipe de :team_size personne(s) · :present présence(s) enregistrée(s) · :pending_absences absence(s) en attente · :pending_advances avance(s) en attente · :pending_corrections correction(s) en attente.',

    'edu_admission_converted_title' => 'Nouvelle admission convertie',
    'edu_admission_converted_body' => 'L\'admission :admission_number de :student_name a été convertie en élève.',
    'edu_absence_recorded_title' => 'Absence enregistrée',
    'edu_absence_recorded_body' => ':student_name est :status le :date.',
    'edu_report_card_published_title' => 'Bulletin publié',
    'edu_report_card_published_body' => 'Le bulletin :period de :student_name a été publié.',

    // #8423 (M-20) — notifications de cycle de vie des courses VTC.
    'vtc_ride_accepted_title' => 'Chauffeur en route',
    'vtc_ride_accepted_body' => ':driver a accepté votre course :reference.',
    'vtc_ride_expired_title' => 'Aucun chauffeur disponible',
    'vtc_ride_expired_body' => 'Votre course :reference n\'a pas trouvé de chauffeur pour le moment. Réessayez dans quelques minutes.',
    'vtc_ride_completed_title' => 'Course terminée',
    'vtc_ride_completed_body' => 'Votre course :reference est terminée. Montant : :price.',
    'vtc_ride_completed_driver_body' => 'Course :reference terminée — montant :price.',
    // #8464 — annulation notifiée à la partie non actrice.
    'vtc_ride_cancelled_title' => 'Course annulée',
    'vtc_ride_cancelled_body' => 'Votre course :reference a été annulée. Motif : :reason.',
    'vtc_ride_cancelled_driver_body' => 'La course :reference a été annulée. Motif : :reason.',

    // COULOIR 16 — M3-bis (#9142) — première habitude quotidienne du client public.
    // Textes simples, sans jargon : le client lit « votre commande », pas « activité ».
    'public_merchant_reply_title' => 'Nouvelle réponse',
    'public_merchant_reply_body' => ':merchant vous a répondu.',
    'public_activity_status_title' => 'Votre commande a avancé',
    'verinox_support_reply_title' => 'Votre demande d’assistance a reçu une réponse',
    'verinox_support_reply_body' => 'L’équipe Verinox a ajouté une réponse à votre demande.',
    'verinox_support_reply_cta' => 'Ouvrir mon espace client',
    'public_activity_status_body' => ':merchant — :reference : :status.',
    'public_merchant_fallback' => 'Le commerçant',
    // Statuts réels de `OrderStatus` (BC-25) — un statut inconnu est renvoyé
    // tel quel par le service plutôt que masqué.
    'public_status_draft' => 'brouillon',
    'public_status_open' => 'reçue',
    'public_status_in_preparation' => 'en préparation',
    'public_status_ready' => 'prête',
    'public_status_served' => 'servie',
    'public_status_paid' => 'payée',
    'public_status_closed' => 'terminée',
    'public_status_cancelled' => 'annulée',
    'public_status_refunded' => 'remboursée',
    // Statuts de réservation (autres verticales).
    'public_status_pending' => 'en attente',
    'public_status_confirmed' => 'confirmée',
    'public_status_completed' => 'terminée',
    'public_status_rejected' => 'refusée',
];
