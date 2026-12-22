# Campagnes vidéo grand public — scripts et prompts

**Statut :** scripts de préproduction, version de travail du 19 décembre 2026. Les voix off turques doivent être relues par un locuteur natif. Aucun film n’est déclaré tourné ou publié.

Ces huit films présentent les vitrines grand public séparées. La marque affichée dans le film est celle de la vitrine concernée. Ne pas ajouter le nom, le logo ou l’URL de Leopardo aux créations destinées aux visiteurs de ces marques. Le kit Verinox reste séparé dans [`verinox/`](verinox/README.md).

Le modèle de licence professionnelle est documenté dans
[`ADR-GTM-003`](../GOTO_MARKET/ADR_GTM_003_OFFRE_MARQUES_INDEPENDANTES.md),
mais son checkout n’est pas encore disponible. Ces films s’adressent aux
consommateurs; ils ne mentionnent donc pas l’année gratuite, l’abonnement
tenant ou la licence à vie.

## Règles de production communes

- Durée cible : 30 secondes; masters 16:9 et adaptations 9:16. Garder les phrases courtes et sous-titrer chaque voix off.
- Utiliser les captures du build de la vitrine correspondant au nom de la campagne. Prendre logo, palette, typographie, icône et visuel uniquement dans `front/web/public/surfaces/<vertical>/` et les tokens de `front/web/src/modules/public-surfaces/`.
- Remplacer les contenus par des données de démonstration fictives. Ne pas générer de logo, écran d’application, prix, disponibilité, avis, résultat, statut ou texte turc avec une IA.
- Ne montrer que des actions vérifiées dans le build retenu. Pas d’écran de succès, de réservation, de paiement, de course attribuée ou de candidature envoyée si ce résultat n’a pas été testé de bout en bout.
- Les hôtes personnalisés ne sont pas indiqués ici : les hôtes du registre marketing sont encore des cibles, pas des domaines publiés. Avant toute diffusion, ajouter le lien approuvé et vérifier qu’il fonctionne.
- Créer les `.srt` et `.vtt` après la relecture finale de la voix off et le verrouillage du montage.

## PVB-01 — Zeat · Restaurants

**Angle :** découvrir les restaurants et leurs informations publiques. Aucun achat ou service de livraison n’est promis.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Akşam yemeği için yeni bir yer mi arıyorsunuz?” | Une personne choisit où dîner; aucun logo tiers lisible. Carton : `Bu akşam nerede?` |
| 5–12 s | “Zeat ile restoranları keşfedin.” | Capture du vrai annuaire Zeat sur des données fictives. |
| 12–22 s | “Menüyü ve restoran bilgilerini tek tek inceleyin.” | Ouvrir une vraie fiche et son menu; montrer seulement les détails présents. |
| 22–30 s | “Zeat. Masanıza giden yol burada başlar.” | Logo officiel. CTA : `Restoranları keşfedin` après validation du lien. |

**Prompt de production :** Film vertical et horizontal de découverte gastronomique, humain et chaleureux. Capturer l’annuaire et la fiche restaurant réels de Zeat avec des données fictives. Préserver la palette et la typographie officielles. Ne pas montrer de commande, de paiement, de livraison ni de réservation confirmée. Ajouter le logo et les textes uniquement en montage depuis les fichiers approuvés.

## PVB-02 — Tijaroq · Commerce de proximité

**Angle :** parcourir les boutiques et leurs catalogues; ne pas promettre qu’un achat ou une livraison est disponible.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Yeni bir şey bulmak için uzağa bakmanız gerekmiyor.” | Vitrine de quartier, plan de détail sans marque tierce. |
| 5–12 s | “Tijaroq’ta mağazaları ve kataloglarını keşfedin.” | Capture du vrai annuaire de boutiques. Carton : `Yakınınızdaki mağazalar` |
| 12–22 s | “Ürünleri ve mağaza bilgilerini kolayca inceleyin.” | Parcourir le catalogue réel; ne pas afficher de stock ou de prix non confirmés. |
| 22–30 s | “Tijaroq. Alışverişin yakındaki yüzü.” | Logo officiel. CTA : `Mağazaları keşfedin` après validation du lien. |

