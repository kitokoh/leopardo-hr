# SCRIPTS VIDÉOS COURTES — LEOPARDO

Les éditions F1 à F8 sont disponibles dans les [scripts de montage révisés](SCRIPTS_MONTAGE.md#f1--enregistrer-un-pointage) et le [lecteur HTML](ANIMATIQUES_VIDEOS.html?film=F1). Utiliser ces cartons et les états réellement observés pour la version de cinq secondes.

## 8 vidéos de 5 secondes pour TikTok, Reels, Shorts, YouTube

> **Catégorie** : Leopardo est une **suite métier des entreprises de terrain** — jamais un « logiciel RH » (décision P03, `docs/REFERENTIEL_PRODUIT/MESSAGE.md`). Le nom « Leopardo HR » ne subsiste que comme identifiant technique figé du dépôt.
>
> **Chiffres** : aucun chiffre de performance à l'écran sans mesure datée dans `docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md`.
>
> **Écran réel** : chaque plan produit est une captation de l'application livrée, sur données de démonstration fictives.
>
> **Deux prompts par vidéo, deux rôles.** Le bloc **« Prompt Génération »** est une intention visuelle (moodboard, style, lumière) : il ne doit **jamais** être utilisé pour générer l'écran produit, car un modèle d'image inventerait une interface qui n'existe pas. Le bloc **« Prompt pour agent IA de production »** est le contrat d'exécution : il impose la captation de l'app réelle, le nommage des fichiers et l'auto-contrôle. En cas de contradiction, c'est le second qui fait foi.

---

## SPÉCIFICATIONS TECHNIQUES

- **Durée :** 5 secondes exactes par vidéo
- **Format :** 9:16 vertical (1080x1920)
- **Style :** Apple keynote ultra-moderne, startup licorne
- **Musique :** Son trend TikTok/Reels du moment (à adapter)
- **Texte overlay :** Police Inter Bold, blanc avec ombre portée
- **Transitions :** Fluides, dynamiques, sans coupures brusques
- **CTA final :** Logo Leopardo + "Essai gratuit 14j" + QR Code

---

## VIDÉO 1 — POINTAGE EN 1 CLIC

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | Employé arrive devant entreprise, sort smartphone | — | Bruit pas + notification douce |
| 1-2s | Gros plan doigt clique "Pointer" sur app Leopardo | — | Tap sonore satisfaisant |
| 2-3s | Animation cercle vert + check ✓ | "Pointage..." | Whoosh fluide |
| 3-4s | Écran validation "Présence enregistrée ✅" | "enregistrée !" | Ding positif |
| 4-5s | Logo Leopardo + CTA | "Pointage en 1 clic" + QR Code | Jingle brand |

### Prompt Génération

```
Créer une vidéo publicitaire verticale 9:16 de 5 secondes ultra premium style Apple keynote. Séquence 1 : employé africain souriant arrivant au travail, sort smartphone de sa poche. Séquence 2 : gros plan écran smartphone montrant interface Leopardo avec bouton "Pointer" moderne. Séquence 3 : doigt clique bouton, animation cercle vert progressif avec check. Séquence 4 : écran validation "Présence enregistrée" avec coche verte. Séquence 5 : logo Leopardo + texte "Pointage en 1 clic". Transitions fluides, design iOS premium, lumière naturelle professionnelle, qualité publicité mondiale, rendu photoréaliste 4K.
```

### Notes Production

- 🎵 Musique : Son trending "positive tech" TikTok
- ⚡ Rythme : Très dynamique, pas de temps mort
- 🎨 Couleur : Dominante bleu nuit Leopardo + accents verts validation
- 📱 Mockup : iPhone 15 Pro ou équivalent premium

---


### Prompt pour agent IA de production — Vidéo 1

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 1 « POINTAGE EN 1 CLIC » (pointage mobile) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Le geste de pointage doit être filmé sur l'app réelle (bouton « Pointer »), pas sur une maquette. Le badge de validation est vert #16A34A.

SORTIES
- leopardo_short01_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## VIDÉO 2 — ABSENCES EN TEMPS RÉEL

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | Employé sur canapé, ouvre app Leopardo | — | Notification téléphone |
| 1-2s | Remplit formulaire absence rapide | "Demande" | Tap tap tapping |
| 2-3s | Envoi, animation envolée | "envoyée" | Whoosh aérien |
| 3-4s | Cut manager reçoit notif, valide instantanément | "validée" | Tap + ding |
| 4-5s | Split screen : les deux sourient + logo | "Temps réel" + QR | Jingle brand |

### Prompt Génération

```
Vidéo verticale 9:16 de 5 secondes style SaaS premium. Séquence 1 : employé européen détendu sur canapé ouvrant application Leopardo sur smartphone. Séquence 2 : doigts remplissant rapidement formulaire absence moderne (dates, motif). Séquence 3 : bouton envoyer cliqué, animation papier s'envolant digitalement. Séquence 4 : cut instantané vers manager dans bureau recevant notification push, cliquant "Valider". Séquence 5 : split screen montrant les deux utilisateurs souriants + logo Leopardo + texte "Absences validées en temps réel". Design UI moderne, transitions snap, lumière naturelle, qualité campagne Instagram Reels.
```

### Notes Production

- 🎵 Musique : Son "instant satisfaction" trending
- ⚡ Rythme : Cut rapide entre employé/manager
- 🎨 Couleur : Warm tones employé, cool tones manager
- 💬 UI : Montrer vrai formulaire avec champs réalistes

---


### Prompt pour agent IA de production — Vidéo 2

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 2 « ABSENCES EN TEMPS RÉEL » (demande d'absence + validation manager) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Montrer le vrai formulaire (dates, motif) et la vraie notification de validation. Le cut employé → manager doit être instantané.

SORTIES
- leopardo_short02_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## VIDÉO 3 — AVANCES SUR SALAIRE

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | Employé regarde facture/sourcils froncés | — | Son inquietude légère |
| 1-2s | Ouvre Leopardo, section "Avances" | "Besoin" | Tap écran |
| 2-3s | Remplit demande avance, montant visible | "d'une avance ?" | Writing sound |
| 3-4s | Validation manager instantanée + notif confirmation | "Validée ✅" | Ding joyeux |
| 4-5s | Employé sourit soulagé + logo | "Avances simplifiées" + QR | Jingle brand |

### Prompt Génération

```
Publicité verticale fintech premium 5 secondes. Séquence 1 : jeune employé africain regardant facture avec expression préoccupée. Séquence 2 : ouvre smartphone, navigation rapide vers section "Avances sur salaire" interface Leopardo moderne type app bancaire. Séquence 3 : saisie montant (ex: 200€), formulaire épuré. Séquence 4 : notification push reçue "Avance validée ✅", expression soulagement. Séquence 5 : sourire large + logo Leopardo + texte "Avances simplifiées". Style applications fintech modernes (Revolut, N26), lumière douce, émotion authentique, qualité publicité inclusive.
```

### Notes Production

- 🎵 Musique : Build-up émotionnel puis résolution positive
- ⚡ Rythme : Montée tension → libération rapide
- 🎨 Couleur : Début tons froids, fin tons chauds
- 😊 Émotion : Authentique, pas exagérée

---


### Prompt pour agent IA de production — Vidéo 3

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 3 « AVANCES SUR SALAIRE » (demande d'avance sur salaire) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Le module d'avance existe (Payroll : ManagerApproveSalaryAdvance, MarkSalaryAdvancePaid). Ne jamais afficher de montant réel : un montant de démonstration, jamais un taux.

SORTIES
- leopardo_short03_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## VIDÉO 4 — TÂCHES SYNCHRONISÉES

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | Manager assigne tâche depuis smartphone | "Tâche" | Tap typing |
| 1-2s | Animation tâche voyage dans les airs | "assignée" | Whoosh trajet |
| 2-3s | Employé reçoit notif sur son téléphone | "reçue" | Notification |
| 3-4s | Employé marque tâche comme faite | "effectuée" | Check sound |
| 4-5s | Manager voit update instantané + logo | "Toujours synchro" + QR | Jingle brand |

### Prompt Génération

```
Vidéo startup moderne verticale 5 secondes. Séquence 1 : manager européen dans open space assignant tâche via interface liste Leopardo (drag-drop visible). Séquence 2 : animation abstraite tâche (icône document) voyageant dans les airs avec traînée lumineuse. Séquence 3 : employé sur chantier recevant notification "Nouvelle tâche" sur smartphone. Séquence 4 : employé cliquant "Terminée" avec coche verte. Séquence 5 : retour manager voyant statut mis à jour instantanément + logo Leopardo + texte "Une équipe toujours synchronisée". Style communication visuelle fluide, design motion graphic premium, lumière mixte bureau/extérieur, qualité démo produit dynamique.
```

### Notes Production

- 🎵 Musique : Son "connectivity" technologique
- ⚡ Rythme : Fluide comme un workflow parfait
- 🎨 Effets : Traînée lumineuse pour symboliser transmission
- 🔄 Boucle : Peut tourner en loop parfaite

---


### Prompt pour agent IA de production — Vidéo 4

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 4 « TÂCHES SYNCHRONISÉES » (assignation et suivi de tâche) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Le module Planning expose POST /api/v1/tasks. Montrer l'assignation, la notification et le passage à « terminée » sur l'app réelle.

SORTIES
- leopardo_short04_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## VIDÉO 5 — QR CODE ONBOARDING

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | Nouvel employé arrive, air perdu | "Nouveau ?" | Bruit ambiant |
| 1-2s | Scanne QR Code affiché au mur | "Scannez" | Bip scanner |
| 2-3s | Téléphone vibre, app s'ouvre auto | "Rejoignez" | Whoosh ouverture |
| 3-4s | Profil créé automatiquement, welcome screen | "en 30 secondes" | Ding welcome |
| 4-5s | Employé sourit, prêt + logo | "Onboarding express" + QR | Jingle brand |

### Prompt Génération

```
Vidéo futuriste verticale 5 secondes. Séquence 1 : jeune employé premier jour, regardant autour lui légèrement perdu. Séquence 2 : repère QR Code Leopardo affiché sur mur/tableau, sort smartphone. Séquence 3 : scan QR Code avec animation laser rouge + vibration téléphone. Séquence 4 : écran smartphone montrant onboarding automatique (nom pré-rempli, photo prise, profil créé). Séquence 5 : employé souriant, téléphone en main, prêt à travailler + logo Leopardo + texte "Rejoignez votre entreprise en quelques secondes". Style technologie magique, design onboarding seamless, lumière accueillante, qualité expérience utilisateur parfaite.
```

### Notes Production

- 🎵 Musique : Son "magic moment" découverte
- ⚡ Rythme : Mystère → révélation → satisfaction
- 🎨 Effet : Scan QR avec rayon lumineux stylisé
- ✨ Magie : Montrer simplicité extrême

---


### Prompt pour agent IA de production — Vidéo 5

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 5 « QR CODE ONBOARDING » (onboarding par QR signé) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Le QR d'onboarding est signé et expire (OnboardingQrService). Montrer le scan et le profil pré-rempli, jamais un QR forgeable.

SORTIES
- leopardo_short05_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## VIDÉO 6 — KIOSQUE SÉCURISÉ

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | Employé approche tablette murale | — | Pas approchants |
| 1-2s | Reconnaissance faciale scan (cercle animé) | "Scan facial" | Scan sonore tech |
| 2-3s | Cercle devient vert, check ✓ | "Validé" | Ding sécurité |
| 3-4s | Présence enregistrée + heure affichée | "08:02" | Click horloge |
| 4-5s | Employé part travailler + logo | "Présence sécurisée" + QR | Jingle brand |

### Prompt Génération

```
Vidéo high-tech verticale 5 secondes style contrôle accès premium. Séquence 1 : employé s'approchant d'une tablette fixée au mur en mode kiosque Leopardo. Séquence 2 : gros plan visage, animation cercle de reconnaissance faciale tournant (style FaceID Apple). Séquence 3 : cercle passe du bleu au vert avec coche de validation. Séquence 4 : écran affiche "Présence enregistrée - 08:02". Séquence 5 : employé hochant tête satisfait, partant vers son poste + logo Leopardo + texte "Présence sécurisée". Style technologie biométrique avancée, design interface futuriste épurée, éclairage professionnel, qualité système sécurité enterprise.
```

### Notes Production

- 🎵 Musique : Son "security approved" technologique
- ⚡ Rythme : Méthodique, rassurant
- 🔒 Message : Sécurité ≠ complexité
- 🛡️ Trust : Inspirer confiance absolue

---


### Prompt pour agent IA de production — Vidéo 6

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 6 « KIOSQUE SÉCURISÉ » (pointage kiosque biométrique) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Méthodes réelles configurables par tenant : fingerprint, face, card (docs/kiosk/punch-methods-config.md). Un échec biométrique ne crée jamais de présence : ne pas le suggérer.

SORTIES
- leopardo_short06_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## VIDÉO 7 — PAIE SIMPLIFIÉE

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | DRH devant écran avec café, air stressé | "Paie..." | Soupir léger |
| 1-2s | Clique "Générer paies" sur Leopardo | "en 1 clic" | Click souris |
| 2-3s | Animation bulletins générés (compteur rapide) | "100 bulletins" | Machine qui tourne |
| 3-4s | Notifications envoyées aux employés | "envoyés ✅" | Pling pling pling |
| 4-5s | DRH sourit soulagée + logo | "Paie simplifiée" + QR | Jingle brand |

### Prompt Génération

```
Vidéo entreprise premium verticale 5 secondes. Séquence 1 : responsable RH européenne devant ordinateur fin de mois, tasse café, expression légèrement stressée. Séquence 2 : clic souris sur bouton "Générer les paies" interface Leopardo dashboard. Séquence 3 : animation visuelle bulletins de salaire se générant en cascade (compteur 1...50...100). Séquence 4 : multiples notifications push partant vers smartphones employés. Séquence 5 : DRH souriante, se penchant en arrière soulagée + logo Leopardo + texte "Paie simplifiée". Style transformation digitale RH, design dashboard data moderne, lumière bureau fin de journée, qualité témoignage client satisfait.
```

### Notes Production

- 🎵 Musique : Tension → libération satisfaisante
- ⚡ Rythme : Problème → solution instantanée
- 📊 Visuel : Compteur qui tourne vite (effet wow)
- 😌 Émotion : Soulagement authentique

---


### Prompt pour agent IA de production — Vidéo 7

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 7 « PAIE SIMPLIFIÉE » (génération de bulletins) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Ne jamais afficher « 100 bulletins » comme un chiffre de performance : c'est un compteur de démonstration. Aucun montant réel, aucun taux de cotisation.

SORTIES
- leopardo_short07_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## VIDÉO 8 — COMPANY OS COMPLET

### Script

**Durée totale :** 5 secondes

| Temps | Visuel | Texte Overlay | Audio/SFX |
|-------|--------|---------------|-----------|
| 0-1s | Rapid fire : pointage QR (0.5s) | "Pointage" | Tap |
| 1-2s | Rapid fire : tâches assignées (0.5s) | "Tâches" | Whoosh |
| 2-3s | Rapid fire : bulletin paie (0.5s) | "Paie" | Ding |
| 3-4s | Rapid fire : documents signés (0.5s) | "Documents" | Swipe |
| 4-5s | Zoom out : tout dans une app + logo | "Tout en un" + QR | Jingle brand final |

### Prompt Génération

```
Vidéo teaser Apple+Tesla verticale 5 secondes. Séquence 1 (0.5s) : pointage QR Code ultra-rapide. Séquence 2 (0.5s) : assignation tâche avec animation fluide. Séquence 3 (0.5s) : bulletin de salaire digital apparaissant. Séquence 4 (0.5s) : signature électronique sur document. Séquence 5 (0.5s) : notifications push multiples. Séquence 6 (2s) : zoom out révélant toutes ces fonctionnalités dans une seule interface smartphone Leopardo élégante + logo + texte "Toute votre entreprise dans votre poche". Rythme effréné style bande-annonce, design ultra-premium, transitions snap parfaites, lumière cinématographique, qualité publicité Super Bowl.
```

### Notes Production

- 🎵 Musique : Build-up crescendo puis drop final
- ⚡ Rythme : Très rapide, presque subliminal
- 🎬 Montage : Cut toutes les 0.5s maximum
- 💥 Impact : Doit laisser bouche bée

---


### Prompt pour agent IA de production — Vidéo 8

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain.
Tu produis la video courte 8 « COMPANY OS COMPLET » (vue d'ensemble de la suite) a partir du script ci-dessus, sans rien inventer.

LIVRABLE
- 5 secondes exactes, 9:16 (1080x1920), 30 fps, H.264 High, AAC 320 kbps
- Style Apple keynote / SaaS premium : transitions fluides, aucun temps mort
- Texte overlay Inter Bold, blanc avec ombre portee, dans les 60 % centraux (zone sure TikTok)
- Sous-titres brules obligatoires (80 % regardent sans son)
- Logo Leopardo dans la derniere frame + CTA « Essai gratuit 14 j » + QR code
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A

CONTRAINTES NON NEGOCIABLES
1. Categorie = « suite metier des entreprises de terrain ». Jamais « logiciel RH », « SaaS RH », « HR software », ni « Business OS ».
2. Chaque plan produit est une captation de l'application reellement livree, sur donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre de performance a l'ecran sans mesure datee dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md.
4. Aucun client reel, logo ou temoignage sans autorisation ecrite.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu.
6. Le titre « Company OS » n'est pas la catégorie canonique : à l'écran, écrire « la suite métier des entreprises de terrain ». Rythme effréné, mais chaque plan reste une capture réelle.

SORTIES
- leopardo_short08_{slug}_{lang}_9x16_v1.mp4 / .srt / .vtt
- version sans musique pour A/B testing ; miniature 1080x1920

AUTO-CONTROLE
- duree = 5,00 s a +/- 0,1 s
- 0 occurrence de « logiciel RH », « SaaS RH », « Business OS »
- texte lisible dans la zone sure ; logo present dans la derniere frame
- QR code teste sur deux telephones
```

## CHECKLIST PRODUCTION

Pour chaque vidéo :

✅ Durée exacte 5 secondes (sauf vidéo 8 : 5s aussi)  
✅ Format 9:16 vertical 1080x1920 minimum  
✅ Sous-titres intégrés (80% regardent sans son)  
✅ Logo Leopardo présent dans dernier frame  
✅ QR Code ou CTA clair  
✅ Cohérence charte graphique (couleurs, polices)  
✅ Export MP4 H.264 haute qualité  
✅ Version sans musique pour A/B testing  

---

## OUTILS RECOMMANDÉS

### Génération Vidéo IA
- **Runway Gen-2** — Qualité cinématographique
- **Pika Labs** — Bon pour animations UI
- **HeyGen** — Si avatars humains nécessaires
- **CapCut** — Montage rapide mobile

### Montage
- **Premiere Pro** — Professionnel
- **Final Cut Pro** — Alternative Mac
- **DaVinci Resolve** — Gratuit et puissant
- **CapCut Desktop** — Rapide pour réseaux sociaux

### Musiques & SFX
- **Epidemic Sound** — Licence commerciale
- **Artlist** — Alternative qualité
- **TikTok Audio Library** — Sons trending gratuits
- **Freesound** — SFX gratuits

---

## ORGANISATION FICHIERS

```
ASSETS_PRODUCTION/VIDEOS/
├── 01_POINTAGE_5S.mp4
├── 02_ABSENCES_5S.mp4
├── 03_AVANCES_5S.mp4
├── 04_TACHES_5S.mp4
├── 05_QR_ONBOARDING_5S.mp4
├── 06_KIOSQUE_5S.mp4
├── 07_PAIE_5S.mp4
├── 08_COMPANY_OS_5S.mp4
├── SOURCES/
│   ├── prompts_complets.md
│   └── rushes_ia/
└── VERSIONS/
    ├── TIKTOK/
    ├── INSTAGRAM/
    ├── YOUTUBE_SHORTS/
    └── FACEBOOK_REELS/
```

---

## STRATÉGIE DE PUBLICATION

### Semaine 1 : Lancement
- Jour 1 : Vidéo 1 (Pointage) + Vidéo 8 (Teaser global)
- Jour 3 : Vidéo 2 (Absences)
- Jour 5 : Vidéo 3 (Avances)

### Semaine 2 : Consolidation
- Jour 2 : Vidéo 4 (Tâches)
- Jour 4 : Vidéo 5 (QR Onboarding)
- Jour 6 : Vidéo 6 (Kiosque)

### Semaine 3 : Conversion
- Jour 1 : Vidéo 7 (Paie)
- Jour 3 : Compilation toutes vidéos (30s)
- Jour 5 : Témoignage client + call-to-action fort

### Hashtags Recommandés
```
#LeopardoHR #CompanyOS #MobileFirst #RH #GestionEntreprise
#PME #Startup #SaaS #Digitalisation #Innovation
#AfriqueBusiness #EuropeBusiness #Turquie #MiddleEast
#Pointage #Paie #GestionEquipe #Productivité
```

---

## MÉTRIQUES DE SUCCÈS

Après 30 jours :

- 👁️ **Vues totales** : Objectif 100K+
- ❤️ **Taux d'engagement** : > 5%
- 💬 **Commentaires** : > 500
- 🔄 **Partages** : > 1000
- 🔗 **Clics QR/Link** : > 2000
- 📲 **Essais démarrés** : > 200

---

## PROCHAINES ÉTAPES

1. ✅ Valider scripts (ce document)
2. 🎬 Générer vidéos avec IA ou agence
3. 🎵 Ajouter musiques trending adaptées
4. 📱 Adapter formats par plateforme
5. 📅 Planifier calendrier publication
6. 📊 Mettre en place tracking analytics
