<?php

namespace App\Providers;

use App\Core\Auth\Domain\Models\Employee;
use App\Core\Tenant\Domain\Models\Site;
use App\Modules\Accounting\Domain\Models\AccountingDocument;
use App\Modules\Accounting\Domain\Models\AccountingFixedAsset;
use App\Modules\Accounting\Domain\Models\AccountingJournalEntry;
use App\Modules\Accounting\Domain\Models\AccountingTaxRate;
use App\Modules\Accounting\Policies\AccountingPolicy;
use App\Modules\Attendance\Domain\Models\ApprovalRequest;
use App\Modules\Attendance\Domain\Models\AttendanceLog;
use App\Modules\Billing\Domain\Models\FeaturePlanMatrix;
use App\Modules\Billing\Domain\Models\Invoice;
use App\Modules\Billing\Domain\Models\Subscription;
use App\Modules\Billing\Domain\Models\WebhookEndpoint;
use App\Modules\Cameras\Domain\Models\Camera;
use App\Modules\Cameras\Domain\Models\CameraAccessToken;
use App\Modules\Cameras\Domain\Models\CameraAlert;
use App\Modules\Cameras\Domain\Models\CameraEvent;
use App\Modules\Cameras\Domain\Policies\CameraAlertPolicy;
use App\Modules\Catalog\Domain\Models\CatalogCategory;
use App\Modules\Catalog\Domain\Models\CatalogProduct;
use App\Modules\Catalog\Domain\Policies\CatalogCategoryPolicy;
use App\Modules\Catalog\Domain\Policies\CatalogProductPolicy;
use App\Modules\Communication\Domain\Models\CommunicationCategory;
use App\Modules\Communication\Domain\Models\CommunicationContactProposal;
use App\Modules\Communication\Domain\Models\CommunicationFollowUp;
use App\Modules\Communication\Domain\Models\CommunicationFollowUpOptOut;
use App\Modules\Communication\Domain\Models\CommunicationFollowUpRule;
use App\Modules\Communication\Domain\Models\CommunicationIntegration;
use App\Modules\Communication\Domain\Models\CommunicationMessage;
use App\Modules\Communication\Domain\Models\CommunicationPendingReply;
use App\Modules\Communication\Domain\Models\CommunicationReplyPolicy;
use App\Modules\Communication\Domain\Models\CommunicationThread;
use App\Modules\Communication\Domain\Policies\CommunicationCategoryPolicy;
use App\Modules\Communication\Domain\Policies\CommunicationContactProposalPolicy;
use App\Modules\Communication\Domain\Policies\CommunicationFollowUpOptOutPolicy;
use App\Modules\Communication\Domain\Policies\CommunicationFollowUpPolicy;
use App\Modules\Communication\Domain\Policies\CommunicationFollowUpRulePolicy;
use App\Modules\Communication\Domain\Policies\CommunicationIntegrationPolicy;
use App\Modules\Communication\Domain\Policies\CommunicationMessagePolicy;
use App\Modules\Communication\Domain\Policies\CommunicationPendingReplyPolicy;
use App\Modules\Communication\Domain\Policies\CommunicationReplyPolicyPolicy;
use App\Modules\Communication\Domain\Policies\CommunicationThreadPolicy;
use App\Modules\CRM\Domain\Models\CrmAccount;
use App\Modules\CRM\Domain\Models\CrmEmailSuppression;
use App\Modules\CRM\Domain\Models\CrmImport;
use App\Modules\CRM\Domain\Models\CrmLead;
use App\Modules\CRM\Policies\CrmImportPolicy;
use App\Modules\CRM\Policies\CrmLeadPolicy;
use App\Modules\CRM\Policies\CrmMergePolicy;
use App\Modules\EduManager\Domain\Models\EduAcademicYear;
use App\Modules\EduManager\Domain\Models\EduAdmission;
use App\Modules\EduManager\Domain\Models\EduAssessment;
use App\Modules\EduManager\Domain\Models\EduAttendance;
use App\Modules\EduManager\Domain\Models\EduCampus;
use App\Modules\EduManager\Domain\Models\EduClass;
use App\Modules\EduManager\Domain\Models\EduCourseSlot;
use App\Modules\EduManager\Domain\Models\EduFee;
use App\Modules\EduManager\Domain\Models\EduGrade;
use App\Modules\EduManager\Domain\Models\EduGuardian;
use App\Modules\EduManager\Domain\Models\EduImport;
use App\Modules\EduManager\Domain\Models\EduReportCard;
use App\Modules\EduManager\Domain\Models\EduStudent;
use App\Modules\EduManager\Domain\Models\EduStudentGuardian;
use App\Modules\EduManager\Domain\Models\EduSubject;
use App\Modules\EduManager\Domain\Models\EduTeacherSubject;
use App\Modules\EduManager\Domain\Policies\EduAcademicYearPolicy;
use App\Modules\EduManager\Domain\Policies\EduAssessmentPolicy;
use App\Modules\EduManager\Domain\Policies\EduAttendancePolicy;
use App\Modules\EduManager\Domain\Policies\EduClassPolicy;
use App\Modules\EduManager\Domain\Policies\EduCourseSlotPolicy;
use App\Modules\EduManager\Domain\Policies\EduFeePolicy;
use App\Modules\EduManager\Domain\Policies\EduGradePolicy;
use App\Modules\EduManager\Domain\Policies\EduImportPolicy;
use App\Modules\EduManager\Domain\Policies\EduReportCardPolicy;
use App\Modules\EduManager\Domain\Policies\EduSubjectPolicy;
use App\Modules\EduManager\Domain\Policies\EduTeacherSubjectPolicy;
use App\Modules\EduManager\Policies\EduAdmissionPolicy;
use App\Modules\EduManager\Policies\EduCampusPolicy;
use App\Modules\EduManager\Policies\EduGuardianPolicy;
use App\Modules\EduManager\Policies\EduStudentGuardianPolicy;
use App\Modules\EduManager\Policies\EduStudentPolicy;
use App\Modules\Fleet\Domain\Models\Vehicle;
use App\Modules\FuelStation\Domain\Models\FuelAccountVisit;
use App\Modules\FuelStation\Domain\Models\FuelAlert;
use App\Modules\FuelStation\Domain\Models\FuelCashSession;
use App\Modules\FuelStation\Domain\Models\FuelCustomer;
use App\Modules\FuelStation\Domain\Models\FuelDelivery;
use App\Modules\FuelStation\Domain\Models\FuelImport;
use App\Modules\FuelStation\Domain\Models\FuelIncident;
use App\Modules\FuelStation\Domain\Models\FuelMaintenanceTask;
use App\Modules\FuelStation\Domain\Models\FuelMeterInterval;
use App\Modules\FuelStation\Domain\Models\FuelMeterReading;
use App\Modules\FuelStation\Domain\Models\FuelMeterRegister;
use App\Modules\FuelStation\Domain\Models\FuelNotificationPreference;
use App\Modules\FuelStation\Domain\Models\FuelOutboxEvent;
use App\Modules\FuelStation\Domain\Models\FuelProduct;
use App\Modules\FuelStation\Domain\Models\FuelProfessionalAccount;
use App\Modules\FuelStation\Domain\Models\FuelPump;
use App\Modules\FuelStation\Domain\Models\FuelReconciliationRun;
use App\Modules\FuelStation\Domain\Models\FuelReportExport;
use App\Modules\FuelStation\Domain\Models\FuelReportSnapshot;
use App\Modules\FuelStation\Domain\Models\FuelSale;
use App\Modules\FuelStation\Domain\Models\FuelShift;
use App\Modules\FuelStation\Domain\Models\FuelShiftAssignment;
use App\Modules\FuelStation\Domain\Models\FuelSite;
use App\Modules\FuelStation\Domain\Models\FuelStation;
use App\Modules\FuelStation\Domain\Models\FuelStockEntry;
use App\Modules\FuelStation\Domain\Models\FuelStockMovement;
use App\Modules\FuelStation\Domain\Models\FuelStockReconciliation;
use App\Modules\FuelStation\Domain\Models\FuelTank;
use App\Modules\FuelStation\Domain\Models\FuelTankDelivery;
use App\Modules\FuelStation\Domain\Policies\FuelAlertPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelCashSessionPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelCrmPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelCustomerPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelEquipmentPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelImportPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelIncidentPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelMaintenanceTaskPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelMetricsPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelOutboxPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelProductPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelReferencePolicy;
use App\Modules\FuelStation\Domain\Policies\FuelReportPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelSalePolicy;
use App\Modules\FuelStation\Domain\Policies\FuelShiftPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelSitePolicy;
use App\Modules\FuelStation\Domain\Policies\FuelStationPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelStockEntryPolicy;
use App\Modules\FuelStation\Domain\Policies\FuelStockPolicy;
use App\Modules\HealthManager\Domain\Models\HealthAdmission;
use App\Modules\HealthManager\Domain\Models\HealthAppointment;
use App\Modules\HealthManager\Domain\Models\HealthBed;
use App\Modules\HealthManager\Domain\Models\HealthCareAct;
use App\Modules\HealthManager\Domain\Models\HealthConsultation;
use App\Modules\HealthManager\Domain\Models\HealthDepartment;
use App\Modules\HealthManager\Domain\Models\HealthInvoice;
use App\Modules\HealthManager\Domain\Models\HealthInvoiceItem;
use App\Modules\HealthManager\Domain\Models\HealthInvoicePayment;
use App\Modules\HealthManager\Domain\Models\HealthPatient;
use App\Modules\HealthManager\Domain\Models\HealthPractitioner;
use App\Modules\HealthManager\Domain\Models\HealthPractitionerSpecialty;
use App\Modules\HealthManager\Domain\Models\HealthPrescription;
use App\Modules\HealthManager\Domain\Models\HealthPrescriptionItem;
use App\Modules\HealthManager\Domain\Models\HealthRoom;
use App\Modules\HealthManager\Domain\Models\HealthSpecialty;
use App\Modules\HealthManager\Domain\Models\HealthStaffRole;
use App\Modules\HealthManager\Domain\Policies\HealthAdmissionPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthAppointmentPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthBedPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthCareActPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthConsultationPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthDepartmentPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthInvoiceItemPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthInvoicePaymentPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthInvoicePolicy;
use App\Modules\HealthManager\Domain\Policies\HealthPatientPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthPractitionerPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthPractitionerSpecialtyPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthPrescriptionItemPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthPrescriptionPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthRoomPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthSpecialtyPolicy;
use App\Modules\HealthManager\Domain\Policies\HealthStaffRolePolicy;
use App\Modules\HospitalityManager\Domain\Models\HospitalityLease;
use App\Modules\HospitalityManager\Domain\Models\HospitalityProperty;
use App\Modules\HospitalityManager\Domain\Models\HospitalityPropertyStaff;
use App\Modules\HospitalityManager\Domain\Models\HospitalityRentPayment;
use App\Modules\HospitalityManager\Domain\Models\HospitalityReservation;
use App\Modules\HospitalityManager\Domain\Models\HospitalityRoomType;
use App\Modules\HospitalityManager\Domain\Models\HospitalityUnit;
use App\Modules\HospitalityManager\Domain\Policies\HospitalityLeasePolicy;
use App\Modules\HospitalityManager\Domain\Policies\HospitalityPropertyPolicy;
use App\Modules\HospitalityManager\Domain\Policies\HospitalityPropertyStaffPolicy;
use App\Modules\HospitalityManager\Domain\Policies\HospitalityRentPaymentPolicy;
use App\Modules\HospitalityManager\Domain\Policies\HospitalityReservationPolicy;
use App\Modules\HospitalityManager\Domain\Policies\HospitalityRoomTypePolicy;
use App\Modules\HospitalityManager\Domain\Policies\HospitalityUnitPolicy;
use App\Modules\HR\Domain\Models\Contract;
use App\Modules\HR\Domain\Models\Department;
use App\Modules\HR\Domain\Models\Evaluation;
use App\Modules\HR\Domain\Models\OnboardingStep;
use App\Modules\HR\Domain\Models\Position;
use App\Modules\HR\Domain\Models\TrainingCourse;
use App\Modules\Library\Domain\Models\LibraryPurchase;
use App\Modules\Library\Domain\Models\LibraryReadingProgress;
use App\Modules\Library\Domain\Models\LibraryResource;
use App\Modules\Library\Domain\Policies\LibraryPurchasePolicy;
use App\Modules\Library\Domain\Policies\LibraryReadingProgressPolicy;
use App\Modules\Library\Domain\Policies\LibraryResourcePolicy;
use App\Modules\Marketing\Domain\Models\SocialAccount;
use App\Modules\Marketing\Domain\Models\SocialPost;
use App\Modules\Pages\Domain\Models\Page;
use App\Modules\Pages\Domain\Models\PageVerificationRequest;
use App\Modules\Pages\Domain\Policies\PagePolicy;
use App\Modules\Pages\Domain\Policies\PageVerificationPolicy;
use App\Modules\Paiements\Domain\Models\PaymentProviderInstance;
use App\Modules\Paiements\Domain\Models\PaymentTransaction;
use App\Modules\Paiements\Domain\Models\PaymentWebhookEndpoint;
use App\Modules\Paiements\Domain\Models\Wallet;
use App\Modules\Paiements\Policies\PaymentProviderInstancePolicy;
use App\Modules\Paiements\Policies\PaymentTransactionPolicy;
use App\Modules\Paiements\Policies\PaymentWebhookEndpointPolicy;
use App\Modules\Paiements\Policies\WalletPolicy;
use App\Modules\Payroll\Domain\Models\EmployeeLoan;
use App\Modules\Payroll\Domain\Models\PayrollCalculationAudit;
use App\Modules\Payroll\Domain\Models\PayrollRun;
use App\Modules\Payroll\Domain\Models\PaySlip;
use App\Modules\Payroll\Domain\Models\PublicHoliday;
use App\Modules\Payroll\Domain\Models\SocialContribution;
use App\Modules\Payroll\Domain\Models\TaxRateChangeLog;
use App\Modules\Payroll\Domain\Models\TaxSlab;
use App\Modules\Pharmacy\Domain\Models\PharmacyPrescriber;
use App\Modules\Pharmacy\Domain\Models\PharmacyPrescription;
use App\Modules\Pharmacy\Domain\Models\PharmacyProduct;
use App\Modules\Pharmacy\Domain\Models\PharmacyPublicProfile;
use App\Modules\Pharmacy\Domain\Models\PharmacyPurchaseOrder;
use App\Modules\Pharmacy\Domain\Models\PharmacySale;
use App\Modules\Pharmacy\Domain\Models\PharmacyStockMovement;
use App\Modules\Pharmacy\Domain\Models\PharmacySupplier;
use App\Modules\Pharmacy\Domain\Policies\PharmacyPrescriberPolicy;
use App\Modules\Pharmacy\Domain\Policies\PharmacyPrescriptionPolicy;
use App\Modules\Pharmacy\Domain\Policies\PharmacyProductPolicy;
use App\Modules\Pharmacy\Domain\Policies\PharmacyPublicProfilePolicy;
use App\Modules\Pharmacy\Domain\Policies\PharmacyPurchaseOrderPolicy;
use App\Modules\Pharmacy\Domain\Policies\PharmacySalePolicy;
use App\Modules\Pharmacy\Domain\Policies\PharmacyStockPolicy;
use App\Modules\Pharmacy\Domain\Policies\PharmacySupplierPolicy;
use App\Modules\Planning\Domain\Models\Absence;
use App\Modules\Planning\Domain\Models\ExpenseClaim;
use App\Modules\Planning\Domain\Models\Schedule;
use App\Modules\Recruitment\Domain\Models\Applicant;
use App\Modules\Recruitment\Domain\Models\JobPosting;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranch;
use App\Modules\RestaurantManager\Domain\Models\RestaurantBranchStaff;
use App\Modules\RestaurantManager\Domain\Models\RestaurantCategory;
use App\Modules\RestaurantManager\Domain\Models\RestaurantHour;
use App\Modules\RestaurantManager\Domain\Models\RestaurantIngredient;
use App\Modules\RestaurantManager\Domain\Models\RestaurantInventoryCount;
use App\Modules\RestaurantManager\Domain\Models\RestaurantInventoryMovement;
use App\Modules\RestaurantManager\Domain\Models\RestaurantMenu;
use App\Modules\RestaurantManager\Domain\Models\RestaurantMenuItem;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantOrderPayment;
use App\Modules\RestaurantManager\Domain\Models\RestaurantPosSession;
use App\Modules\RestaurantManager\Domain\Models\RestaurantPrintJob;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProduct;
use App\Modules\RestaurantManager\Domain\Models\RestaurantProductIngredient;
use App\Modules\RestaurantManager\Domain\Models\RestaurantPurchaseOrder;
use App\Modules\RestaurantManager\Domain\Models\RestaurantReceiving;
use App\Modules\RestaurantManager\Domain\Models\RestaurantRefund;
use App\Modules\RestaurantManager\Domain\Models\RestaurantReservation;
use App\Modules\RestaurantManager\Domain\Models\RestaurantReview;
use App\Modules\RestaurantManager\Domain\Models\RestaurantStockLevel;
use App\Modules\RestaurantManager\Domain\Models\RestaurantSupplier;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTable;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTableSession;
use App\Modules\RestaurantManager\Domain\Models\RestaurantTaxRate;
use App\Modules\RestaurantManager\Domain\Models\RestaurantUnit;
use App\Modules\RestaurantManager\Domain\Models\RestaurantZone;
use App\Modules\RestaurantManager\Domain\Permissions\RestaurantPermissions;
use App\Modules\RestaurantManager\Policies\RestaurantBranchPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantBranchStaffPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantCategoryPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantHourPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantIngredientPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantInventoryCountPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantInventoryMovementPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantMenuItemPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantMenuPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantOrderPaymentPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantOrderPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantPosSessionPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantPrintJobPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantProductIngredientPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantProductPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantPurchaseOrderPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantReceivingPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantRefundPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantReservationPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantReviewPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantStockLevelPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantSupplierPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantTablePolicy;
use App\Modules\RestaurantManager\Policies\RestaurantTableSessionPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantTaxRatePolicy;
use App\Modules\RestaurantManager\Policies\RestaurantUnitPolicy;
use App\Modules\RestaurantManager\Policies\RestaurantZonePolicy;
use App\Modules\Retail\Domain\Models\RetailCategory;
use App\Modules\Retail\Domain\Models\RetailInventoryCount;
use App\Modules\Retail\Domain\Models\RetailLocation;
use App\Modules\Retail\Domain\Models\RetailOnlineSettings;
use App\Modules\Retail\Domain\Models\RetailOrder;
use App\Modules\Retail\Domain\Models\RetailPosSession;
use App\Modules\Retail\Domain\Models\RetailProduct;
use App\Modules\Retail\Domain\Models\RetailPurchaseOrder;
use App\Modules\Retail\Domain\Models\RetailReceiving;
use App\Modules\Retail\Domain\Models\RetailStockLevel;
use App\Modules\Retail\Domain\Models\RetailSupplier;
use App\Modules\Retail\Domain\Models\RetailUnit;
use App\Modules\Retail\Domain\Permissions\RetailPermissions;
use App\Modules\Retail\Domain\Policies\RetailCategoryPolicy;
use App\Modules\Retail\Domain\Policies\RetailInventoryCountPolicy;
use App\Modules\Retail\Domain\Policies\RetailLocationPolicy;
use App\Modules\Retail\Domain\Policies\RetailOnlineSettingsPolicy;
use App\Modules\Retail\Domain\Policies\RetailOrderPolicy;
use App\Modules\Retail\Domain\Policies\RetailPosSessionPolicy;
use App\Modules\Retail\Domain\Policies\RetailProductPolicy;
use App\Modules\Retail\Domain\Policies\RetailPurchaseOrderPolicy;
use App\Modules\Retail\Domain\Policies\RetailReceivingPolicy;
use App\Modules\Retail\Domain\Policies\RetailStockLevelPolicy;
use App\Modules\Retail\Domain\Policies\RetailSupplierPolicy;
use App\Modules\Retail\Domain\Policies\RetailUnitPolicy;
use App\Modules\Salon\Domain\Models\SalonAppointment;
use App\Modules\Salon\Domain\Models\SalonHour;
use App\Modules\Salon\Domain\Models\SalonService;
use App\Modules\Salon\Domain\Models\SalonStaffMember;
use App\Modules\Salon\Domain\Models\SalonTimeOff;
use App\Modules\Salon\Domain\Policies\SalonAppointmentPolicy;
use App\Modules\Salon\Domain\Policies\SalonHourPolicy;
use App\Modules\Salon\Domain\Policies\SalonServicePolicy;
use App\Modules\Salon\Domain\Policies\SalonStaffMemberPolicy;
use App\Modules\Salon\Domain\Policies\SalonTimeOffPolicy;
use App\Modules\Showcase\Domain\Models\CompanyShowcase;
use App\Modules\Showcase\Domain\Policies\CompanyShowcasePolicy;
use App\Modules\Trade\Domain\Models\TradeCompanyProfile;
use App\Modules\Trade\Domain\Policies\TradeCompanyProfilePolicy;
use App\Modules\TravelAgency\Domain\Models\TravelBooking;
use App\Modules\TravelAgency\Domain\Models\TravelCancellationPolicy;
use App\Modules\TravelAgency\Domain\Models\TravelCarrier;
use App\Modules\TravelAgency\Domain\Models\TravelCarrierApiKey;
use App\Modules\TravelAgency\Domain\Models\TravelClass;
use App\Modules\TravelAgency\Domain\Models\TravelCurrencyRate;
use App\Modules\TravelAgency\Domain\Models\TravelDistributorKey;
use App\Modules\TravelAgency\Domain\Models\TravelHotel;
use App\Modules\TravelAgency\Domain\Models\TravelLoyaltyAccount;
use App\Modules\TravelAgency\Domain\Models\TravelOffice;
use App\Modules\TravelAgency\Domain\Models\TravelQuote;
use App\Modules\TravelAgency\Domain\Models\TravelRentalBooking;
use App\Modules\TravelAgency\Domain\Models\TravelRentalVehicle;
use App\Modules\TravelAgency\Domain\Models\TravelRoundTrip;
use App\Modules\TravelAgency\Domain\Models\TravelRoute;
use App\Modules\TravelAgency\Domain\Models\TravelStaffAssignment;
use App\Modules\TravelAgency\Domain\Models\TravelStation;
use App\Modules\TravelAgency\Domain\Models\TravelTicket;
use App\Modules\TravelAgency\Domain\Models\TravelTrip;
use App\Modules\TravelAgency\Domain\Models\TravelVehicle;
use App\Modules\TravelAgency\Domain\Models\TravelWebhookSubscription;
use App\Modules\TravelAgency\Policies\TravelBookingPolicy;
use App\Modules\TravelAgency\Policies\TravelCancellationPolicyPolicy;
use App\Modules\TravelAgency\Policies\TravelCarrierApiKeyPolicy;
use App\Modules\TravelAgency\Policies\TravelCarrierPolicy;
use App\Modules\TravelAgency\Policies\TravelClassPolicy;
use App\Modules\TravelAgency\Policies\TravelCurrencyRatePolicy;
use App\Modules\TravelAgency\Policies\TravelDistributorKeyPolicy;
use App\Modules\TravelAgency\Policies\TravelHotelPolicy;
use App\Modules\TravelAgency\Policies\TravelLoyaltyPolicy;
use App\Modules\TravelAgency\Policies\TravelOfficePolicy;
use App\Modules\TravelAgency\Policies\TravelQuotePolicy;
use App\Modules\TravelAgency\Policies\TravelRentalBookingPolicy;
use App\Modules\TravelAgency\Policies\TravelRentalVehiclePolicy;
use App\Modules\TravelAgency\Policies\TravelRoundTripPolicy;
use App\Modules\TravelAgency\Policies\TravelRoutePolicy;
use App\Modules\TravelAgency\Policies\TravelStaffAssignmentPolicy;
use App\Modules\TravelAgency\Policies\TravelStationPolicy;
use App\Modules\TravelAgency\Policies\TravelTicketPolicy;
use App\Modules\TravelAgency\Policies\TravelTripPolicy;
use App\Modules\TravelAgency\Policies\TravelVehiclePolicy;
use App\Modules\TravelAgency\Policies\TravelWebhookSubscriptionPolicy;
use App\Policies\AbsencePolicy;
use App\Policies\ApprovalRequestPolicy;
use App\Policies\AttendancePolicy;
use App\Policies\BillingPolicy;
use App\Policies\Cameras\CameraPolicy;
use App\Policies\ContractPolicy;
use App\Policies\CrmEmailPolicy;
use App\Policies\DepartmentPolicy;
use App\Policies\EmployeePolicy;
use App\Policies\EvaluationPolicy;
use App\Policies\ExpenseClaimPolicy;
use App\Policies\ExportPolicy;
use App\Policies\FeatureFlagPolicy;
use App\Policies\FuelMeterReadingPolicy;
use App\Policies\InvoicePolicy;
use App\Policies\LoanPolicy;
use App\Policies\OnboardingPolicy;
use App\Policies\PayrollAuditPolicy;
use App\Policies\PayrollPolicy;
use App\Policies\PositionPolicy;
use App\Policies\PublicHolidayPolicy;
use App\Policies\RateValidationPolicy;
use App\Policies\RecruitmentPolicy;
use App\Policies\SchedulePolicy;
use App\Policies\SitePolicy;
use App\Policies\SocialAccountPolicy;
use App\Policies\SocialContributionPolicy;
use App\Policies\SocialPostPolicy;
use App\Policies\TaxSlabPolicy;
use App\Policies\TrainingPolicy;
use App\Policies\VehiclePolicy;
use App\Policies\WebhookEndpointPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Core models
        Gate::policy(Employee::class, EmployeePolicy::class);
        Gate::policy(AttendanceLog::class, AttendancePolicy::class);
        Gate::policy(Evaluation::class, EvaluationPolicy::class);
        Gate::policy(Camera::class, CameraPolicy::class);
        Gate::policy(CameraAccessToken::class, CameraPolicy::class);
        // #9379 — autorisations du module Comptabilité : le middleware de route
        // ne dit que « ce rôle accède au module » ; la Policy tranche l'action
        // (annulation d'un document payé, clôture, référentiel de TVA…).
        Gate::policy(AccountingDocument::class, AccountingPolicy::class);
        Gate::policy(AccountingJournalEntry::class, AccountingPolicy::class);
        Gate::policy(AccountingTaxRate::class, AccountingPolicy::class);
        Gate::policy(AccountingFixedAsset::class, AccountingPolicy::class);
        // #7427 — événements & alertes caméra (manager uniquement).
        Gate::policy(CameraAlert::class, CameraAlertPolicy::class);
        Gate::policy(CameraEvent::class, CameraAlertPolicy::class);
        // #7686 — boites mail connectees (Communication R1) : boite personnelle,
        // revocation par le proprietaire ou principal/rh.
        Gate::policy(CommunicationIntegration::class, CommunicationIntegrationPolicy::class);
        // #7687 — fils Gmail synchronises (Communication R2) : contenu
        // reserve au PROPRIETAIRE de la boite (pas meme principal/rh).
        Gate::policy(CommunicationThread::class, CommunicationThreadPolicy::class);
        // #7688 — classification IA (Communication R3) : re-classification
        // reservee au proprietaire ; taxonomie geree par principal/rh ;
        // propositions de contact decidees par le proprietaire de la boite.
        Gate::policy(CommunicationMessage::class, CommunicationMessagePolicy::class);
        Gate::policy(CommunicationCategory::class, CommunicationCategoryPolicy::class);
        Gate::policy(CommunicationContactProposal::class, CommunicationContactProposalPolicy::class);
        // #7689 — relances automatiques (Communication R4) : regles et file
        // personnelles (proprietaire de la boite), opt-outs du tenant
        // (suppression reservee principal/rh).
        Gate::policy(CommunicationFollowUpRule::class, CommunicationFollowUpRulePolicy::class);
        Gate::policy(CommunicationFollowUp::class, CommunicationFollowUpPolicy::class);
        Gate::policy(CommunicationFollowUpOptOut::class, CommunicationFollowUpOptOutPolicy::class);
        // BC-29 Communication R5 (#7690) — reponses assistees : politiques
        // par boite × categorie et file Pending (validation par le SEUL
        // proprietaire de la boite).
        Gate::policy(CommunicationReplyPolicy::class, CommunicationReplyPolicyPolicy::class);
        Gate::policy(CommunicationPendingReply::class, CommunicationPendingReplyPolicy::class);

        // Org structure
        Gate::policy(FuelMeterReading::class, FuelMeterReadingPolicy::class);
        Gate::policy(FuelMeterInterval::class, FuelMeterReadingPolicy::class);
        // — FuelStation (FUEL-005 #5799, FUEL-007 #5801, FUEL-008 #5802)
        Gate::policy(FuelShift::class, FuelShiftPolicy::class);
        Gate::policy(FuelShiftAssignment::class, FuelShiftPolicy::class);
        Gate::policy(FuelCashSession::class, FuelCashSessionPolicy::class);
        Gate::policy(FuelSale::class, FuelSalePolicy::class);
        // — EduManager fondations (EDU-002, #5818)
        Gate::policy(EduCampus::class, EduCampusPolicy::class);
        Gate::policy(EduStudent::class, EduStudentPolicy::class);
        Gate::policy(EduGuardian::class, EduGuardianPolicy::class);
        Gate::policy(EduStudentGuardian::class, EduStudentGuardianPolicy::class);
        Gate::policy(EduFee::class, EduFeePolicy::class);
        // — EduManager RBAC scolaire (EDU-009, #5825)
        Gate::policy(EduAcademicYear::class, EduAcademicYearPolicy::class);
        Gate::policy(EduSubject::class, EduSubjectPolicy::class);
        Gate::policy(EduClass::class, EduClassPolicy::class);
        Gate::policy(EduTeacherSubject::class, EduTeacherSubjectPolicy::class);
        Gate::policy(EduAdmission::class, EduAdmissionPolicy::class);
        Gate::policy(EduAttendance::class, EduAttendancePolicy::class);
        Gate::policy(EduCourseSlot::class, EduCourseSlotPolicy::class);
        Gate::policy(EduAssessment::class, EduAssessmentPolicy::class);
        Gate::policy(EduGrade::class, EduGradePolicy::class);
        Gate::policy(EduImport::class, EduImportPolicy::class);
        Gate::policy(EduReportCard::class, EduReportCardPolicy::class);
        // HealthManager (BC-30) — deny-by-default (#7785)
        Gate::policy(HealthDepartment::class, HealthDepartmentPolicy::class);
        Gate::policy(HealthRoom::class, HealthRoomPolicy::class);
        Gate::policy(HealthBed::class, HealthBedPolicy::class);
        Gate::policy(HealthSpecialty::class, HealthSpecialtyPolicy::class);
        Gate::policy(HealthPractitioner::class, HealthPractitionerPolicy::class);
        Gate::policy(HealthPractitionerSpecialty::class, HealthPractitionerSpecialtyPolicy::class);
        Gate::policy(HealthStaffRole::class, HealthStaffRolePolicy::class);
        Gate::policy(HealthPatient::class, HealthPatientPolicy::class);
        Gate::policy(HealthAppointment::class, HealthAppointmentPolicy::class);
        // Salon (SALON-001 #10238) — deny-by-default.
        Gate::policy(SalonAppointment::class, SalonAppointmentPolicy::class);
        Gate::policy(SalonService::class, SalonServicePolicy::class);
        Gate::policy(SalonStaffMember::class, SalonStaffMemberPolicy::class);
        Gate::policy(SalonHour::class, SalonHourPolicy::class);
        Gate::policy(SalonTimeOff::class, SalonTimeOffPolicy::class);
        Gate::policy(HealthConsultation::class, HealthConsultationPolicy::class);
        Gate::policy(HealthPrescription::class, HealthPrescriptionPolicy::class);
        Gate::policy(HealthPrescriptionItem::class, HealthPrescriptionItemPolicy::class);
        Gate::policy(HealthAdmission::class, HealthAdmissionPolicy::class);
        Gate::policy(HealthCareAct::class, HealthCareActPolicy::class);
        Gate::policy(HealthInvoice::class, HealthInvoicePolicy::class);
        Gate::policy(HealthInvoiceItem::class, HealthInvoiceItemPolicy::class);
        Gate::policy(HealthInvoicePayment::class, HealthInvoicePaymentPolicy::class);
        // — BC-32 HOSPITALITY (HOSP-002 #7944) : policies deny-by-default.
        Gate::policy(HospitalityProperty::class, HospitalityPropertyPolicy::class);
        Gate::policy(HospitalityRoomType::class, HospitalityRoomTypePolicy::class);
        Gate::policy(HospitalityUnit::class, HospitalityUnitPolicy::class);
        // HOSP-003 (#7945) : équipe par établissement.
        Gate::policy(HospitalityPropertyStaff::class, HospitalityPropertyStaffPolicy::class);
        // HOSP-004 (#7946) : réservations.
        Gate::policy(HospitalityReservation::class, HospitalityReservationPolicy::class);
        // HOSP-005 (#7947) : locatif — baux et échéances de loyer.
        Gate::policy(HospitalityLease::class, HospitalityLeasePolicy::class);
        Gate::policy(HospitalityRentPayment::class, HospitalityRentPaymentPolicy::class);
        // — FuelStation batch A (FUEL-009 #5803, FUEL-010 #5804, FUEL-011 #5805,
        //   FUEL-016 #5810) : policies deny-by-default.
        //
        // ⚠ UNE SEULE inscription par modèle (#8177) : `Gate::policy()` écrase
        // silencieusement l'enregistrement précédent — la DERNIÈRE ligne gagne.
        // Historiquement, 7 modèles Fuel étaient inscrits 2 à 3 fois dans deux
        // blocs contradictoires : la policy effective était un effet d'ordre de
        // lignes (opérateurs 403 sur le signalement d'incident, managers 403
        // sur les rapports, TypeError latente sur GET /fuel-station/sites/{id}).
        // Le garde dev-hub/tools/check-policies-single-point.sh échoue
        // désormais sur toute inscription en double.
        Gate::policy(FuelStation::class, FuelStationPolicy::class);
        Gate::policy(FuelSite::class, FuelSitePolicy::class);
        Gate::policy(FuelPump::class, FuelEquipmentPolicy::class);
        Gate::policy(FuelProduct::class, FuelProductPolicy::class);
        Gate::policy(FuelStockEntry::class, FuelStockEntryPolicy::class);
        // FUEL-010 : signalement par tout employé (policy dédiée — la
        // FuelMaintenancePolicy historique, manager-only et sans les habilités
        // assign/resolve/close/update, rendait le module inutilisable).
        Gate::policy(FuelIncident::class, FuelIncidentPolicy::class);
        Gate::policy(FuelMaintenanceTask::class, FuelMaintenanceTaskPolicy::class);
        Gate::policy(FuelCustomer::class, FuelCustomerPolicy::class);
        // — FuelStation stocks & rapprochement (FUEL-009 #5803)
        Gate::policy(FuelTankDelivery::class, FuelStockPolicy::class);
        Gate::policy(FuelReconciliationRun::class, FuelStockPolicy::class);
        Gate::policy(FuelStockMovement::class, FuelStockPolicy::class);
        Gate::policy(FuelDelivery::class, FuelStockPolicy::class);
        Gate::policy(FuelStockReconciliation::class, FuelStockPolicy::class);
        // — FuelStation équipements (FUEL-011 #5805) : cuves et compteurs sont
        //   des équipements — policy dédiée, typée FuelPump|FuelTank|FuelMeterRegister
        //   (l'inscription FuelStationPolicy historique sur FuelSite, typée
        //   FuelStation, portait une TypeError latente sur /sites/{id}).
        Gate::policy(FuelTank::class, FuelEquipmentPolicy::class);
        Gate::policy(FuelMeterRegister::class, FuelEquipmentPolicy::class);
        // — FuelStation intégration CRM (FUEL-016 #5810)
        Gate::policy(FuelProfessionalAccount::class, FuelCrmPolicy::class);
        Gate::policy(FuelAccountVisit::class, FuelCrmPolicy::class);
        // — FuelStation reporting (FUEL-017 #5811) : les contrôleurs autorisent
        //   `viewReports` sur FuelReportSnapshot — seule FuelReferencePolicy
        //   porte cette habilité (FuelReportPolicy, réservée aux exports, ne
        //   l'a pas : les managers recevaient 403 sur les rapports).
        Gate::policy(FuelReportSnapshot::class, FuelReferencePolicy::class);
        Gate::policy(FuelReportExport::class, FuelReportPolicy::class);
        // — FuelStation import/export (FUEL-018 #5812 : policy dédiée)
        Gate::policy(FuelImport::class, FuelImportPolicy::class);
        // — FuelStation (FUEL-015 #5809 : outbox contrat Accounting)
        Gate::policy(FuelOutboxEvent::class, FuelOutboxPolicy::class);
        // — FuelStation (FUEL-019 #5813 : alertes & préférences)
        Gate::policy(FuelAlert::class, FuelAlertPolicy::class);
        Gate::policy(FuelNotificationPreference::class, FuelAlertPolicy::class);
        // — FuelStation (FUEL-020 #5814 : métriques d'observabilité, sans modèle)
        Gate::define('fuel.metrics', [FuelMetricsPolicy::class, 'viewAny']);
        // — Catalog (BC-28 #6880 : socle domaine — catégories & produits B2B)
        Gate::policy(CatalogCategory::class, CatalogCategoryPolicy::class);
        Gate::policy(CatalogProduct::class, CatalogProductPolicy::class);
        // — Library (Leopardo Library : RBAC des ressources de la bibliothèque)
        Gate::policy(LibraryResource::class, LibraryResourcePolicy::class);
        // — Library (progression de lecture : donnée personnelle, propriétaire seul)
        Gate::policy(LibraryReadingProgress::class, LibraryReadingProgressPolicy::class);
        // — Library (#9238 : achats — un employé ne voit/confirme que les siens)
        Gate::policy(LibraryPurchase::class, LibraryPurchasePolicy::class);
        // — Pages (BC PAGES #8723/#8725 : présence publique par établissement,
        //   édition tenant d'un côté, vérification de propriété plateforme de
        //   l'autre — les deux axes ne partagent JAMAIS une policy)
        Gate::policy(Page::class, PagePolicy::class);
        Gate::policy(PageVerificationRequest::class, PageVerificationPolicy::class);
        // — Retail (BC-17 #7672 : socle domaine — catégories & produits du vendeur générique)
        Gate::policy(RetailCategory::class, RetailCategoryPolicy::class);
        Gate::policy(RetailProduct::class, RetailProductPolicy::class);
        // — Retail (BC-17 #7673 : gestion de stock — emplacements, niveaux, mouvements)
        Gate::policy(RetailLocation::class, RetailLocationPolicy::class);
        Gate::policy(RetailStockLevel::class, RetailStockLevelPolicy::class);
        // — Retail (BC-17 #10161 : chaine d'approvisionnement — fournisseurs,
        // unites, bons de commande, receptions, inventaires physiques)
        Gate::policy(RetailSupplier::class, RetailSupplierPolicy::class);
        Gate::policy(RetailUnit::class, RetailUnitPolicy::class);
        Gate::policy(RetailPurchaseOrder::class, RetailPurchaseOrderPolicy::class);
        Gate::policy(RetailReceiving::class, RetailReceivingPolicy::class);
        Gate::policy(RetailInventoryCount::class, RetailInventoryCountPolicy::class);
        // — Retail (BC-17 #7674 : POS v1 — sessions de caisse, commandes, paiements)
        Gate::policy(RetailPosSession::class, RetailPosSessionPolicy::class);
        Gate::policy(RetailOrder::class, RetailOrderPolicy::class);
        // — Retail (BC-17 #7807 : boutique en ligne Leopardo Marché — réglages vendeur)
        Gate::policy(RetailOnlineSettings::class, RetailOnlineSettingsPolicy::class);
        // — Showcase (BC-27 #6865 : socle domaine — vitrine entreprise)
        Gate::policy(CompanyShowcase::class, CompanyShowcasePolicy::class);
        Gate::policy(\App\Modules\Fundraising\Domain\Models\Fundraiser::class, \App\Modules\Fundraising\Domain\Policies\FundraiserPolicy::class);
        Gate::policy(\App\Modules\Fundraising\Domain\Models\FundraisingPayout::class, \App\Modules\Fundraising\Domain\Policies\FundraisingPayoutPolicy::class);
        // — Production (BC-42 #10051 : ordres de production — périmètre par
        //   atelier via EmployeeResourceAssignment, deny-by-default)
        Gate::policy(\App\Modules\Production\Domain\Models\ProductionWorkOrder::class, \App\Modules\Production\Domain\Policies\ProductionWorkOrderPolicy::class);
        // — Production (BC-42 #10053 : demandes de commande sur mesure)
        Gate::policy(\App\Modules\Production\Domain\Models\ProductionOrderRequest::class, \App\Modules\Production\Domain\Policies\ProductionOrderRequestPolicy::class);
        // — Events (BC-43 #10284 : événements, billetterie, budget, invités —
        //   périmètre tenant, deny-by-default)
        Gate::policy(\App\Modules\Events\Domain\Models\Event::class, \App\Modules\Events\Domain\Policies\EventPolicy::class);
        Gate::policy(Department::class, DepartmentPolicy::class);
        Gate::policy(Position::class, PositionPolicy::class);
        Gate::policy(Schedule::class, SchedulePolicy::class);
        Gate::policy(Site::class, SitePolicy::class);

        // HR workflows
        Gate::policy(Absence::class, AbsencePolicy::class);
        Gate::policy(Contract::class, ContractPolicy::class);
        Gate::policy(ApprovalRequest::class, ApprovalRequestPolicy::class);

        // Finance
        Gate::policy(Subscription::class, BillingPolicy::class);
        // PA2-ARCH-008 : divergence tranchee. AppServiceProvider et AuthServiceProvider
        // enregistraient chacun une policy differente pour Invoice (BillingPolicy vs
        // InvoicePolicy). InvoicePolicy est plus fine (scoping company_id + roles
        // dedies view/create/pay) : c'est la policy retenue, unique point d'enregistrement.
        Gate::policy(Invoice::class, InvoicePolicy::class);
        Gate::policy(EmployeeLoan::class, LoanPolicy::class);
        Gate::policy(ExpenseClaim::class, ExpenseClaimPolicy::class);
        Gate::policy(PayrollRun::class, PayrollPolicy::class);
        Gate::policy(PaySlip::class, PayrollPolicy::class);

        // Taux légaux & jours fériés (issue #1917 — Policies Laravel)
        Gate::policy(TaxSlab::class, TaxSlabPolicy::class);
        Gate::policy(SocialContribution::class, SocialContributionPolicy::class);
        Gate::policy(PublicHoliday::class, PublicHolidayPolicy::class);
        Gate::policy(TaxRateChangeLog::class, RateValidationPolicy::class);
        // Issue #1874 — audit des calculs de paie (manager principal/RH +
        // platform admin, isolation tenant stricte).
        Gate::policy(PayrollCalculationAudit::class, PayrollAuditPolicy::class);
        Gate::policy(FeaturePlanMatrix::class, FeatureFlagPolicy::class);
        Gate::policy(OnboardingStep::class, OnboardingPolicy::class);

        // Recruitment & Training
        Gate::policy(JobPosting::class, RecruitmentPolicy::class);
        Gate::policy(Applicant::class, RecruitmentPolicy::class);
        Gate::policy(TrainingCourse::class, TrainingPolicy::class);

        // Fleet
        Gate::policy(Vehicle::class, VehiclePolicy::class);

        // Platform
        Gate::policy(WebhookEndpoint::class, WebhookEndpointPolicy::class);

        // Marketing (Phase 2)
        Gate::policy(SocialAccount::class, SocialAccountPolicy::class);
        Gate::policy(SocialPost::class, SocialPostPolicy::class);

        // CRM client (PA2-ARCH-008 — point d'enregistrement unique, #6575)
        Gate::policy(CrmImport::class, CrmImportPolicy::class);
        Gate::policy(CrmLead::class, CrmLeadPolicy::class);
        Gate::policy(CrmAccount::class, CrmMergePolicy::class);
        // Canal email CRM : policy liée au modèle marqueur CrmEmailSuppression (#8131)
        // — sans cet enregistrement, l'auto-découverte cherche CrmEmailSuppressionPolicy
        // (inexistante) et tous les envois transactionnel/marketing tombent en 403.
        Gate::policy(CrmEmailSuppression::class, CrmEmailPolicy::class);

        // — TravelAgency (consolidation BC-25) & RestaurantManager (BC-22)
        Gate::policy(TravelStation::class, TravelStationPolicy::class);
        Gate::policy(TravelStaffAssignment::class, TravelStaffAssignmentPolicy::class);
        Gate::policy(TravelWebhookSubscription::class, TravelWebhookSubscriptionPolicy::class);
        Gate::policy(TravelOffice::class, TravelOfficePolicy::class);
        Gate::policy(TravelCarrier::class, TravelCarrierPolicy::class);
        Gate::policy(TravelClass::class, TravelClassPolicy::class);
        Gate::policy(TravelVehicle::class, TravelVehiclePolicy::class);
        Gate::policy(TravelRoute::class, TravelRoutePolicy::class);
        Gate::policy(TravelTrip::class, TravelTripPolicy::class);
        Gate::policy(TravelBooking::class, TravelBookingPolicy::class);
        Gate::policy(TravelTicket::class, TravelTicketPolicy::class);
        Gate::policy(TravelRentalVehicle::class, TravelRentalVehiclePolicy::class);
        Gate::policy(TravelRentalBooking::class, TravelRentalBookingPolicy::class);
        Gate::policy(TravelHotel::class, TravelHotelPolicy::class);
        Gate::policy(TravelRoundTrip::class, TravelRoundTripPolicy::class);
        Gate::policy(TravelQuote::class, TravelQuotePolicy::class);
        Gate::policy(TravelCurrencyRate::class, TravelCurrencyRatePolicy::class);
        Gate::policy(TravelCarrierApiKey::class, TravelCarrierApiKeyPolicy::class);
        // TRAVEL-DISTRIBUTION (#7641) — clés API de lecture distributeurs.
        Gate::policy(TravelDistributorKey::class, TravelDistributorKeyPolicy::class);
        Gate::policy(TravelCancellationPolicy::class, TravelCancellationPolicyPolicy::class);
        Gate::policy(TravelLoyaltyAccount::class, TravelLoyaltyPolicy::class);
        Gate::policy(RestaurantBranch::class, RestaurantBranchPolicy::class);
        // #7909 — affectations staff ↔ succursale restaurant.
        Gate::policy(RestaurantBranchStaff::class, RestaurantBranchStaffPolicy::class);
        Gate::policy(RestaurantZone::class, RestaurantZonePolicy::class);
        Gate::policy(RestaurantTable::class, RestaurantTablePolicy::class);
        Gate::policy(RestaurantCategory::class, RestaurantCategoryPolicy::class);
        Gate::policy(RestaurantProduct::class, RestaurantProductPolicy::class);
        Gate::policy(RestaurantProductIngredient::class, RestaurantProductIngredientPolicy::class);
        Gate::policy(RestaurantIngredient::class, RestaurantIngredientPolicy::class);
        Gate::policy(RestaurantUnit::class, RestaurantUnitPolicy::class);
        Gate::policy(RestaurantTaxRate::class, RestaurantTaxRatePolicy::class);
        Gate::policy(RestaurantMenu::class, RestaurantMenuPolicy::class);
        Gate::policy(RestaurantMenuItem::class, RestaurantMenuItemPolicy::class);
        Gate::policy(RestaurantHour::class, RestaurantHourPolicy::class);
        Gate::policy(RestaurantSupplier::class, RestaurantSupplierPolicy::class);
        Gate::policy(RestaurantPosSession::class, RestaurantPosSessionPolicy::class);
        // REST-OS-4 (#6229) — travaux d'impression restaures au point unique
        // (PA2-ARCH-008 / garde #6575). L'enregistrement vivait dans
        // RestaurantManagerServiceProvider : il n'etait tolere que parce que
        // le garde se taisait faute de ripgrep sur le runner.
        Gate::policy(RestaurantPrintJob::class, RestaurantPrintJobPolicy::class);
        Gate::policy(RestaurantOrder::class, RestaurantOrderPolicy::class);
        Gate::policy(RestaurantOrderPayment::class, RestaurantOrderPaymentPolicy::class);
        Gate::policy(RestaurantRefund::class, RestaurantRefundPolicy::class);
        Gate::policy(RestaurantTableSession::class, RestaurantTableSessionPolicy::class);
        Gate::policy(RestaurantStockLevel::class, RestaurantStockLevelPolicy::class);
        Gate::policy(RestaurantInventoryMovement::class, RestaurantInventoryMovementPolicy::class);
        Gate::policy(RestaurantPurchaseOrder::class, RestaurantPurchaseOrderPolicy::class);
        Gate::policy(RestaurantReceiving::class, RestaurantReceivingPolicy::class);
        Gate::policy(RestaurantInventoryCount::class, RestaurantInventoryCountPolicy::class);
        Gate::policy(RestaurantReservation::class, RestaurantReservationPolicy::class);
        Gate::policy(RestaurantReview::class, RestaurantReviewPolicy::class);

        // — Pharmacy (PharmaManager, BC-30) — issue #8165 (PA2-ARCH-008)
        Gate::policy(PharmacyProduct::class, PharmacyProductPolicy::class);
        Gate::policy(PharmacyStockMovement::class, PharmacyStockPolicy::class);
        Gate::policy(PharmacySupplier::class, PharmacySupplierPolicy::class);
        Gate::policy(PharmacyPurchaseOrder::class, PharmacyPurchaseOrderPolicy::class);
        Gate::policy(PharmacySale::class, PharmacySalePolicy::class);
        Gate::policy(PharmacyPrescriber::class, PharmacyPrescriberPolicy::class);
        Gate::policy(PharmacyPrescription::class, PharmacyPrescriptionPolicy::class);
        // #9616 — profil public d'officine : publier dans l'annuaire grand
        // public est un acte de configuration de tenant, pas une opération
        // de comptoir. Sans cette policy, l'autorisation reposerait sur le
        // seul middleware `tenant` et une régression de scope deviendrait
        // silencieuse.
        Gate::policy(PharmacyPublicProfile::class, PharmacyPublicProfilePolicy::class);

        // — Trade (BC-36) — issue #9617
        // Le profil commercial porte l'opt-in de l'annuaire public B2B. Sans
        // policy, l'autorisation reposerait sur le seul middleware `tenant` :
        // n'importe quel employé du tenant pourrait publier l'entreprise.
        Gate::policy(TradeCompanyProfile::class, TradeCompanyProfilePolicy::class);

        // — Paiements (BC-38) — issue #8711 (ecart P-1 de l'audit readiness).
        // Avant cette date, le BC-38 n'avait AUCUNE policy : l'autorisation
        // reposait uniquement sur le middleware `tenant` et le scope
        // `BelongsToCompany`, si bien qu'une regression de scope devenait
        // silencieuse. Les quatre modeles sensibles sont desormais gardes
        // explicitement, y compris `PaymentProviderInstance` (company_id
        // nullable : une instance globale ne doit jamais etre lue par un
        // tenant) et `PaymentWebhookEndpoint` (secret de signature).
        Gate::policy(Wallet::class, WalletPolicy::class);
        Gate::policy(PaymentTransaction::class, PaymentTransactionPolicy::class);
        Gate::policy(PaymentProviderInstance::class, PaymentProviderInstancePolicy::class);
        Gate::policy(PaymentWebhookEndpoint::class, PaymentWebhookEndpointPolicy::class);

        // Gate definitions
        Gate::define('manage-billing', [BillingPolicy::class, 'manageSubscription']);
        Gate::define('manage-onboarding', [OnboardingPolicy::class, 'manageSteps']);
        Gate::define('manage-features', [FeatureFlagPolicy::class, 'manageMatrix']);
        Gate::define('export-data', [ExportPolicy::class, 'export']);
        // #8180 — capacité `restaurant.reports` (rapports & exports CSV,
        // sans modèle propre) : la règle effective vit dans
        // RestaurantPermissions::canViewReports() (source unique, #7599).
        Gate::define('restaurant.reports', [RestaurantPermissions::class, 'canViewReports']);

        // REST-OS-6 (#8608) — capacités `restaurant.*` opérationnelles : les
        // permissions documentaires du manifest deviennent des Gates
        // EFFECTIFS, fail-closed (rôle inconnu → refus). Source unique :
        // RestaurantPermissions::can().
        Gate::define('restaurant.manage', [RestaurantPermissions::class, 'canManage']);
        Gate::define('restaurant.manager', [RestaurantPermissions::class, 'canManageFloor']);
        Gate::define('restaurant.server', [RestaurantPermissions::class, 'canServe']);
        Gate::define('restaurant.kitchen', [RestaurantPermissions::class, 'canWorkKitchen']);
        Gate::define('restaurant.rider', [RestaurantPermissions::class, 'canDeliver']);

        // #9207 — capacites `retail.*` : les permissions du manifest Retail
        // etaient PUREMENT DECLARATIVES (aucune policy ne les consommait, et
        // toutes les ecritures exigeaient `principal`/`rh` — un vendeur ne
        // pouvait donc pas tenir la caisse sans recevoir la paie et les RH).
        // Source unique : RetailPermissions::can() (fail-closed).
        Gate::define('retail.pos', [RetailPermissions::class, 'canOperatePos']);
        Gate::define('retail.orders', [RetailPermissions::class, 'canOperateOrders']);
        Gate::define('retail.catalog', [RetailPermissions::class, 'canManageCatalog']);
        Gate::define('retail.stock', [RetailPermissions::class, 'canOperateStock']);
        Gate::define('retail.settings', [RetailPermissions::class, 'canManageSettings']);
        Gate::define('retail.reports', [RetailPermissions::class, 'canViewReports']);

        // #9333 — capacité `viewTenantAudit` : consultation de la piste d'audit
        // tenant (obligation RGPD). Réservé au principal.
        Gate::define('viewTenantAudit', [\App\Core\Auth\Policies\AuditLogPolicy::class, 'viewTenantAudit']);
    }
}
