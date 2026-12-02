#!/usr/bin/env python3
"""Ajoute les libelles i18n de la strategie de distribution aux 4 locales.

Idempotent : relancer le script ne duplique rien. Les libelles sont ajoutes a
`i18n/ui.json` (source de verite des chaines d'interface). Le contenu
strategique lui-meme reste en francais (livrable de production), seuls les
libelles d'interface sont traduits.
"""
from __future__ import annotations

import json
from pathlib import Path

HERE = Path(__file__).resolve().parent
UI = HERE / "i18n" / "ui.json"

LABELS = {
    "fr": {
        "nav_strategy": "Strategie de distribution",
        "strat_title": "Strategie de distribution",
        "strat_kicker": "Poste de pilotage de la distribution",
        "strat_home_lead": "La distribution naturelle : etre trouve, s'essayer seul, servir plusieurs pays. Canaux, automations et indicateurs.",
        "strat_home_cta": "Ouvrir la strategie",
        "strat_missing": "Strategie non disponible (strategie-distribution.json absent).",
        "strat_constraints": "Contraintes qui imposent la distribution naturelle",
        "strat_forbidden": "Ce que la distribution naturelle n'est pas",
        "strat_pillars": "Les trois piliers",
        "strat_pillars_sub": "Decouvrabilite, auto-service, international par construction.",
        "strat_loop": "La boucle de distribution naturelle",
        "strat_loop_sub": "Chaque etape est mesurable et sans humain.",
        "strat_channels": "Canaux de distribution",
        "strat_channels_sub": "Une ligne n'est 'publie' que si elle porte une URL.",
        "strat_automations": "Automations",
        "strat_automations_sub": "Ce qui se declenche sans intervention humaine.",
        "strat_indicators": "Indicateurs",
        "strat_indicators_sub": "Mesures, jamais saisis a la main.",
        "strat_th_lever": "Levier",
        "strat_th_mechanism": "Mecanisme",
        "strat_th_proof": "Preuve attendue",
        "strat_th_channel": "Canal",
        "strat_th_target": "Cible",
        "strat_th_status": "Statut",
        "strat_th_owner": "Owner",
        "strat_th_auto": "Automation",
        "strat_th_trigger": "Declencheur",
        "strat_th_output": "Sortie",
        "strat_th_state": "Etat",
        "strat_th_indicator": "Indicateur",
        "strat_th_source": "Source",
        "strat_th_frequency": "Frequence",
        "strat_auto_yes": "automatisable",
        "strat_auto_no": "assiste",
        "strat_source": "Source de verite",
        "prompts_title": "Prompts IA par tache",
        "prompts_lead": "Un prompt autonome par tache de production. Collez celui dont vous avez besoin : l'agent produit cette piece, il n'improvise pas.",
        "dist_title": "Distribution",
        "dist_lead": "Ou ce film travaille dans la distribution naturelle.",
        "dist_step": "Etape de la boucle",
        "dist_channels": "Canaux",
    },
    "en": {
        "nav_strategy": "Distribution strategy",
        "strat_title": "Distribution strategy",
        "strat_kicker": "Distribution control room",
        "strat_home_lead": "Natural distribution: be found, self-serve, serve several countries. Channels, automations and indicators.",
        "strat_home_cta": "Open the strategy",
        "strat_missing": "Strategy unavailable (strategie-distribution.json missing).",
        "strat_constraints": "Constraints that force natural distribution",
        "strat_forbidden": "What natural distribution is not",
        "strat_pillars": "The three pillars",
        "strat_pillars_sub": "Discoverability, self-service, international by design.",
        "strat_loop": "The natural distribution loop",
        "strat_loop_sub": "Every step is measurable and human-free.",
        "strat_channels": "Distribution channels",
        "strat_channels_sub": "A line is 'published' only if it carries a URL.",
        "strat_automations": "Automations",
        "strat_automations_sub": "What fires without human intervention.",
        "strat_indicators": "Indicators",
        "strat_indicators_sub": "Measured, never hand-entered.",
        "strat_th_lever": "Lever",
        "strat_th_mechanism": "Mechanism",
        "strat_th_proof": "Expected proof",
        "strat_th_channel": "Channel",
        "strat_th_target": "Target",
        "strat_th_status": "Status",
        "strat_th_owner": "Owner",
        "strat_th_auto": "Automation",
        "strat_th_trigger": "Trigger",
        "strat_th_output": "Output",
        "strat_th_state": "State",
        "strat_th_indicator": "Indicator",
        "strat_th_source": "Source",
        "strat_th_frequency": "Frequency",
        "strat_auto_yes": "automatable",
        "strat_auto_no": "assisted",
        "strat_source": "Source of truth",
        "prompts_title": "AI prompts per task",
        "prompts_lead": "One self-contained prompt per production task. Paste the one you need: the agent produces that piece, it does not improvise.",
        "dist_title": "Distribution",
        "dist_lead": "Where this film works in natural distribution.",
        "dist_step": "Loop step",
        "dist_channels": "Channels",
    },
    "tr": {
        "nav_strategy": "Dagitim stratejisi",
        "strat_title": "Dagitim stratejisi",
        "strat_kicker": "Dagitim kontrol odasi",
        "strat_home_lead": "Dogal dagitim: bulunmak, kendi kendine denemek, birden fazla ulkeye hizmet. Kanallar, otomasyonlar ve gostergeler.",
        "strat_home_cta": "Stratejiyi ac",
        "strat_missing": "Strateji yok (strategie-distribution.json eksik).",
        "strat_constraints": "Dogal dagitimi zorunlu kilan kisitlar",
        "strat_forbidden": "Dogal dagitim ne degildir",
        "strat_pillars": "Uc sutun",
        "strat_pillars_sub": "Kesfedilebilirlik, self-servis, tasarim geregi uluslararasi.",
        "strat_loop": "Dogal dagitim dongusu",
        "strat_loop_sub": "Her adim olculebilir ve insansiz.",
        "strat_channels": "Dagitim kanallari",
        "strat_channels_sub": "Bir satir ancak URL tasiyorsa 'yayinlandi' sayilir.",
        "strat_automations": "Otomasyonlar",
        "strat_automations_sub": "Insan mudahalesi olmadan tetiklenenler.",
        "strat_indicators": "Gostergeler",
        "strat_indicators_sub": "Olculur, elle girilmez.",
        "strat_th_lever": "Kaldirac",
        "strat_th_mechanism": "Mekanizma",
        "strat_th_proof": "Beklenen kanit",
        "strat_th_channel": "Kanal",
        "strat_th_target": "Hedef",
        "strat_th_status": "Durum",
        "strat_th_owner": "Sahip",
        "strat_th_auto": "Otomasyon",
        "strat_th_trigger": "Tetikleyici",
        "strat_th_output": "Cikti",
        "strat_th_state": "Hal",
        "strat_th_indicator": "Gosterge",
        "strat_th_source": "Kaynak",
        "strat_th_frequency": "Siklik",
        "strat_auto_yes": "otomatiklestirilebilir",
        "strat_auto_no": "destekli",
        "strat_source": "Kaynak",
        "prompts_title": "Gorev basina AI istemleri",
        "prompts_lead": "Uretim gorevi basina bagimsiz bir istem. Ihtiyaciniz olani yapistirin: ajan o parcayi uretir, dogaclama yapmaz.",
        "dist_title": "Dagitim",
        "dist_lead": "Bu filmin dogal dagitimdaki yeri.",
        "dist_step": "Dongu adimi",
        "dist_channels": "Kanallar",
    },
    "ar": {
        "nav_strategy": "استراتيجية التوزيع",
        "strat_title": "استراتيجية التوزيع",
        "strat_kicker": "غرفة قيادة التوزيع",
        "strat_home_lead": "التوزيع الطبيعي: أن تُكتشف، أن تُجرَّب ذاتيًا، أن تخدم عدة بلدان. القنوات والأتمتة والمؤشرات.",
        "strat_home_cta": "افتح الاستراتيجية",
        "strat_missing": "الاستراتيجية غير متاحة (strategie-distribution.json مفقود).",
        "strat_constraints": "القيود التي تفرض التوزيع الطبيعي",
        "strat_forbidden": "ما ليس عليه التوزيع الطبيعي",
        "strat_pillars": "الركائز الثلاث",
        "strat_pillars_sub": "قابلية الاكتشاف، الخدمة الذاتية، الدولية بالتصميم.",
        "strat_loop": "حلقة التوزيع الطبيعي",
        "strat_loop_sub": "كل خطوة قابلة للقياس وبدون تدخل بشري.",
        "strat_channels": "قنوات التوزيع",
        "strat_channels_sub": "لا يُعد السطر 'منشورًا' إلا إذا حمل رابطًا.",
        "strat_automations": "الأتمتة",
        "strat_automations_sub": "ما يُشغَّل دون تدخل بشري.",
        "strat_indicators": "المؤشرات",
        "strat_indicators_sub": "تُقاس، ولا تُدخل يدويًا.",
        "strat_th_lever": "الرافعة",
        "strat_th_mechanism": "الآلية",
        "strat_th_proof": "الدليل المتوقع",
        "strat_th_channel": "القناة",
        "strat_th_target": "الهدف",
        "strat_th_status": "الحالة",
        "strat_th_owner": "المسؤول",
        "strat_th_auto": "الأتمتة",
        "strat_th_trigger": "المُشغِّل",
        "strat_th_output": "المخرج",
        "strat_th_state": "الوضع",
        "strat_th_indicator": "المؤشر",
        "strat_th_source": "المصدر",
        "strat_th_frequency": "التكرار",
        "strat_auto_yes": "قابل للأتمتة",
        "strat_auto_no": "بمساعدة",
        "strat_source": "المصدر",
        "prompts_title": "مطالبات الذكاء الاصطناعي لكل مهمة",
        "prompts_lead": "مطالبة مستقلة لكل مهمة إنتاج. الصق ما تحتاجه: ينتج الوكيل ذلك الجزء، ولا يرتجل.",
        "dist_title": "التوزيع",
        "dist_lead": "أين يعمل هذا الفيلم في التوزيع الطبيعي.",
        "dist_step": "خطوة الحلقة",
        "dist_channels": "القنوات",
    },
}


