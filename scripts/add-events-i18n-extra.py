#!/usr/bin/env python3
"""Ajoute les cles i18n complementaires de la verticale Evenements (EVT-07).

Couvre les libelles de la vitrine /agenda, du formulaire de commande publique
et des listes de types/modes de la creation d'evenement, signales par la garde
`check-i18n-diff.js`. Idempotent.
"""
import json
import pathlib

ROOT = pathlib.Path(__file__).resolve().parents[1]
LOCALES = ROOT / "shared" / "i18n" / "locales"

EXTRA = {
    "fr": {
        "types": {
            "wedding": "Mariage",
            "ceremony": "Cérémonie",
            "concert": "Concert",
            "conference": "Conférence",
            "festival": "Festival",
            "corporate": "Événement d’entreprise",
            "sport": "Événement sportif",
            "other": "Autre",
        },
        "modes": {
            "ticket": "Billetterie",
            "rsvp": "Invitation (RSVP)",
            "both": "Billetterie et invitation",
        },
        "guestsImportPlaceholder": "Sophie Martin;sophie@example.com;2\nJulien Bernard",
        "public": {
            "metaTitle": "Agenda — événements à venir",
            "metaDescription": "Découvrez les mariages, cérémonies, concerts et autres événements publiés par les organisateurs : programme, lieu, billetterie et invitation.",
            "metaDescriptionShort": "Mariages, cérémonies, concerts : découvrez les événements publiés et réservez vos billets.",
            "notFoundTitle": "Événement introuvable — Agenda",
            "dateTbc": "Date à confirmer",
            "unlimited": "Disponibilité non limitée",
            "chooseCategory": "Choisissez une catégorie de billet.",
            "nameRequired": "Indiquez votre nom.",
            "orderFailed": "La commande n’a pas pu être enregistrée.",
            "networkError": "Réseau indisponible. Merci de réessayer.",
        },
    },
    "en": {
        "types": {
            "wedding": "Wedding",
            "ceremony": "Ceremony",
            "concert": "Concert",
            "conference": "Conference",
            "festival": "Festival",
            "corporate": "Corporate event",
            "sport": "Sporting event",
            "other": "Other",
        },
        "modes": {
            "ticket": "Ticketing",
            "rsvp": "Invitation (RSVP)",
            "both": "Ticketing and invitation",
        },
        "guestsImportPlaceholder": "Sophie Martin;sophie@example.com;2\nJulien Bernard",
        "public": {
            "metaTitle": "Agenda — upcoming events",
            "metaDescription": "Discover the weddings, ceremonies, concerts and other events published by organizers: programme, venue, ticketing and invitation.",
            "metaDescriptionShort": "Weddings, ceremonies, concerts: discover published events and book your tickets.",
            "notFoundTitle": "Event not found — Agenda",
            "dateTbc": "Date to be confirmed",
            "unlimited": "Unlimited availability",
            "chooseCategory": "Choose a ticket category.",
            "nameRequired": "Please enter your name.",
            "orderFailed": "The order could not be recorded.",
            "networkError": "Network unavailable. Please try again.",
        },
    },
    "ar": {
        "types": {
            "wedding": "حفل زفاف",
            "ceremony": "حفل",
            "concert": "حفل موسيقي",
            "conference": "مؤتمر",
            "festival": "مهرجان",
            "corporate": "فعالية مؤسسية",
            "sport": "فعالية رياضية",
            "other": "أخرى",
        },
        "modes": {
            "ticket": "بيع التذاكر",
            "rsvp": "دعوة (تأكيد الحضور)",
            "both": "تذاكر ودعوة",
        },
        "guestsImportPlaceholder": "Sophie Martin;sophie@example.com;2\nJulien Bernard",
        "public": {
            "metaTitle": "الأجندة — الفعاليات القادمة",
            "metaDescription": "اكتشف حفلات الزفاف والحفلات الموسيقية وغيرها من الفعاليات التي ينشرها المنظمون: البرنامج والمكان والتذاكر والدعوة.",
            "metaDescriptionShort": "حفلات زفاف وحفلات موسيقية: اكتشف الفعاليات المنشورة واحجز تذاكرك.",
            "notFoundTitle": "الفعالية غير موجودة — الأجندة",
            "dateTbc": "التاريخ سيُحدد لاحقًا",
            "unlimited": "توفر غير محدود",
            "chooseCategory": "اختر فئة التذكرة.",
            "nameRequired": "يرجى إدخال اسمك.",
            "orderFailed": "تعذر تسجيل الطلب.",
            "networkError": "الشبكة غير متاحة. يرجى المحاولة مرة أخرى.",
        },
    },
    "tr": {
        "types": {
            "wedding": "Düğün",
            "ceremony": "Tören",
            "concert": "Konser",
            "conference": "Konferans",
            "festival": "Festival",
            "corporate": "Kurumsal etkinlik",
            "sport": "Spor etkinliği",
            "other": "Diğer",
        },
        "modes": {
            "ticket": "Biletleme",
            "rsvp": "Davetiye (RSVP)",
            "both": "Biletleme ve davetiye",
        },
        "guestsImportPlaceholder": "Sophie Martin;sophie@example.com;2\nJulien Bernard",
        "public": {
            "metaTitle": "Ajanda — yaklaşan etkinlikler",
            "metaDescription": "Organizatörlerin yayınladığı düğünleri, törenleri, konserleri ve diğer etkinlikleri keşfedin: program, mekân, biletleme ve davetiye.",
            "metaDescriptionShort": "Düğünler, törenler, konserler: yayınlanan etkinlikleri keşfedin ve biletlerinizi ayırtın.",
            "notFoundTitle": "Etkinlik bulunamadı — Ajanda",
            "dateTbc": "Tarih teyit edilecek",
            "unlimited": "Sınırsız müsaitlik",
            "chooseCategory": "Bir bilet kategorisi seçin.",
            "nameRequired": "Lütfen adınızı girin.",
            "orderFailed": "Sipariş kaydedilemedi.",
            "networkError": "Ağ kullanılamıyor. Lütfen tekrar deneyin.",
        },
    },
}

for locale, extra in EXTRA.items():
    path = LOCALES / f"{locale}.json"
    data = json.loads(path.read_text(encoding="utf-8"))
    data["eventsModule"].update(extra)
    path.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n", encoding="utf-8")
    print(f"{locale}: +{len(extra)} sections")