**Prompt de production :** Créer un film de découverte des commerces locaux avec l’identité officielle Tijaroq. L’éditeur capture le vrai annuaire et les vrais catalogues du build. Ne pas inventer de produit, de prix, de stock, de panier, de paiement ou de livraison. Garder une composition lisible sur téléphone; intégrer les textes turcs et le logo officiel en postproduction.

## PVB-03 — Rouvana · Hébergement

**Angle :** comparer des lieux de séjour à partir des informations réellement affichées.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Bir sonraki konaklamanız için seçeneklere bakın.” | Préparer un voyage, sans destination inventée affichée à l’écran. |
| 5–12 s | “Rouvana’da otel ve konaklama seçeneklerini keşfedin.” | Capture de l’annuaire réel des établissements. |
| 12–22 s | “Konumu, olanakları ve güncel bilgileri karşılaştırın.” | Ouvrir une fiche réelle; disponibilité seulement si la source est active et vérifiée. |
| 22–30 s | “Rouvana. Size uygun konaklamayı keşfedin.” | Logo officiel. CTA : `Konaklama seçeneklerini inceleyin` après validation du lien. |

**Prompt de production :** Film calme consacré à la découverte d’hébergements, avec l’identité officielle Rouvana. Capturer des fiches du build et utiliser des données de démonstration fictives. N’afficher une disponibilité que si elle vient d’une source connectée et a été vérifiée le jour du tournage. Ne pas simuler de réservation, de paiement ou de confirmation.

## PVB-04 — Daryli · Fournisseurs et négoce

**Angle :** parcourir des fournisseurs et informations commerciales, sans garantir une vérification ou une transaction.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Doğru tedarikçiyi bulmak, doğru bilgiyi görmekle başlar.” | Responsable achats consultant une liste, sans documents confidentiels. |
| 5–12 s | “Daryli’de tedarikçileri ve ticari ürünleri keşfedin.” | Capture de l’annuaire Daryli avec comptes fictifs. |
| 12–22 s | “Profil ve ürün bilgilerini karşılaştırın.” | Fiche publique et catalogue réels; masquer toute donnée non fictive. |
| 22–30 s | “Daryli. İşiniz için doğru bağlantıyı arayın.” | Logo officiel. CTA : `Tedarikçileri keşfedin` après validation du lien. |

**Prompt de production :** Film B2B grand public sobre pour Daryli. Montrer uniquement les profils et catalogues réellement servis dans le build, avec données fictives. Ne pas qualifier un fournisseur de vérifié, ne pas afficher une offre, un tarif, un stock ou une opération import/export sans preuve à l’écran et validation métier. Pas de contrat ou de transaction simulés.

## PVB-05 — Gvoyage · Voyage

**Angle :** découvrir et comparer les trajets. Le billet et le paiement ne sont pas montrés tant que le parcours final n’est pas vérifié.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Yola çıkmadan önce seçeneklerinizi görün.” | Voyageur prépare un itinéraire, sans afficher de données personnelles. |
| 5–12 s | “Gvoyage’da seferleri ve güzergâhları keşfedin.” | Capture réelle des résultats de recherche Gvoyage, avec données fictives. |
| 12–22 s | “Saat ve yolculuk bilgilerini karşılaştırın.” | Parcourir les détails visibles; pas de disponibilité inventée. |
| 22–30 s | “Gvoyage. Yolculuğunuza doğru yerden başlayın.” | Logo officiel. CTA : `Seferleri keşfedin` après validation du lien. |

**Prompt de production :** Créer un film de découverte de trajets pour Gvoyage avec son identité officielle. Capturer une recherche réellement disponible et des trajets fictifs. Ne pas montrer de billet émis, de siège garanti, de tarif payé ou de réservation confirmée sans test complet du parcours réel. Aucun logo de transporteur sans autorisation.