# Libelles existants a REECRIRE : l'espace n'est plus seulement un espace de
# redaction de scripts, il porte la strategie de distribution. Ces cles sont
# donc mises a jour (pas seulement ajoutees).
OVERRIDES = {
    "fr": {
        "brand": "Distribution & scripts",
        "home_kicker": "Espace distribution",
        "home_title": "La distribution de la solution, du film au canal",
        "home_lead": "La strategie de distribution naturelle (sans intervention humaine, internationale), les canaux, les automations, et les 38 scripts video qui alimentent ces canaux. Chaque script est complet : hook, decoupage seconde par seconde, voix off, plans, CTA, et prompts IA de production.",
    },
    "en": {
        "brand": "Distribution & scripts",
        "home_kicker": "Distribution space",
        "home_title": "Distributing the solution, from film to channel",
        "home_lead": "The natural distribution strategy (human-free, international), the channels, the automations, and the 38 video scripts that feed those channels. Every script is complete: hook, second-by-second breakdown, voice-over, shots, CTA, and AI production prompts.",
    },
    "tr": {
        "brand": "Dagitim ve senaryolar",
        "home_kicker": "Dagitim alani",
        "home_title": "Cozumun dagitimi, filmden kanala",
        "home_lead": "Dogal dagitim stratejisi (insansiz, uluslararasi), kanallar, otomasyonlar ve bu kanallari besleyen 38 video senaryosu. Her senaryo eksiksiz: kanca, saniye saniye dokum, seslendirme, planlar, CTA ve AI uretim istemleri.",
    },
    "ar": {
        "brand": "التوزيع والنصوص",
        "home_kicker": "مساحة التوزيع",
        "home_title": "توزيع الحل، من الفيلم إلى القناة",
        "home_lead": "استراتيجية التوزيع الطبيعي (بدون تدخل بشري، دولية)، والقنوات، والأتمتة، و38 نصًا فيديويًا تغذي هذه القنوات. كل نص كامل: الخطاف، التقسيم ثانية بثانية، التعليق الصوتي، اللقطات، الدعوة، ومطالبات الإنتاج بالذكاء الاصطناعي.",
    },
}


def main() -> None:
    data = json.loads(UI.read_text(encoding="utf-8"))
    added = 0
    for loc, labels in LABELS.items():
        node = data.setdefault(loc, {})
        for key, val in labels.items():
            if key not in node:
                node[key] = val
                added += 1
    updated = 0
    for loc, labels in OVERRIDES.items():
        node = data.setdefault(loc, {})
        for key, val in labels.items():
            if node.get(key) != val:
                node[key] = val
                updated += 1
    UI.write_text(json.dumps(data, ensure_ascii=False, indent=2) + "\n",
                  encoding="utf-8")
    print(f"i18n : {added} libelle(s) ajoute(s), {updated} reecrit(s) "
          f"sur {len(LABELS)} locales.")


if __name__ == "__main__":
    main()
