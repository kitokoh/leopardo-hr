<?php

return [
    'task_comment_added_title' => '":task" görevine yeni yorum',
    'task_comment_added_body' => ':author, ilgili olduğunuz bir göreve yeni bir yorum ekledi.',
    'conversation_group_added_title' => '":thread" konuşmasına eklendiniz',
    'conversation_group_added_body' => 'Bir grup konuşmasına eklendiniz.',
    'attendance_geofence_alert_title' => 'Bölge dışı giriş/çıkış: :employee',
    'attendance_geofence_alert_body' => ':employee beklenen çalışma bölgesinin dışında :phase (:distance m, izin verilen yarıçap :radius m).',
    'attendance_geofence_alert_phase_check_in' => 'giriş yaptı',
    'attendance_geofence_alert_phase_check_out' => 'çıkış yaptı',

    'generic_title' => 'Leopardo RH bildirimi',
    'accounting_payment_reminder_title' => 'Ödeme hatırlatması',
    'accounting_payment_reminder_body' => '{document_number} numaralı fatura ({document_total}) {due_date} tarihinden beri ödenmedi — {days_overdue}. gün hatırlatması.',
    'generic_body' => 'Alanınızda yeni bilgi mevcut.',
    'fuel_incident_reported_title' => 'Olay bildirildi (istasyon :station_id)',
    'fuel_incident_reported_body' => ':station_id istasyonu için :severity seviyesinde bir olay bildirildi.',
    'fuel_stock_low_title' => 'Düşük stok (istasyon :station_id)',
    'fuel_stock_low_body' => ':station_id istasyonunda :product ürünü eşiğin altında (:level L).',

    'absence_approved_title' => 'İzin talebi onaylandı',
    'absence_approved_body' => 'İzin talebiniz onaylandı.',

    'absence_rejected_title' => 'İzin talebi reddedildi',
    'absence_rejected_body' => 'İzin talebiniz reddedildi.',

    'payroll_ready_title' => 'Bordro hazır',
    'payroll_ready_body' => 'Yeni bordronuz alanınızda mevcut.',
    'payroll_ready_body_with_period' => ':period bordronuz hazır.',

    'security_alert_title' => 'Güvenlik uyarısı',
    'security_alert_body' => 'Hesabınızda hassas bir işlem tespit edildi.',

    'platform_announcement_title' => 'Leopardo platform duyurusu',
    'platform_announcement_body' => 'Yeni bir platform duyurusu mevcut.',

    // SUPERAPP-P1 (#8760) — genel gecitten gelen iletisim talebi.
    'public_contact_request_title' => 'Yeni genel iletisim talebi',
    'public_contact_request_body' => ':sender_name size genel profilinizden (:target_slug) ulasti.',

    'company_announcement_title' => 'Şirket duyurusu',
    'company_announcement_body' => 'Şirketinizde yeni bir duyuru yayınlandı.',

    'payment_document_ready_title' => 'Belge hazır',
    'payment_document_ready_body' => 'Ödeme belgeniz oluşturuldu ve indirilmeye hazır.',
    'weekly_manager_digest_title' => 'Haftalık ekip özeti',
    'weekly_manager_digest_body' => ':week_start haftası — :team_size kişilik ekip · :present kayıtlı devam · :pending_absences bekleyen izin · :pending_advances bekleyen avans · :pending_corrections bekleyen düzeltme.',

    'edu_admission_converted_title' => 'Yeni kayıt dönüştürüldü',
    'edu_admission_converted_body' => ':student_name için :admission_number kaydı öğrenciye dönüştürüldü.',
    'edu_absence_recorded_title' => 'Devamsızlık kaydedildi',
    'edu_absence_recorded_body' => ':student_name :date tarihinde :status.',
    'edu_report_card_published_title' => 'Karne yayınlandı',
    'edu_report_card_published_body' => ':student_name karnesi (:period) yayınlandı.',

    // #8423 (M-20) — VTC yolculuk yaşam döngüsü bildirimleri.
    'vtc_ride_accepted_title' => 'Sürücü yolda',
    'vtc_ride_accepted_body' => ':driver, :reference numaralı yolculuğunuzu kabul etti.',
    'vtc_ride_expired_title' => 'Uygun sürücü yok',
    'vtc_ride_expired_body' => ':reference numaralı yolculuğunuz için şu anda sürücü bulunamadı. Birkaç dakika sonra tekrar deneyin.',
    'vtc_ride_completed_title' => 'Yolculuk tamamlandı',
    'vtc_ride_completed_body' => ':reference numaralı yolculuğunuz tamamlandı. Tutar: :price.',
    'vtc_ride_completed_driver_body' => ':reference yolculuğu tamamlandı — tutar :price.',
    // #8464 — iptal, işlemi yapmayan tarafa bildirilir.
    'vtc_ride_cancelled_title' => 'Yolculuk iptal edildi',
    'vtc_ride_cancelled_body' => ':reference numaralı yolculuğunuz iptal edildi. Sebep: :reason.',
    'vtc_ride_cancelled_driver_body' => ':reference numaralı yolculuk iptal edildi. Sebep: :reason.',

    // COULOIR 16 — M3-bis (#9142) — genel müşterinin ilk günlük alışkanlığı.
    'public_merchant_reply_title' => 'Yeni yanıt',
    'public_merchant_reply_body' => ':merchant size yanıt verdi.',
    'public_activity_status_title' => 'Siparişiniz ilerledi',
    'verinox_support_reply_title' => 'Destek talebinize yanıt verildi',
    'verinox_support_reply_body' => 'Verinox destek ekibi talebinize yeni bir yanıt ekledi.',
    'verinox_support_reply_cta' => 'Müşteri panelini açın',
    'public_activity_status_body' => ':merchant — :reference: :status.',
    'public_merchant_fallback' => 'Satıcı',
    // Gerçek `OrderStatus` değerleri (BC-25) — bilinmeyen durum olduğu gibi döner.
    'public_status_draft' => 'taslak',
    'public_status_open' => 'alındı',
    'public_status_in_preparation' => 'hazırlanıyor',
    'public_status_ready' => 'hazır',
    'public_status_served' => 'servis edildi',
    'public_status_paid' => 'ödendi',
    'public_status_closed' => 'tamamlandı',
    'public_status_cancelled' => 'iptal edildi',
    'public_status_refunded' => 'iade edildi',
    // Rezervasyon durumları (diğer dikeyler).
    'public_status_pending' => 'beklemede',
    'public_status_confirmed' => 'onaylandı',
    'public_status_completed' => 'tamamlandı',
    'public_status_rejected' => 'reddedildi',
];