## PVB-06 — Pharmax · Pharmacies

**Angle :** trouver les coordonnées et horaires publics d’une pharmacie, sans conseil médical ou vente de médicaments.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Size yakın bir eczane mi arıyorsunuz?” | Recherche d’une adresse, sans personne malade ni médicament identifiable. |
| 5–12 s | “Pharmax ile eczaneleri ve çalışma saatlerini bulun.” | Capture réelle de l’annuaire, avec données de démonstration. |
| 12–22 s | “Adres ve nöbet bilgilerini kontrol edin.” | Ouvrir une fiche réelle; l’horaire de garde doit provenir d’une source à jour. |
| 22–30 s | “Pharmax. Eczane bilgileri, kolayca erişilebilir.” | Logo officiel. CTA : `Eczaneleri keşfedin` après validation du lien. |

**Prompt de production :** Film informatif pour Pharmax, identité officielle uniquement. Montrer l’annuaire et les horaires réellement disponibles avec des données fictives. Les informations de garde doivent être revérifiées le jour de la capture. Ne pas recommander de médicament, interpréter une ordonnance, diagnostiquer, afficher des données de santé ou simuler une vente.

## PVB-07 — Rimaya · Mobilité avec chauffeur

**Angle :** comparer les opérateurs et consulter une demande de course; aucune attribution instantanée n’est garantie.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Şehrinizde yolculuk için seçenekleri karşılaştırın.” | Une personne prépare son trajet; aucun point GPS personnel visible. |
| 5–12 s | “Rimaya’da ulaşım operatörlerini keşfedin.” | Capture réelle de la liste publique d’opérateurs. |
| 12–22 s | “Size uygun seçeneği inceleyip yolculuk talebi oluşturun.” | Montrer uniquement le formulaire public existant; s’arrêter avant l’envoi s’il n’a pas été validé. |
| 22–30 s | “Rimaya. Şehrinizdeki yolculuk seçeneklerini görün.” | Logo officiel. CTA : `Operatörleri keşfedin` après validation du lien. |

**Prompt de production :** Film de découverte de mobilité pour Rimaya. Filmer l’annuaire et, uniquement après validation, le vrai formulaire de demande sur des données fictives. Ne pas générer de carte ou de position précise, ne pas promettre un chauffeur, un délai d’arrivée, un prix ni une course confirmée.

## PVB-08 — Khedma · Emploi

**Angle :** découvrir des offres et préparer une candidature, sans garantir une embauche.

| Temps | Voix off turque (brouillon) | Image réelle / carton |
| --- | --- | --- |
| 0–5 s | “Yeni bir fırsat, doğru ilanı bulmakla başlar.” | Candidat consulte des offres sur son téléphone. |
| 5–12 s | “Khedma’da şirketlerin iş ilanlarını keşfedin.” | Capture réelle de l’annuaire d’offres, avec entreprises de démonstration. |
| 12–22 s | “İlanın ayrıntılarını inceleyin ve başvuru adımlarını görün.” | Fiche réelle; ne pas afficher de salaire ou de candidature envoyée non vérifiés. |
| 22–30 s | “Khedma. Yeni fırsatları keşfedin.” | Logo officiel. CTA : `İlanları keşfedin` après validation du lien. |

**Prompt de production :** Film de découverte d’offres d’emploi pour Khedma avec la marque officielle. Capturer les offres et fiches réelles avec des données fictives. Ne pas inventer d’employeur, de salaire, de statut de recrutement, d’envoi de candidature ou de promesse d’embauche. Afficher les textes turcs uniquement depuis les cartons relus.

## Validation avant tournage

Pour chaque campagne, joindre à la fiche de production le SHA du build capturé, le chemin réel de la page filmée, l’accord de la personne qui relit le turc, le statut des interactions visibles et le lien public approuvé. Toute interaction bloquée dans ce document reste une limite de tournage, pas une invitation à fabriquer un écran.
