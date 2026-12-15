<?php

return [
    'task_comment_added_title' => 'تعليق جديد على ":task"',
    'task_comment_added_body' => 'أضاف :author تعليقًا جديدًا على مهمة تشارك فيها.',
    'conversation_group_added_title' => 'تمت إضافتك إلى المحادثة ":thread"',
    'conversation_group_added_body' => 'تمت إضافتك إلى محادثة جماعية.',
    'attendance_geofence_alert_title' => 'تستم خارج المنطقة: :employee',
    'attendance_geofence_alert_body' => ':phase :employee خارج منطقة العمل المتوقعة (:distance متر، النطاق المسموح :radius متر).',
    'attendance_geofence_alert_phase_check_in' => 'سجل الدخول',
    'attendance_geofence_alert_phase_check_out' => 'سجل الخروج',

    'generic_title' => 'إشعار Leopardo RH',
    'accounting_payment_reminder_title' => 'تذكير بالدفع',
    'accounting_payment_reminder_body' => 'الفاتورة {document_number} ({document_total}) غير مدفوعة منذ {due_date} — تذكير اليوم {days_overdue}.',
    'generic_body' => 'تتوفر معلومات جديدة في مساحتك.',
    'fuel_incident_reported_title' => 'تم الإبلاغ عن حادث (محطة :station_id)',
    'fuel_incident_reported_body' => 'تم الإبلاغ عن حادث بخطورة :severity للمحطة :station_id.',
    'fuel_stock_low_title' => 'مخزون منخفض (محطة :station_id)',
    'fuel_stock_low_body' => 'المنتج :product أقل من الحد الأدنى (:level لتر) للمحطة :station_id.',

    'absence_approved_title' => 'تمت الموافقة على طلب الغياب',
    'absence_approved_body' => 'تمت الموافقة على طلب غيابك.',

    'absence_rejected_title' => 'تم رفض طلب الغياب',
    'absence_rejected_body' => 'تم رفض طلب غيابك.',

    'payroll_ready_title' => 'كشف الراتب متاح',
    'payroll_ready_body' => 'كشف راتبك الجديد متاح في مساحتك.',
    'payroll_ready_body_with_period' => 'كشف راتبك لشهر :period جاهز.',

    'security_alert_title' => 'تنبيه أمني',
    'security_alert_body' => 'تم اكتشاف إجراء حساس للتو على حسابك.',

    'platform_announcement_title' => 'إعلان منصة Leopardo',
    'platform_announcement_body' => 'يتوفر إعلان جديد للمنصة.',

    // SUPERAPP-P1 (#8760) — طلب تواصل وصل عبر البوابة العامة.
    'public_contact_request_title' => 'طلب تواصل عام جديد',
    'public_contact_request_body' => 'تواصل معك :sender_name من ملفك العام (:target_slug).',

    'company_announcement_title' => 'إعلان الشركة',
    'company_announcement_body' => 'تم نشر إعلان جديد في شركتك.',

    'payment_document_ready_title' => 'المستند جاهز',
    'payment_document_ready_body' => 'تم إنشاء مسтد مدفوعاتك وهو متاح للتنزيل.',
    'weekly_manager_digest_title' => 'ملخص الفريق الأسبوعي',
    'weekly_manager_digest_body' => 'أسبوع :week_start — فريق من :team_size شخص(ًا) · :present حضور مسجل · :pending_absences غياب قيد الانتظار · :pending_advances سلف قيد الانتظار · :pending_corrections تصحيحات قيد الانتظار.',

    'edu_admission_converted_title' => 'تم تحويل قبول جديد',
    'edu_admission_converted_body' => 'تم تحويل القبول :admission_number للطالب :student_name إلى طالب.',
    'edu_absence_recorded_title' => 'تم تسجيل غياب',
    'edu_absence_recorded_body' => 'الطالب :student_name :status في :date.',
    'edu_report_card_published_title' => 'تم نشر كشف الدرجات',
    'edu_report_card_published_body' => 'تم نشر كشف درجات :student_name (:period).',

    // #8423 (M-20) — إشعارات دورة حياة رحلات VTC.
    'vtc_ride_accepted_title' => 'السائق في الطريق',
    'vtc_ride_accepted_body' => 'قبل :driver رحلتك :reference.',
    'vtc_ride_expired_title' => 'لا يوجد سائق متاح',
    'vtc_ride_expired_body' => 'لم نعثر على سائق لرحلتك :reference حالياً. حاول مرة أخرى بعد دقائق.',
    'vtc_ride_completed_title' => 'اكتملت الرحلة',
    'vtc_ride_completed_body' => 'اكتملت رحلتك :reference. المبلغ: :price.',
    'vtc_ride_completed_driver_body' => 'اكتملت الرحلة :reference — المبلغ :price.',
    // #8464 — إشعار الإلغاء للطرف غير المتسبب.
    'vtc_ride_cancelled_title' => 'تم إلغاء الرحلة',
    'vtc_ride_cancelled_body' => 'تم إلغاء رحلتك :reference. السبب: :reason.',
    'vtc_ride_cancelled_driver_body' => 'تم إلغاء الرحلة :reference. السبب: :reason.',

    // COULOIR 16 — M3-bis (#9142) — أول عادة يومية للعميل العام.
    'public_merchant_reply_title' => 'رد جديد',
    'public_merchant_reply_body' => 'رد عليك :merchant.',
    'public_activity_status_title' => 'تقدّم طلبك',
    'verinox_support_reply_title' => 'تم الرد على طلب الدعم',
    'verinox_support_reply_body' => 'أضاف فريق دعم Verinox ردًا جديدًا إلى طلبك.',
    'verinox_support_reply_cta' => 'افتح بوابة العميل',
    'public_activity_status_body' => ':merchant — :reference: :status.',
    'public_merchant_fallback' => 'التاجر',
    // قيم `OrderStatus` الحقيقية (BC-25) — الحالة غير المعروفة تُعاد كما هي.
    'public_status_draft' => 'مسودة',
    'public_status_open' => 'تم الاستلام',
    'public_status_in_preparation' => 'قيد التحضير',
    'public_status_ready' => 'جاهز',
    'public_status_served' => 'تم التقديم',
    'public_status_paid' => 'مدفوع',
    'public_status_closed' => 'مكتمل',
    'public_status_cancelled' => 'ملغى',
    'public_status_refunded' => 'مسترد',
    // حالات الحجز (قطاعات أخرى).
    'public_status_pending' => 'قيد الانتظار',
    'public_status_confirmed' => 'مؤكَّد',
    'public_status_completed' => 'مكتمل',
    'public_status_rejected' => 'مرفوض',
];
