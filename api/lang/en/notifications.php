<?php

return [
    'task_comment_added_title' => 'New comment on ":task"',
    'task_comment_added_body' => ':author added a new comment to a task you are involved in.',
    'conversation_group_added_title' => 'Added to the conversation ":thread"',
    'conversation_group_added_body' => 'You were added to a group conversation.',
    'attendance_geofence_alert_title' => 'Out-of-zone punch: :employee',
    'attendance_geofence_alert_body' => ':employee :phase outside the expected work zone (:distance m from the allowed :radius m radius).',
    'attendance_geofence_alert_phase_check_in' => 'checked in',
    'attendance_geofence_alert_phase_check_out' => 'checked out',

    'generic_title' => 'Leopardo HR notification',
    'accounting_payment_reminder_title' => 'Payment reminder',
    'accounting_payment_reminder_body' => 'Invoice {document_number} ({document_total}) is unpaid since {due_date} — reminder day {days_overdue}.',
    'generic_body' => 'New information is available in your space.',
    'fuel_incident_reported_title' => 'Incident reported (station :station_id)',
    'fuel_incident_reported_body' => 'An incident with severity :severity was reported for station :station_id.',
    'fuel_stock_low_title' => 'Low stock (station :station_id)',
    'fuel_stock_low_body' => 'Product :product is below the threshold (:level L) for station :station_id.',

    'absence_approved_title' => 'Leave request approved',
    'absence_approved_body' => 'Your leave request has been approved.',

    'absence_rejected_title' => 'Leave request rejected',
    'absence_rejected_body' => 'Your leave request has been rejected.',

    'payroll_ready_title' => 'Payslip available',
    'payroll_ready_body' => 'Your new payslip is available in your space.',
    'payroll_ready_body_with_period' => 'Your :period payslip is ready.',

    'security_alert_title' => 'Security alert',
    'security_alert_body' => 'A sensitive action was just detected on your account.',

    'platform_announcement_title' => 'Leopardo platform announcement',
    'platform_announcement_body' => 'A new platform announcement is available.',

    // SUPERAPP-P1 (#8760) — contact request received on the public gateway.
    'public_contact_request_title' => 'New public contact request',
    'public_contact_request_body' => ':sender_name contacted you from your public profile (:target_slug).',

    'company_announcement_title' => 'Company announcement',
    'company_announcement_body' => 'A new announcement was published in your company.',

    'payment_document_ready_title' => 'Document ready',
    'payment_document_ready_body' => 'Your payment document is generated and available to download.',
    'weekly_manager_digest_title' => 'Weekly team digest',
    'weekly_manager_digest_body' => 'Week of :week_start — Team of :team_size person(s) · :present attendance(s) recorded · :pending_absences pending absence(s) · :pending_advances pending advance(s) · :pending_corrections pending correction(s).',

    'edu_admission_converted_title' => 'New admission converted',
    'edu_admission_converted_body' => 'Admission :admission_number for :student_name was converted to a student.',
    'edu_absence_recorded_title' => 'Absence recorded',
    'edu_absence_recorded_body' => ':student_name is :status on :date.',
    'edu_report_card_published_title' => 'Report card published',
    'edu_report_card_published_body' => ':student_name report card (:period) has been published.',

    // #8423 (M-20) — VTC ride lifecycle notifications.
    'vtc_ride_accepted_title' => 'Driver on the way',
    'vtc_ride_accepted_body' => ':driver accepted your ride :reference.',
    'vtc_ride_expired_title' => 'No driver available',
    'vtc_ride_expired_body' => 'Your ride :reference could not find a driver right now. Please try again in a few minutes.',
    'vtc_ride_completed_title' => 'Ride completed',
    'vtc_ride_completed_body' => 'Your ride :reference is completed. Amount: :price.',
    'vtc_ride_completed_driver_body' => 'Ride :reference completed — amount :price.',
    // #8464 — cancellation notified to the non-acting party.
    'vtc_ride_cancelled_title' => 'Ride cancelled',
    'vtc_ride_cancelled_body' => 'Your ride :reference was cancelled. Reason: :reason.',
    'vtc_ride_cancelled_driver_body' => 'Ride :reference was cancelled. Reason: :reason.',

    // COULOIR 16 — M3-bis (#9142) — public client's first daily habit.
    'public_merchant_reply_title' => 'New reply',
    'public_merchant_reply_body' => ':merchant replied to you.',
    'public_activity_status_title' => 'Your order moved forward',
    'verinox_support_reply_title' => 'Your support request has a reply',
    'verinox_support_reply_body' => 'The Verinox support team added a new reply to your request.',
    'verinox_support_reply_cta' => 'Open customer portal',
    'public_activity_status_body' => ':merchant — :reference: :status.',
    'public_merchant_fallback' => 'The merchant',
    // Real `OrderStatus` values (BC-25) — an unknown status is returned as-is.
    'public_status_draft' => 'draft',
    'public_status_open' => 'received',
    'public_status_in_preparation' => 'being prepared',
    'public_status_ready' => 'ready',
    'public_status_served' => 'served',
    'public_status_paid' => 'paid',
    'public_status_closed' => 'completed',
    'public_status_cancelled' => 'cancelled',
    'public_status_refunded' => 'refunded',
    // Booking statuses (other verticals).
    'public_status_pending' => 'pending',
    'public_status_confirmed' => 'confirmed',
    'public_status_completed' => 'completed',
    'public_status_rejected' => 'declined',
];
