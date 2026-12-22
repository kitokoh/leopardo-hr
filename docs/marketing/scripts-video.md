# Scripts marketing — leopardo-hr

_38 scripts video, 5 categories. Source de verite : `docs/marketing/scripts-video.json`._

Pour la production vidéo, utiliser les [scripts de montage révisés](SCRIPTS_MONTAGE.md) et leurs [animatiques HTML](ANIMATIQUES_VIDEOS.html) pour les plans, les textes à l’écran et les conditions de tournage.

## Strategie de distribution

**Le cycle entreprise, avec un canal self-serve delimite** — La strategie de reference est le cycle entreprise : un groupe multi-entites de 500 a 5 000 salaries, entree par le DAF, produit d'appel = pilote payant de 12 semaines. Le self-serve (annuaires, essai 14 jours, Product Hunt) est un canal secondaire, qui sert les leads cold et warm arrives par recherche organique.

Piliers : A Cycle entreprise (strategie de reference), B Self-serve (canal secondaire delimite), C International par construction

Source de verite : `strategie-distribution.json` (page `strategie.html`).

## Calendrier de tournage

Ordre de production des videos. Une vague se tourne dans l'ordre de ses etapes ; une vague ne demarre pas avant que la precedente soit montee. Les derives (cuts, formats courts) se tournent pendant le montage de leur film source, avec les memes rushes.

### V1 — Film pilier et derives publicitaires

Poser le message maitre et en extraire les formats payants. Tout le reste en depend.

| # | ID | Titre | Statut |
|---|---|---|---|
| 1 | VID-01 | Le film pilier — la question du douze du mois | Redige |
| 2 | VID-02 | Le cut 30 s — LinkedIn et pre-roll | Redige |
| 3 | VID-03 | Le bumper 15 s — installer le nom | Redige |
| 4 | VID-04 | L'explainer 3 min — repondre aux quatre objections avant l'appel | Redige |

**Pourquoi cet ordre :** Le film de 90 s fixe le vocabulaire, les plans et la musique. Les cuts 30 s et 15 s se montent a partir des memes rushes ; l'explainer 3 min reutilise les captures d'ecran du pilier.

### V2 — Verticales a plus forte demande

Couvrir les packs metier deja les plus demandes, pour alimenter les pages pack du site.

| # | ID | Titre | Statut |
|---|---|---|---|
| 5 | VID-05 | Restaurant — la marge du service, pas le chiffre d'affaires | Redige |
| 6 | VID-06 | Agence de voyage — le dossier qu'on peut rouvrir | Redige |
| 7 | VID-07 | Pharmacie — le lot qu'on peut suivre jusqu'au bout | Redige |
| 8 | VID-08 | Hotellerie — la chambre vendue deux fois | Redige |

**Pourquoi cet ordre :** Restaurant, voyage, pharmacie et hotellerie partagent le meme decor de terrain : un seul plan de tournage couvre quatre films.

### V3 — Verticales restantes

Completer la grille des packs metier, y compris les deux verticales ajoutees en v2.

| # | ID | Titre | Statut |
|---|---|---|---|
| 9 | VID-09 | Sante — la facture qui sait ce que le soin a fait | Redige |
| 10 | VID-10 | Ecole — la note saisie une seule fois | Redige |
| 11 | VID-11 | Station-service — la recette rattachee a la bonne journee | Redige |
| 12 | VID-12 | VTC — le chauffeur designe en une minute | Redige |
| 13 | VID-24 | Farm OS — ce que la parcelle a rapporte | Redige |
| 14 | VID-25 | Trade OS — le cout rendu, pas le prix du devis | Redige |

**Pourquoi cet ordre :** Sante, ecole, station-service et VTC ferment la grille historique. Farm OS et International Trade OS arrivent ici : leurs captures d'ecran demandent un environnement de demonstration dedie (parcellaire, RFQ) qui n'existe pas encore sur le site public.

### V4 — Profils utilisateurs

Parler a la personne, pas au secteur : un film par role.

| # | ID | Titre | Statut |
|---|---|---|---|
| 15 | VID-13 | Employe — trois gestes, aucun appel aux RH | Redige |
| 16 | VID-14 | Manager — la semaine en cours, pas le rapport du vendredi | Redige |
| 17 | VID-15 | RH — le referentiel dont depend la paie | Redige |
| 18 | VID-16 | Comptable — le mois de paie qui commence par une simulation | Redige |

**Pourquoi cet ordre :** Ces films se tournent apres les verticales : ils reutilisent les memes interfaces, mais du point de vue d'un role. Tourner avant obligerait a re-tourner apres les changements d'ecran.

### V5 — Films produit

Expliquer les quatre capacites qui font la difference face a un tableur.

| # | ID | Titre | Statut |
|---|---|---|---|
| 19 | VID-17 | La paie multi-pays — ce que « 21 pays » veut dire exactement | Redige |
| 20 | VID-18 | Le pointage — la preuve de l'heure, pas la declaration | Redige |
| 21 | VID-19 | La comptabilite — les memes donnees que la paie | Redige |
| 22 | VID-20 | Vitrine et assistant — etre trouve, puis repondre sans exposer | Redige |

**Pourquoi cet ordre :** Paie multi-pays, pointage hors-ligne, comptabilite et assistant IA demandent des captures validees par l'equipe produit : a tourner une fois les ecrans figes.

### V6 — Formats courts et social

Alimenter TikTok, Reels, Shorts et LinkedIn avec des formats verticaux.

| # | ID | Titre | Statut |
|---|---|---|---|
| 23 | VID-21 | Le hook 9:16 — trois signes, un seul diagnostic | Redige |
| 24 | VID-22 | Temoignage — avant, declencheur, apres, conseil | Redige |
| 25 | VID-23 | Le pilote en 12 semaines — ce qui se passe, semaine par semaine | Redige |
| 26 | VID-26 | Restaurant 9:16 — le service qui a rapporte quoi | Redige |
| 27 | VID-27 | Pharmacie 9:16 — le lot rappele | Redige |
| 28 | VID-28 | Hotellerie 9:16 — la chambre vendue deux fois | Redige |
| 29 | VID-29 | Ecole 9:16 — la note saisie trois fois | Redige |
| 30 | VID-30 | Station-service 9:16 — la recette de minuit | Redige |
| 31 | VID-31 | Sante 9:16 — la facture en retard sur le soin | Redige |
| 32 | VID-32 | VTC 9:16 — le chauffeur d'a cote | Redige |

**Pourquoi cet ordre :** Les hooks 9:16 se calibrent sur les performances des vagues precedentes. Le temoignage client exige un client d'accord pour etre filme : a planifier en dernier.

### V7 — Verticales complementaires

Couvrir les verticales ajoutees apres la grille initiale : livraison, bibliotheque, flotte & cameras, retail, cagnottes et cabinet comptable.

| # | ID | Titre | Statut |
|---|---|---|---|
| 33 | VID-33 | Livraison — la preuve, pas la promesse | Redige |
| 34 | VID-34 | Bibliotheque — le catalogue qui ne ment pas | Redige |
| 35 | VID-35 | Flotte et cameras — l'echeance et l'acces | Redige |
| 36 | VID-36 | Retail — l'ecart de caisse calcule, pas raconte | Redige |
| 37 | VID-37 | Cagnottes — la collecte verifiable | Redige |
| 38 | VID-38 | Cabinet comptable — la piece, le lettrage, l'export | Redige |

**Pourquoi cet ordre :** Ces six films partagent le meme decor de terrain que les vagues V2/V3 et se tournent apres elles, une fois le vocabulaire visuel stabilise.

## 🎬 Presentation de la solution

Films de marque : presenter Leopardo au grand public, du film pilier de 90 s aux formats publicitaires courts.

### VID-01 — Le film pilier — la question du douze du mois

[Ouvrir l’animatique VID-01](ANIMATIQUES_VIDEOS.html?film=VID-01)

- **Format :** 16:9 · **Duree :** 90 s · **Audience :** DAF puis DSI d'un groupe multi-entites, 500 a 5 000 salaries, 3 entites juridiques minimum sur 2 pays
- **Statut de production :** Redige
- **Objectif :** Faire dire au DAF, en 90 secondes, qu'il n'a pas un probleme de logiciel de paie mais un probleme de consolidation et de preuve des heures. Le film doit aussi disqualifier proprement les comptes qui exigent SOC 2 : c'est un gain de cycle, pas une perte.
- **Hook :** « « Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:09 | Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ? | Plan fixe, lumiere froide : six facades, six fuseaux horaires affiches en surimpression. Puis un bureau de DAF, de dos, devant un ecran de consolidation. | Combien le groupe a-t-il paye ? |
| 0:09-0:22 | Trois paies qui ne se parlent pas. Des heures relevees sur papier, puis retapees. Et une consolidation qui arrive quand le mois est deja clos. | Trois ecrans de paie differents, cote a cote. Un carnet de chantier, une photo de pointage sur un telephone, un tableur qui defile trop vite pour etre lu. | Trois paies. Aucun total. |
| 0:22-0:36 | Leopardo tient la paie de chaque entite dans un seul moteur. Une paie par societe, ses regles, ses conventions. Et un total groupe, le jour ou vous le demandez. | Les trois ecrans se dissolvent en une interface unique. Une ligne de total se construit a droite, sans animation spectaculaire. | Une paie par entite. Un total groupe. |
| 0:36-0:50 | Sur chaque site, l'heure est prouvee : mobile, borne biometrique, ou mode secours au matricule. Si le reseau tombe, la borne continue et resynchronise au retour du lien. | Ouvrier qui badine sur un kiosque. Technicien sur chantier, telephone hors-ligne. Un badge de synchronisation passe au vert, une seule fois. | Chaque heure est prouvee. |
| 0:50-1:04 | Chaque entite a ses roles, ses donnees cloisonnees, ses acces. Chaque action laisse une trace, et le journal d'audit s'exporte pour votre DSI. | Ecran de permissions par entite. Journal d'audit qui se remplit, ligne par ligne, lisible. Schema d'hebergement, sans logo de fournisseur invente. | Cloisonne. Trace. Exportable. |
| 1:04-1:17 | Ce que nous ne promettons pas : ni SOC 2, ni ISO 27001 a ce jour. Nos referentiels de paie sont en statut pilote, et nous le disons avant la revue technique, pas apres. | Carton typographique sobre, sur fond neutre. Aucune image produit. Le texte defile lentement, il doit etre lu. | Ce que nous ne promettons pas. |
| 1:17-1:30 | Douze semaines, une entite, un site. Trois criteres de succes ecrits avant de commencer. La demonstration se fait sur vos donnees, pas sur les notres. | Retour au bureau du DAF, cette fois de face. Un document de trois lignes, signe. Logo, URL, un seul bouton. | Pilote 12 semaines. Une entite. |

**CTA :** Demander le pilote de 12 semaines — leopardo-rh.com/pilote (formulaire : entite, site, effectif, DSI a associer)

**Son :** Percussion organique montante, 100-110 BPM, silence d'une seconde avant le CTA.

**Notes :** Accroche de lancement v2 (2026-11-28) : cible grands comptes, groupe multi-entites. Le trio paie multi-entites / pointage / controle occupe 0:00-1:12 ; la suite metier n'apparait qu'au beat 6, en catalogue. Ne jamais dire « SSO SAML », « SCIM », « certifie » ni « conformite validee » : les referentiels de paie sont en statut pilot et seul OIDC est implemente. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-01 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-01 - "Le film pilier — la question du douze du mois"
- Format 16:9, duree cible 90 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Percussion organique montante, 100-110 BPM, silence d'une seconde avant le CTA. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : DAF puis DSI d'un groupe multi-entites, 500 a 5 000 salaries, 3 entites juridiques minimum sur 2 pays
OBJECTIF : Faire dire au DAF, en 90 secondes, qu'il n'a pas un probleme de logiciel de paie mais un probleme de consolidation et de preuve des heures. Le film doit aussi disqualifier proprement les comptes qui exigent SOC 2 : c'est un gain de cycle, pas une perte.
ACCROCHE (0-3 s, doit tenir sans son) : "« Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:09 | Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ? | Plan fixe, lumiere froide : six facades, six fuseaux horaires affiches en surimpression. Puis un bureau de DAF, de dos, devant un ecran de consolidation. | Combien le groupe a-t-il paye ? |
| 0:09-0:22 | Trois paies qui ne se parlent pas. Des heures relevees sur papier, puis retapees. Et une consolidation qui arrive quand le mois est deja clos. | Trois ecrans de paie differents, cote a cote. Un carnet de chantier, une photo de pointage sur un telephone, un tableur qui defile trop vite pour etre lu. | Trois paies. Aucun total. |
| 0:22-0:36 | Leopardo tient la paie de chaque entite dans un seul moteur. Une paie par societe, ses regles, ses conventions. Et un total groupe, le jour ou vous le demandez. | Les trois ecrans se dissolvent en une interface unique. Une ligne de total se construit a droite, sans animation spectaculaire. | Une paie par entite. Un total groupe. |
| 0:36-0:50 | Sur chaque site, l'heure est prouvee : mobile, borne biometrique, ou mode secours au matricule. Si le reseau tombe, la borne continue et resynchronise au retour du lien. | Ouvrier qui badine sur un kiosque. Technicien sur chantier, telephone hors-ligne. Un badge de synchronisation passe au vert, une seule fois. | Chaque heure est prouvee. |
| 0:50-1:04 | Chaque entite a ses roles, ses donnees cloisonnees, ses acces. Chaque action laisse une trace, et le journal d'audit s'exporte pour votre DSI. | Ecran de permissions par entite. Journal d'audit qui se remplit, ligne par ligne, lisible. Schema d'hebergement, sans logo de fournisseur invente. | Cloisonne. Trace. Exportable. |
| 1:04-1:17 | Ce que nous ne promettons pas : ni SOC 2, ni ISO 27001 a ce jour. Nos referentiels de paie sont en statut pilote, et nous le disons avant la revue technique, pas apres. | Carton typographique sobre, sur fond neutre. Aucune image produit. Le texte defile lentement, il doit etre lu. | Ce que nous ne promettons pas. |
| 1:17-1:30 | Douze semaines, une entite, un site. Trois criteres de succes ecrits avant de commencer. La demonstration se fait sur vos donnees, pas sur les notres. | Retour au bureau du DAF, cette fois de face. Un document de trois lignes, signe. Logo, URL, un seul bouton. | Pilote 12 semaines. Une entite. |

CTA FINAL : Demander le pilote de 12 semaines — leopardo-rh.com/pilote (formulaire : entite, site, effectif, DSI a associer)

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Accroche de lancement v2 (2026-11-28) : cible grands comptes, groupe multi-entites. Le trio paie multi-entites / pointage / controle occupe 0:00-1:12 ; la suite metier n'apparait qu'au beat 6, en catalogue. Ne jamais dire « SSO SAML », « SCIM », « certifie » ni « conformite validee » : les referentiels de paie sont en statut pilot et seul OIDC est implemente. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.

SORTIES ATTENDUES :
- leopardo_vid01_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid01_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 90 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-01 "Le film pilier — la question du douze du mois".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ? »"
Plan prevu : Plan fixe, lumiere froide : six facades, six fuseaux horaires affiches en surimpression. Puis un bureau de DAF, de dos, devant un ecran de consolidation.
Texte a l'ecran : Combien le groupe a-t-il paye ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-01 "Le film pilier — la question du douze du mois".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:09 : Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ?
- 0:09-0:22 : Trois paies qui ne se parlent pas. Des heures relevees sur papier, puis retapees. Et une consolidation qui arrive quand le mois est deja clos.
- 0:22-0:36 : Leopardo tient la paie de chaque entite dans un seul moteur. Une paie par societe, ses regles, ses conventions. Et un total groupe, le jour ou vous le demandez.
- 0:36-0:50 : Sur chaque site, l'heure est prouvee : mobile, borne biometrique, ou mode secours au matricule. Si le reseau tombe, la borne continue et resynchronise au retour du lien.
- 0:50-1:04 : Chaque entite a ses roles, ses donnees cloisonnees, ses acces. Chaque action laisse une trace, et le journal d'audit s'exporte pour votre DSI.
- 1:04-1:17 : Ce que nous ne promettons pas : ni SOC 2, ni ISO 27001 a ce jour. Nos referentiels de paie sont en statut pilote, et nous le disons avant la revue technique, pas apres.
- 1:17-1:30 : Douze semaines, une entite, un site. Trois criteres de succes ecrits avant de commencer. La demonstration se fait sur vos donnees, pas sur les notres.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-01.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:09 : Plan fixe, lumiere froide : six facades, six fuseaux horaires affiches en surimpression. Puis un bureau de DAF, de dos, devant un ecran de consolidation.
- 0:09-0:22 : Trois ecrans de paie differents, cote a cote. Un carnet de chantier, une photo de pointage sur un telephone, un tableur qui defile trop vite pour etre lu.
- 0:22-0:36 : Les trois ecrans se dissolvent en une interface unique. Une ligne de total se construit a droite, sans animation spectaculaire.
- 0:36-0:50 : Ouvrier qui badine sur un kiosque. Technicien sur chantier, telephone hors-ligne. Un badge de synchronisation passe au vert, une seule fois.
- 0:50-1:04 : Ecran de permissions par entite. Journal d'audit qui se remplit, ligne par ligne, lisible. Schema d'hebergement, sans logo de fournisseur invente.
- 1:04-1:17 : Carton typographique sobre, sur fond neutre. Aucune image produit. Le texte defile lentement, il doit etre lu.
- 1:17-1:30 : Retour au bureau du DAF, cette fois de face. Un document de trois lignes, signe. Logo, URL, un seul bouton.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-01.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:09 : Combien le groupe a-t-il paye ?
- 0:09-0:22 : Trois paies. Aucun total.
- 0:22-0:36 : Une paie par entite. Un total groupe.
- 0:36-0:50 : Chaque heure est prouvee.
- 0:50-1:04 : Cloisonne. Trace. Exportable.
- 1:04-1:17 : Ce que nous ne promettons pas.
- 1:17-1:30 : Pilote 12 semaines. Une entite.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-01 "Le film pilier — la question du douze du mois".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:09 : Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ?
- 0:09-0:22 : Trois paies qui ne se parlent pas. Des heures relevees sur papier, puis retapees. Et une consolidation qui arrive quand le mois est deja clos.
- 0:22-0:36 : Leopardo tient la paie de chaque entite dans un seul moteur. Une paie par societe, ses regles, ses conventions. Et un total groupe, le jour ou vous le demandez.
- 0:36-0:50 : Sur chaque site, l'heure est prouvee : mobile, borne biometrique, ou mode secours au matricule. Si le reseau tombe, la borne continue et resynchronise au retour du lien.
- 0:50-1:04 : Chaque entite a ses roles, ses donnees cloisonnees, ses acces. Chaque action laisse une trace, et le journal d'audit s'exporte pour votre DSI.
- 1:04-1:17 : Ce que nous ne promettons pas : ni SOC 2, ni ISO 27001 a ce jour. Nos referentiels de paie sont en statut pilote, et nous le disons avant la revue technique, pas apres.
- 1:17-1:30 : Douze semaines, une entite, un site. Trois criteres de succes ecrits avant de commencer. La demonstration se fait sur vos donnees, pas sur les notres.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-01 "Le film pilier — la question du douze du mois".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Six societes. Trois pays. Et une question que personne ne tranche avant le douze du mois : combien le groupe a-t-il reellement paye ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-01 "Le film pilier — la question du douze du mois" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote de 12 semaines — leopardo-rh.com/pilote (formulaire : entite, site, effectif, DSI a associer)
Sortie : leopardo_vid01_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-02 — Le cut 30 s — LinkedIn et pre-roll

[Ouvrir l’animatique VID-02](ANIMATIQUES_VIDEOS.html?film=VID-02)

- **Format :** 16:9 · **Duree :** 30 s · **Audience :** DAF et DSI de groupes, LinkedIn video, pre-roll cible
- **Statut de production :** Redige
- **Objectif :** Un seul message, un seul CTA, monte dans VID-01. Le cut doit fonctionner sans son : le texte a l'ecran doit suffire.
- **Hook :** « « Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze. | Reprise du plan fixe de VID-01, recadre plus serre. Texte a l'ecran des la premiere image. | Le total ? Personne ne l'a. |
| 0:06-0:16 | Leopardo reunit la paie de toutes vos entites et les heures de chaque site dans un seul moteur. | Le plan de dissolution des trois ecrans, raccourci. Une seule ligne de total. | Une paie. Toutes vos entites. |
| 0:16-0:24 | Roles par entite, journal d'audit exportable, hebergement chez vous ou chez nous. | Permissions par entite, puis journal d'audit. Deux plans, pas trois. | Cloisonne. Trace. |
| 0:24-0:30 | Douze semaines, une entite, trois criteres ecrits. La demo se fait sur vos donnees. | Le document de trois lignes, puis le bouton. Fin seche, pas de fondu. | Pilote 12 semaines |

**CTA :** Bouton unique : Demander le pilote — leopardo-rh.com/pilote

**Son :** Meme theme que VID-01, coupe a 30 s, impact sur le CTA.

**Notes :** Ne pas reecrire de voix off differente : reutiliser les prises de VID-01 pour garantir la coherence de marque. Aucune promesse de delai de mise en route : un groupe ne se deploie pas en trente minutes.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-02 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-02 - "Le cut 30 s — LinkedIn et pre-roll"
- Format 16:9, duree cible 30 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Meme theme que VID-01, coupe a 30 s, impact sur le CTA. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : DAF et DSI de groupes, LinkedIn video, pre-roll cible
OBJECTIF : Un seul message, un seul CTA, monte dans VID-01. Le cut doit fonctionner sans son : le texte a l'ecran doit suffire.
ACCROCHE (0-3 s, doit tenir sans son) : "« Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze. | Reprise du plan fixe de VID-01, recadre plus serre. Texte a l'ecran des la premiere image. | Le total ? Personne ne l'a. |
| 0:06-0:16 | Leopardo reunit la paie de toutes vos entites et les heures de chaque site dans un seul moteur. | Le plan de dissolution des trois ecrans, raccourci. Une seule ligne de total. | Une paie. Toutes vos entites. |
| 0:16-0:24 | Roles par entite, journal d'audit exportable, hebergement chez vous ou chez nous. | Permissions par entite, puis journal d'audit. Deux plans, pas trois. | Cloisonne. Trace. |
| 0:24-0:30 | Douze semaines, une entite, trois criteres ecrits. La demo se fait sur vos donnees. | Le document de trois lignes, puis le bouton. Fin seche, pas de fondu. | Pilote 12 semaines |

CTA FINAL : Bouton unique : Demander le pilote — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne pas reecrire de voix off differente : reutiliser les prises de VID-01 pour garantir la coherence de marque. Aucune promesse de delai de mise en route : un groupe ne se deploie pas en trente minutes.

SORTIES ATTENDUES :
- leopardo_vid02_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid02_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 30 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-02 "Le cut 30 s — LinkedIn et pre-roll".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze. »"
Plan prevu : Reprise du plan fixe de VID-01, recadre plus serre. Texte a l'ecran des la premiere image.
Texte a l'ecran : Le total ? Personne ne l'a.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-02 "Le cut 30 s — LinkedIn et pre-roll".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:06 : Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze.
- 0:06-0:16 : Leopardo reunit la paie de toutes vos entites et les heures de chaque site dans un seul moteur.
- 0:16-0:24 : Roles par entite, journal d'audit exportable, hebergement chez vous ou chez nous.
- 0:24-0:30 : Douze semaines, une entite, trois criteres ecrits. La demo se fait sur vos donnees.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-02.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:06 : Reprise du plan fixe de VID-01, recadre plus serre. Texte a l'ecran des la premiere image.
- 0:06-0:16 : Le plan de dissolution des trois ecrans, raccourci. Une seule ligne de total.
- 0:16-0:24 : Permissions par entite, puis journal d'audit. Deux plans, pas trois.
- 0:24-0:30 : Le document de trois lignes, puis le bouton. Fin seche, pas de fondu.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-02.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:06 : Le total ? Personne ne l'a.
- 0:06-0:16 : Une paie. Toutes vos entites.
- 0:16-0:24 : Cloisonne. Trace.
- 0:24-0:30 : Pilote 12 semaines
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-02 "Le cut 30 s — LinkedIn et pre-roll".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:06 : Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze.
- 0:06-0:16 : Leopardo reunit la paie de toutes vos entites et les heures de chaque site dans un seul moteur.
- 0:16-0:24 : Roles par entite, journal d'audit exportable, hebergement chez vous ou chez nous.
- 0:24-0:30 : Douze semaines, une entite, trois criteres ecrits. La demo se fait sur vos donnees.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-02 "Le cut 30 s — LinkedIn et pre-roll".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Six societes, trois pays. Le total de la masse salariale, personne ne l'a avant le douze. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-02 "Le cut 30 s — LinkedIn et pre-roll" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Bouton unique : Demander le pilote — leopardo-rh.com/pilote
Sortie : leopardo_vid02_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-03 — Le bumper 15 s — installer le nom

[Ouvrir l’animatique VID-03](ANIMATIQUES_VIDEOS.html?film=VID-03)

- **Format :** 16:9 · **Duree :** 15 s · **Audience :** Pre-roll non skippable, display video
- **Statut de production :** Redige
- **Objectif :** Un seul mot retenu : le nom. Aucune explication produit, aucun CTA. Le bumper ne convertit pas, il rend le film 30 s reconnaissable.
- **Hook :** « « Combien de systemes pour payer six societes ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Combien de systemes pour payer six societes ? | Six ecrans empiles, en leger decalage. Un seul point de focus. | Combien de systemes ? |
| 0:05-0:10 | Un seul. Et un total groupe. | Les six ecrans s'alignent en un. Le total apparait, sans animation. | Un seul. |
| 0:10-0:15 | Leopardo. La paie de toutes vos entites, dans un moteur. | Carton marque. Fond plein, pas de degrade. | Leopardo |

**CTA :** Aucun bouton. Le bumper installe le nom ; la conversion se fait sur le film 30 s.

**Son :** Deux notes, un impact, silence.

**Notes :** Format non skippable : la marque doit apparaitre avant la seconde 10, sinon le budget est perdu.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-03 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-03 - "Le bumper 15 s — installer le nom"
- Format 16:9, duree cible 15 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Deux notes, un impact, silence. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Pre-roll non skippable, display video
OBJECTIF : Un seul mot retenu : le nom. Aucune explication produit, aucun CTA. Le bumper ne convertit pas, il rend le film 30 s reconnaissable.
ACCROCHE (0-3 s, doit tenir sans son) : "« Combien de systemes pour payer six societes ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Combien de systemes pour payer six societes ? | Six ecrans empiles, en leger decalage. Un seul point de focus. | Combien de systemes ? |
| 0:05-0:10 | Un seul. Et un total groupe. | Les six ecrans s'alignent en un. Le total apparait, sans animation. | Un seul. |
| 0:10-0:15 | Leopardo. La paie de toutes vos entites, dans un moteur. | Carton marque. Fond plein, pas de degrade. | Leopardo |

CTA FINAL : Aucun bouton. Le bumper installe le nom ; la conversion se fait sur le film 30 s.

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format non skippable : la marque doit apparaitre avant la seconde 10, sinon le budget est perdu.

SORTIES ATTENDUES :
- leopardo_vid03_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid03_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 15 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-03 "Le bumper 15 s — installer le nom".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Combien de systemes pour payer six societes ? »"
Plan prevu : Six ecrans empiles, en leger decalage. Un seul point de focus.
Texte a l'ecran : Combien de systemes ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-03 "Le bumper 15 s — installer le nom".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : Combien de systemes pour payer six societes ?
- 0:05-0:10 : Un seul. Et un total groupe.
- 0:10-0:15 : Leopardo. La paie de toutes vos entites, dans un moteur.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-03.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Six ecrans empiles, en leger decalage. Un seul point de focus.
- 0:05-0:10 : Les six ecrans s'alignent en un. Le total apparait, sans animation.
- 0:10-0:15 : Carton marque. Fond plein, pas de degrade.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-03.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : Combien de systemes ?
- 0:05-0:10 : Un seul.
- 0:10-0:15 : Leopardo
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-03 "Le bumper 15 s — installer le nom".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : Combien de systemes pour payer six societes ?
- 0:05-0:10 : Un seul. Et un total groupe.
- 0:10-0:15 : Leopardo. La paie de toutes vos entites, dans un moteur.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-03 "Le bumper 15 s — installer le nom".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Combien de systemes pour payer six societes ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-03 "Le bumper 15 s — installer le nom" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Aucun bouton. Le bumper installe le nom ; la conversion se fait sur le film 30 s.
Sortie : leopardo_vid03_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-04 — L'explainer 3 min — repondre aux quatre objections avant l'appel

[Ouvrir l’animatique VID-04](ANIMATIQUES_VIDEOS.html?film=VID-04)

- **Format :** 16:9 · **Duree :** 3 min · **Audience :** DAF et DSI en evaluation, envoye apres le premier echange, page produit
- **Statut de production :** Redige
- **Objectif :** Le film qui remplace le deuxieme rendez-vous. Il doit traiter quatre objections dans l'ordre ou elles arrivent : la ressaisie, la migration, la securite, le perimetre. Format capture d'ecran commentee, aucune voix d'acteur.
- **Hook :** « « Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:14 | Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information : une fois sur le site, une fois en paie, une fois en comptabilite. | Trois captures cote a cote : une feuille de presence, un tableur de variables, une ecriture. Le meme nom de salarie surligne dans les trois. | Trois fois la meme information. |
| 0:14-0:50 | Premier temps, le referentiel. Un salarie, un contrat, un dossier, ses documents. Saisi une fois, et une seule. Le pointage, les absences, la paie et la comptabilite lisent la meme source. Quand un contrat change, quand un salarie part, quand une entite s'ajoute, tout le reste suit — sans export, sans recopie, sans tableur de liaison. C'est ce qui fait qu'un referentiel faux ne peut plus produire une paie fausse en silence. | Capture du dossier employe, puis navigation vers le contrat, puis vers le bulletin. Aucun montage : on suit le clic. | Une source. Quatre lectures. |
| 0:50-1:30 | Deuxieme temps, le terrain. L'heure remonte du mobile, de la borne biometrique, ou du mode secours au matricule. En coupure reseau, la borne continue de pointer et resynchronise au retour du lien. Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation — c'est la difference entre une heure prouvee et une heure declaree. Et c'est cette difference qui tient devant un inspecteur du travail, ou devant un juge. | Kiosque en fonctionnement, puis telephone en mode avion qui pointe, puis retour du reseau et passage au vert. Chronometre a l'ecran sur l'horodatage. | L'heure d'origine, pas celle du retour. |
| 1:30-2:10 | Troisieme temps, la paie. Les regles du pays s'appliquent, les variables de pointage et de conges remontent, le run se calcule, se valide, se verrouille. Le bulletin sort en PDF et reste archive. Et quand une regle locale n'est pas encore validee par un conseil du pays, le produit le dit — le referentiel est en statut pilote, et l'ecran l'affiche. | Simulation de paie, puis validation, puis cadenas. Un encart d'avertissement visible a l'ecran, non masque au montage. | Calculee. Validee. Verrouillee. |
| 2:10-2:40 | Quatrieme temps, l'ouverture. Une API documentee, des webhooks, et des packs metier activables selon votre secteur. Vos outils existants ne sont pas remplaces par la force : ils sont branches, ou ils restent. C'est ce qui permet d'entrer par la paie sans toucher au reste, puis d'etendre quand le pilote a tenu. | Console API, une requete qui repond, un webhook qui part. Pas de schema d'architecture abstrait. | Branche, pas remplace. |
| 2:40-3:00 | Isolation par tenant, roles par entite, journal d'audit. Vos donnees restent les votres, en cloud ou auto-hebergees. La revue technique se fait avec votre DSI, dossier de securite en main — y compris sur ce qui n'est pas encore livre. | Ecran de roles, journal d'audit, choix d'hebergement. Fin sur le document de securite, pas sur un logo. | La revue technique, avec le dossier. |

**CTA :** Telecharger le dossier de securite (sections 1 a 3 redigees, ecarts dates) — leopardo-rh.com/securite

**Son :** Nappe discrete, aucun rythme fort : la voix porte.

**Notes :** Script le plus regarde en evaluation : chaque affirmation doit etre verifiable dans le depot. Ne pas promettre de fonctionnalite non livree.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-04 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-04 - "L'explainer 3 min — repondre aux quatre objections avant l'appel"
- Format 16:9, duree cible 3 min, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Nappe discrete, aucun rythme fort : la voix porte. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : DAF et DSI en evaluation, envoye apres le premier echange, page produit
OBJECTIF : Le film qui remplace le deuxieme rendez-vous. Il doit traiter quatre objections dans l'ordre ou elles arrivent : la ressaisie, la migration, la securite, le perimetre. Format capture d'ecran commentee, aucune voix d'acteur.
ACCROCHE (0-3 s, doit tenir sans son) : "« Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:14 | Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information : une fois sur le site, une fois en paie, une fois en comptabilite. | Trois captures cote a cote : une feuille de presence, un tableur de variables, une ecriture. Le meme nom de salarie surligne dans les trois. | Trois fois la meme information. |
| 0:14-0:50 | Premier temps, le referentiel. Un salarie, un contrat, un dossier, ses documents. Saisi une fois, et une seule. Le pointage, les absences, la paie et la comptabilite lisent la meme source. Quand un contrat change, quand un salarie part, quand une entite s'ajoute, tout le reste suit — sans export, sans recopie, sans tableur de liaison. C'est ce qui fait qu'un referentiel faux ne peut plus produire une paie fausse en silence. | Capture du dossier employe, puis navigation vers le contrat, puis vers le bulletin. Aucun montage : on suit le clic. | Une source. Quatre lectures. |
| 0:50-1:30 | Deuxieme temps, le terrain. L'heure remonte du mobile, de la borne biometrique, ou du mode secours au matricule. En coupure reseau, la borne continue de pointer et resynchronise au retour du lien. Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation — c'est la difference entre une heure prouvee et une heure declaree. Et c'est cette difference qui tient devant un inspecteur du travail, ou devant un juge. | Kiosque en fonctionnement, puis telephone en mode avion qui pointe, puis retour du reseau et passage au vert. Chronometre a l'ecran sur l'horodatage. | L'heure d'origine, pas celle du retour. |
| 1:30-2:10 | Troisieme temps, la paie. Les regles du pays s'appliquent, les variables de pointage et de conges remontent, le run se calcule, se valide, se verrouille. Le bulletin sort en PDF et reste archive. Et quand une regle locale n'est pas encore validee par un conseil du pays, le produit le dit — le referentiel est en statut pilote, et l'ecran l'affiche. | Simulation de paie, puis validation, puis cadenas. Un encart d'avertissement visible a l'ecran, non masque au montage. | Calculee. Validee. Verrouillee. |
| 2:10-2:40 | Quatrieme temps, l'ouverture. Une API documentee, des webhooks, et des packs metier activables selon votre secteur. Vos outils existants ne sont pas remplaces par la force : ils sont branches, ou ils restent. C'est ce qui permet d'entrer par la paie sans toucher au reste, puis d'etendre quand le pilote a tenu. | Console API, une requete qui repond, un webhook qui part. Pas de schema d'architecture abstrait. | Branche, pas remplace. |
| 2:40-3:00 | Isolation par tenant, roles par entite, journal d'audit. Vos donnees restent les votres, en cloud ou auto-hebergees. La revue technique se fait avec votre DSI, dossier de securite en main — y compris sur ce qui n'est pas encore livre. | Ecran de roles, journal d'audit, choix d'hebergement. Fin sur le document de securite, pas sur un logo. | La revue technique, avec le dossier. |

CTA FINAL : Telecharger le dossier de securite (sections 1 a 3 redigees, ecarts dates) — leopardo-rh.com/securite

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Script le plus regarde en evaluation : chaque affirmation doit etre verifiable dans le depot. Ne pas promettre de fonctionnalite non livree.

SORTIES ATTENDUES :
- leopardo_vid04_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid04_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 3 min a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-04 "L'explainer 3 min — repondre aux quatre objections avant l'appel".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information. »"
Plan prevu : Trois captures cote a cote : une feuille de presence, un tableur de variables, une ecriture. Le meme nom de salarie surligne dans les trois.
Texte a l'ecran : Trois fois la meme information.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-04 "L'explainer 3 min — repondre aux quatre objections avant l'appel".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:14 : Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information : une fois sur le site, une fois en paie, une fois en comptabilite.
- 0:14-0:50 : Premier temps, le referentiel. Un salarie, un contrat, un dossier, ses documents. Saisi une fois, et une seule. Le pointage, les absences, la paie et la comptabilite lisent la meme source. Quand un contrat change, quand un salarie part, quand une entite s'ajoute, tout le reste suit — sans export, sans recopie, sans tableur de liaison. C'est ce qui fait qu'un referentiel faux ne peut plus produire une paie fausse en silence.
- 0:50-1:30 : Deuxieme temps, le terrain. L'heure remonte du mobile, de la borne biometrique, ou du mode secours au matricule. En coupure reseau, la borne continue de pointer et resynchronise au retour du lien. Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation — c'est la difference entre une heure prouvee et une heure declaree. Et c'est cette difference qui tient devant un inspecteur du travail, ou devant un juge.
- 1:30-2:10 : Troisieme temps, la paie. Les regles du pays s'appliquent, les variables de pointage et de conges remontent, le run se calcule, se valide, se verrouille. Le bulletin sort en PDF et reste archive. Et quand une regle locale n'est pas encore validee par un conseil du pays, le produit le dit — le referentiel est en statut pilote, et l'ecran l'affiche.
- 2:10-2:40 : Quatrieme temps, l'ouverture. Une API documentee, des webhooks, et des packs metier activables selon votre secteur. Vos outils existants ne sont pas remplaces par la force : ils sont branches, ou ils restent. C'est ce qui permet d'entrer par la paie sans toucher au reste, puis d'etendre quand le pilote a tenu.
- 2:40-3:00 : Isolation par tenant, roles par entite, journal d'audit. Vos donnees restent les votres, en cloud ou auto-hebergees. La revue technique se fait avec votre DSI, dossier de securite en main — y compris sur ce qui n'est pas encore livre.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-04.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:14 : Trois captures cote a cote : une feuille de presence, un tableur de variables, une ecriture. Le meme nom de salarie surligne dans les trois.
- 0:14-0:50 : Capture du dossier employe, puis navigation vers le contrat, puis vers le bulletin. Aucun montage : on suit le clic.
- 0:50-1:30 : Kiosque en fonctionnement, puis telephone en mode avion qui pointe, puis retour du reseau et passage au vert. Chronometre a l'ecran sur l'horodatage.
- 1:30-2:10 : Simulation de paie, puis validation, puis cadenas. Un encart d'avertissement visible a l'ecran, non masque au montage.
- 2:10-2:40 : Console API, une requete qui repond, un webhook qui part. Pas de schema d'architecture abstrait.
- 2:40-3:00 : Ecran de roles, journal d'audit, choix d'hebergement. Fin sur le document de securite, pas sur un logo.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-04.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:14 : Trois fois la meme information.
- 0:14-0:50 : Une source. Quatre lectures.
- 0:50-1:30 : L'heure d'origine, pas celle du retour.
- 1:30-2:10 : Calculee. Validee. Verrouillee.
- 2:10-2:40 : Branche, pas remplace.
- 2:40-3:00 : La revue technique, avec le dossier.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-04 "L'explainer 3 min — repondre aux quatre objections avant l'appel".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:14 : Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information : une fois sur le site, une fois en paie, une fois en comptabilite.
- 0:14-0:50 : Premier temps, le referentiel. Un salarie, un contrat, un dossier, ses documents. Saisi une fois, et une seule. Le pointage, les absences, la paie et la comptabilite lisent la meme source. Quand un contrat change, quand un salarie part, quand une entite s'ajoute, tout le reste suit — sans export, sans recopie, sans tableur de liaison. C'est ce qui fait qu'un referentiel faux ne peut plus produire une paie fausse en silence.
- 0:50-1:30 : Deuxieme temps, le terrain. L'heure remonte du mobile, de la borne biometrique, ou du mode secours au matricule. En coupure reseau, la borne continue de pointer et resynchronise au retour du lien. Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation — c'est la difference entre une heure prouvee et une heure declaree. Et c'est cette difference qui tient devant un inspecteur du travail, ou devant un juge.
- 1:30-2:10 : Troisieme temps, la paie. Les regles du pays s'appliquent, les variables de pointage et de conges remontent, le run se calcule, se valide, se verrouille. Le bulletin sort en PDF et reste archive. Et quand une regle locale n'est pas encore validee par un conseil du pays, le produit le dit — le referentiel est en statut pilote, et l'ecran l'affiche.
- 2:10-2:40 : Quatrieme temps, l'ouverture. Une API documentee, des webhooks, et des packs metier activables selon votre secteur. Vos outils existants ne sont pas remplaces par la force : ils sont branches, ou ils restent. C'est ce qui permet d'entrer par la paie sans toucher au reste, puis d'etendre quand le pilote a tenu.
- 2:40-3:00 : Isolation par tenant, roles par entite, journal d'audit. Vos donnees restent les votres, en cloud ou auto-hebergees. La revue technique se fait avec votre DSI, dossier de securite en main — y compris sur ce qui n'est pas encore livre.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-04 "L'explainer 3 min — repondre aux quatre objections avant l'appel".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Vous n'avez pas besoin d'un enieme logiciel. Vous avez besoin d'arreter de saisir trois fois la meme information. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-04 "L'explainer 3 min — repondre aux quatre objections avant l'appel" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Telecharger le dossier de securite (sections 1 a 3 redigees, ecarts dates) — leopardo-rh.com/securite
Sortie : leopardo_vid04_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

## 🏭 Verticales

Un film par pack metier activable : restaurant, agence de voyage, pharmacie, hotellerie, sante, ecole, station-service, VTC.

### VID-05 — Restaurant — la marge du service, pas le chiffre d'affaires

[Ouvrir l’animatique VID-05](ANIMATIQUES_VIDEOS.html?film=VID-05)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Restaurateurs et gerants de plusieurs etablissements — verticale retenue comme critere de selection de compte
- **Statut de production :** Redige
- **Objectif :** Un film de verticale doit tenir une promesse metier verifiable, pas enumerer un pack. Ici : la marge par service, calculee sur des donnees de salle.
- **Hook :** « « A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge. | Salle vide, chaises retournees, une caisse qui affiche un total. Un gerant assis, qui regarde un chiffre. | Le CA, oui. La marge, non. |
| 0:08-0:22 | Le pack Restaurant prend la commande en salle, l'envoie en cuisine et encaisse sur la meme caisse. Un seul geste, trois consequences. | Prise de commande sur tablette, bon qui sort en cuisine, ticket imprime. Trois plans, un seul geste continu. | Un geste. Trois consequences. |
| 0:22-0:36 | Le stock se decremente a chaque plat, et le cout matiere se calcule plat par plat. Vous voyez enfin quel plat vous rapporte, et lequel vous coute. | Fiche plat avec cout matiere, puis un classement de plats par marge. Pas de camembert. | Quel plat rapporte. Lequel coute. |
| 0:36-0:48 | Reservations, livraison et fidelite sont dans le meme back-office que votre paie et vos equipes. Le service du soir et la paie du mois parlent enfin la meme langue. | Back-office unique, onglets visibles. Puis passage a l'ecran equipe. | La salle et la paie. Un seul back-office. |
| 0:48-1:00 | Le pack Restaurant est offert : vous payez la plateforme, pas le secteur. Et il s'active sur un etablissement avant de s'etendre aux autres. | Un etablissement active, puis deux, puis trois. Progression lente et lisible. | Un etablissement d'abord. |

**CTA :** Demander le pilote sur un etablissement — leopardo-rh.com/pilote

**Son :** Groove leger, ambiance service, 115 BPM.

**Notes :** Ne pas montrer de chiffres de marge inventes : afficher des libelles, pas des valeurs. Le pack est decrit dans api/config/feature-flags.php (restaurantmanager).

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-05 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-05 - "Restaurant — la marge du service, pas le chiffre d'affaires"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Groove leger, ambiance service, 115 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Restaurateurs et gerants de plusieurs etablissements — verticale retenue comme critere de selection de compte
OBJECTIF : Un film de verticale doit tenir une promesse metier verifiable, pas enumerer un pack. Ici : la marge par service, calculee sur des donnees de salle.
ACCROCHE (0-3 s, doit tenir sans son) : "« A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge. | Salle vide, chaises retournees, une caisse qui affiche un total. Un gerant assis, qui regarde un chiffre. | Le CA, oui. La marge, non. |
| 0:08-0:22 | Le pack Restaurant prend la commande en salle, l'envoie en cuisine et encaisse sur la meme caisse. Un seul geste, trois consequences. | Prise de commande sur tablette, bon qui sort en cuisine, ticket imprime. Trois plans, un seul geste continu. | Un geste. Trois consequences. |
| 0:22-0:36 | Le stock se decremente a chaque plat, et le cout matiere se calcule plat par plat. Vous voyez enfin quel plat vous rapporte, et lequel vous coute. | Fiche plat avec cout matiere, puis un classement de plats par marge. Pas de camembert. | Quel plat rapporte. Lequel coute. |
| 0:36-0:48 | Reservations, livraison et fidelite sont dans le meme back-office que votre paie et vos equipes. Le service du soir et la paie du mois parlent enfin la meme langue. | Back-office unique, onglets visibles. Puis passage a l'ecran equipe. | La salle et la paie. Un seul back-office. |
| 0:48-1:00 | Le pack Restaurant est offert : vous payez la plateforme, pas le secteur. Et il s'active sur un etablissement avant de s'etendre aux autres. | Un etablissement active, puis deux, puis trois. Progression lente et lisible. | Un etablissement d'abord. |

CTA FINAL : Demander le pilote sur un etablissement — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne pas montrer de chiffres de marge inventes : afficher des libelles, pas des valeurs. Le pack est decrit dans api/config/feature-flags.php (restaurantmanager).

SORTIES ATTENDUES :
- leopardo_vid05_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid05_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-05 "Restaurant — la marge du service, pas le chiffre d'affaires".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge. »"
Plan prevu : Salle vide, chaises retournees, une caisse qui affiche un total. Un gerant assis, qui regarde un chiffre.
Texte a l'ecran : Le CA, oui. La marge, non.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-05 "Restaurant — la marge du service, pas le chiffre d'affaires".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge.
- 0:08-0:22 : Le pack Restaurant prend la commande en salle, l'envoie en cuisine et encaisse sur la meme caisse. Un seul geste, trois consequences.
- 0:22-0:36 : Le stock se decremente a chaque plat, et le cout matiere se calcule plat par plat. Vous voyez enfin quel plat vous rapporte, et lequel vous coute.
- 0:36-0:48 : Reservations, livraison et fidelite sont dans le meme back-office que votre paie et vos equipes. Le service du soir et la paie du mois parlent enfin la meme langue.
- 0:48-1:00 : Le pack Restaurant est offert : vous payez la plateforme, pas le secteur. Et il s'active sur un etablissement avant de s'etendre aux autres.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-05.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Salle vide, chaises retournees, une caisse qui affiche un total. Un gerant assis, qui regarde un chiffre.
- 0:08-0:22 : Prise de commande sur tablette, bon qui sort en cuisine, ticket imprime. Trois plans, un seul geste continu.
- 0:22-0:36 : Fiche plat avec cout matiere, puis un classement de plats par marge. Pas de camembert.
- 0:36-0:48 : Back-office unique, onglets visibles. Puis passage a l'ecran equipe.
- 0:48-1:00 : Un etablissement active, puis deux, puis trois. Progression lente et lisible.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-05.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Le CA, oui. La marge, non.
- 0:08-0:22 : Un geste. Trois consequences.
- 0:22-0:36 : Quel plat rapporte. Lequel coute.
- 0:36-0:48 : La salle et la paie. Un seul back-office.
- 0:48-1:00 : Un etablissement d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-05 "Restaurant — la marge du service, pas le chiffre d'affaires".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge.
- 0:08-0:22 : Le pack Restaurant prend la commande en salle, l'envoie en cuisine et encaisse sur la meme caisse. Un seul geste, trois consequences.
- 0:22-0:36 : Le stock se decremente a chaque plat, et le cout matiere se calcule plat par plat. Vous voyez enfin quel plat vous rapporte, et lequel vous coute.
- 0:36-0:48 : Reservations, livraison et fidelite sont dans le meme back-office que votre paie et vos equipes. Le service du soir et la paie du mois parlent enfin la meme langue.
- 0:48-1:00 : Le pack Restaurant est offert : vous payez la plateforme, pas le secteur. Et il s'active sur un etablissement avant de s'etendre aux autres.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-05 "Restaurant — la marge du service, pas le chiffre d'affaires".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« A vingt-trois heures, vous connaissez votre chiffre d'affaires. Pas votre marge. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-05 "Restaurant — la marge du service, pas le chiffre d'affaires" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un etablissement — leopardo-rh.com/pilote
Sortie : leopardo_vid05_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-06 — Agence de voyage — le dossier qu'on peut rouvrir

[Ouvrir l’animatique VID-06](ANIMATIQUES_VIDEOS.html?film=VID-06)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Agences de voyage, tour-operateurs
- **Statut de production :** Redige
- **Objectif :** Montrer le pack Agence de voyage : boutique publique, trajets, reservations, suivi, check-in, annulation.
- **Hook :** « « Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ? | Agence en fin de journee. Un agent cherche dans son telephone, un autre ouvre un cahier. Le client attend au comptoir. | Dix secondes. Sans appeler personne. |
| 0:08-0:22 | Chez la plupart des agences, le dossier vit en trois endroits : une conversation WhatsApp, un cahier de reservations, et un PDF envoye par le partenaire. Aucun des trois ne fait foi. | Trois sources cote a cote : fil WhatsApp qui defile, cahier annote, PDF de partenaire ouvert. Aucune ne porte le meme prix. | Trois endroits. Aucune reference. |
| 0:22-0:36 | Le pack Agence de voyage publie votre boutique : trajets, prix, disponibilites. Une reservation cree un dossier unique — client, passagers, paiement, documents — et ce dossier reste la reference. | Boutique publique sur un telephone, puis le dossier qui se remplit d'un seul geste. Les quatre blocs apparaissent dans le meme ecran. | Un dossier. Une reference. |
| 0:36-0:48 | Le suivi et le check-in se font sur ce meme dossier. Une annulation laisse une trace datee, pas un trou dans la caisse. | Ecran de suivi, puis check-in valide. Une annulation s'affiche avec sa date et son auteur. | L'annulation laisse une trace. |
| 0:48-1:00 | Vos equipes, leur paie et votre comptabilite sont deja dans Leopardo. Le pack s'active sur une agence avant de s'etendre aux autres. | Passage du dossier a l'ecran equipe, puis a la paie. Deux agences s'allument, puis trois. | Une agence d'abord. |

**CTA :** Demander le pilote sur une agence — leopardo-rh.com/pilote

**Son :** Cordes legeres, sentiment de depart.

**Notes :** Le guide d'integration partenaires existe dans docs/travel/PARTNER_INTEGRATION_GUIDE.md : le citer en description, pas a l'ecran.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-06 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-06 - "Agence de voyage — le dossier qu'on peut rouvrir"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Cordes legeres, sentiment de depart. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Agences de voyage, tour-operateurs
OBJECTIF : Montrer le pack Agence de voyage : boutique publique, trajets, reservations, suivi, check-in, annulation.
ACCROCHE (0-3 s, doit tenir sans son) : "« Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ? | Agence en fin de journee. Un agent cherche dans son telephone, un autre ouvre un cahier. Le client attend au comptoir. | Dix secondes. Sans appeler personne. |
| 0:08-0:22 | Chez la plupart des agences, le dossier vit en trois endroits : une conversation WhatsApp, un cahier de reservations, et un PDF envoye par le partenaire. Aucun des trois ne fait foi. | Trois sources cote a cote : fil WhatsApp qui defile, cahier annote, PDF de partenaire ouvert. Aucune ne porte le meme prix. | Trois endroits. Aucune reference. |
| 0:22-0:36 | Le pack Agence de voyage publie votre boutique : trajets, prix, disponibilites. Une reservation cree un dossier unique — client, passagers, paiement, documents — et ce dossier reste la reference. | Boutique publique sur un telephone, puis le dossier qui se remplit d'un seul geste. Les quatre blocs apparaissent dans le meme ecran. | Un dossier. Une reference. |
| 0:36-0:48 | Le suivi et le check-in se font sur ce meme dossier. Une annulation laisse une trace datee, pas un trou dans la caisse. | Ecran de suivi, puis check-in valide. Une annulation s'affiche avec sa date et son auteur. | L'annulation laisse une trace. |
| 0:48-1:00 | Vos equipes, leur paie et votre comptabilite sont deja dans Leopardo. Le pack s'active sur une agence avant de s'etendre aux autres. | Passage du dossier a l'ecran equipe, puis a la paie. Deux agences s'allument, puis trois. | Une agence d'abord. |

CTA FINAL : Demander le pilote sur une agence — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Le guide d'integration partenaires existe dans docs/travel/PARTNER_INTEGRATION_GUIDE.md : le citer en description, pas a l'ecran.

SORTIES ATTENDUES :
- leopardo_vid06_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid06_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-06 "Agence de voyage — le dossier qu'on peut rouvrir".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ? »"
Plan prevu : Agence en fin de journee. Un agent cherche dans son telephone, un autre ouvre un cahier. Le client attend au comptoir.
Texte a l'ecran : Dix secondes. Sans appeler personne.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-06 "Agence de voyage — le dossier qu'on peut rouvrir".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ?
- 0:08-0:22 : Chez la plupart des agences, le dossier vit en trois endroits : une conversation WhatsApp, un cahier de reservations, et un PDF envoye par le partenaire. Aucun des trois ne fait foi.
- 0:22-0:36 : Le pack Agence de voyage publie votre boutique : trajets, prix, disponibilites. Une reservation cree un dossier unique — client, passagers, paiement, documents — et ce dossier reste la reference.
- 0:36-0:48 : Le suivi et le check-in se font sur ce meme dossier. Une annulation laisse une trace datee, pas un trou dans la caisse.
- 0:48-1:00 : Vos equipes, leur paie et votre comptabilite sont deja dans Leopardo. Le pack s'active sur une agence avant de s'etendre aux autres.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-06.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Agence en fin de journee. Un agent cherche dans son telephone, un autre ouvre un cahier. Le client attend au comptoir.
- 0:08-0:22 : Trois sources cote a cote : fil WhatsApp qui defile, cahier annote, PDF de partenaire ouvert. Aucune ne porte le meme prix.
- 0:22-0:36 : Boutique publique sur un telephone, puis le dossier qui se remplit d'un seul geste. Les quatre blocs apparaissent dans le meme ecran.
- 0:36-0:48 : Ecran de suivi, puis check-in valide. Une annulation s'affiche avec sa date et son auteur.
- 0:48-1:00 : Passage du dossier a l'ecran equipe, puis a la paie. Deux agences s'allument, puis trois.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-06.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Dix secondes. Sans appeler personne.
- 0:08-0:22 : Trois endroits. Aucune reference.
- 0:22-0:36 : Un dossier. Une reference.
- 0:36-0:48 : L'annulation laisse une trace.
- 0:48-1:00 : Une agence d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-06 "Agence de voyage — le dossier qu'on peut rouvrir".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ?
- 0:08-0:22 : Chez la plupart des agences, le dossier vit en trois endroits : une conversation WhatsApp, un cahier de reservations, et un PDF envoye par le partenaire. Aucun des trois ne fait foi.
- 0:22-0:36 : Le pack Agence de voyage publie votre boutique : trajets, prix, disponibilites. Une reservation cree un dossier unique — client, passagers, paiement, documents — et ce dossier reste la reference.
- 0:36-0:48 : Le suivi et le check-in se font sur ce meme dossier. Une annulation laisse une trace datee, pas un trou dans la caisse.
- 0:48-1:00 : Vos equipes, leur paie et votre comptabilite sont deja dans Leopardo. Le pack s'active sur une agence avant de s'etendre aux autres.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-06 "Agence de voyage — le dossier qu'on peut rouvrir".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Combien de dossiers de la saison derniere rouvrez-vous en dix secondes, sans appeler l'agent qui les a vendus ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-06 "Agence de voyage — le dossier qu'on peut rouvrir" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Gvoyage (voyages.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une agence — leopardo-rh.com/pilote
Sortie : leopardo_vid06_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-07 — Pharmacie — le lot qu'on peut suivre jusqu'au bout

[Ouvrir l’animatique VID-07](ANIMATIQUES_VIDEOS.html?film=VID-07)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Pharmacies, groupements officinaux
- **Statut de production :** Redige
- **Objectif :** Montrer le pack PharmaManager : referentiel produits, stock par lots, achats, ventes comptoir, ordonnancier.
- **Hook :** « « Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ? | Comptoir, un telephone sonne. Une boite posee sur le comptoir, numero de lot lisible. Personne ne repond tout de suite. | Chez qui est parti ce lot ? |
| 0:08-0:22 | Trois carnets, deux tableurs, une caisse. Le lot est quelque part dans cet ensemble, et personne ne peut le prouver avant l'inspection. En pharmacie, une erreur de lot n'est pas une erreur de stock. | Carnets empiles, deux ecrans de tableur, une caisse. Puis un plan serre sur un numero de lot illisible a la main. | Ce n'est pas une erreur de stock. |
| 0:22-0:36 | Le pack PharmaManager tient le referentiel produits et le stock lot par lot, avec la peremption suivie au comptoir. Une sortie decremente le bon lot, pas le stock en general. | Fiche produit avec ses lots et leurs peremptions. Une vente decremente une ligne de lot precise. | Le bon lot, pas le stock. |
| 0:36-0:48 | L'ordonnancier garde qui a delivre quoi, et quand. L'achat et la vente se saisissent au comptoir, sans double saisie, et la trace reste consultable. | Ordonnancier consultable, filtre par date. Saisie au comptoir en un geste, sans second ecran. | Qui a delivre quoi, et quand. |
| 0:48-1:00 | Le pack PharmaManager est offert : vous payez la plateforme, pas le secteur. Il partage la paie et les equipes de votre officine, et s'active sur un point de vente d'abord. | Passage du comptoir a l'ecran equipe et a la paie. Une officine activee, puis une deuxieme. | Une officine d'abord. |

**CTA :** Demander le pilote sur une officine — leopardo-rh.com/pilote

**Son :** Discret, clinique, sans dramatisation.

**Notes :** Sujet sensible : ne jamais suggerer une conformite reglementaire pays que le produit ne certifie pas. Rester descriptif.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-07 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-07 - "Pharmacie — le lot qu'on peut suivre jusqu'au bout"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Discret, clinique, sans dramatisation. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Pharmacies, groupements officinaux
OBJECTIF : Montrer le pack PharmaManager : referentiel produits, stock par lots, achats, ventes comptoir, ordonnancier.
ACCROCHE (0-3 s, doit tenir sans son) : "« Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ? | Comptoir, un telephone sonne. Une boite posee sur le comptoir, numero de lot lisible. Personne ne repond tout de suite. | Chez qui est parti ce lot ? |
| 0:08-0:22 | Trois carnets, deux tableurs, une caisse. Le lot est quelque part dans cet ensemble, et personne ne peut le prouver avant l'inspection. En pharmacie, une erreur de lot n'est pas une erreur de stock. | Carnets empiles, deux ecrans de tableur, une caisse. Puis un plan serre sur un numero de lot illisible a la main. | Ce n'est pas une erreur de stock. |
| 0:22-0:36 | Le pack PharmaManager tient le referentiel produits et le stock lot par lot, avec la peremption suivie au comptoir. Une sortie decremente le bon lot, pas le stock en general. | Fiche produit avec ses lots et leurs peremptions. Une vente decremente une ligne de lot precise. | Le bon lot, pas le stock. |
| 0:36-0:48 | L'ordonnancier garde qui a delivre quoi, et quand. L'achat et la vente se saisissent au comptoir, sans double saisie, et la trace reste consultable. | Ordonnancier consultable, filtre par date. Saisie au comptoir en un geste, sans second ecran. | Qui a delivre quoi, et quand. |
| 0:48-1:00 | Le pack PharmaManager est offert : vous payez la plateforme, pas le secteur. Il partage la paie et les equipes de votre officine, et s'active sur un point de vente d'abord. | Passage du comptoir a l'ecran equipe et a la paie. Une officine activee, puis une deuxieme. | Une officine d'abord. |

CTA FINAL : Demander le pilote sur une officine — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Sujet sensible : ne jamais suggerer une conformite reglementaire pays que le produit ne certifie pas. Rester descriptif.

SORTIES ATTENDUES :
- leopardo_vid07_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid07_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-07 "Pharmacie — le lot qu'on peut suivre jusqu'au bout".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ? »"
Plan prevu : Comptoir, un telephone sonne. Une boite posee sur le comptoir, numero de lot lisible. Personne ne repond tout de suite.
Texte a l'ecran : Chez qui est parti ce lot ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-07 "Pharmacie — le lot qu'on peut suivre jusqu'au bout".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ?
- 0:08-0:22 : Trois carnets, deux tableurs, une caisse. Le lot est quelque part dans cet ensemble, et personne ne peut le prouver avant l'inspection. En pharmacie, une erreur de lot n'est pas une erreur de stock.
- 0:22-0:36 : Le pack PharmaManager tient le referentiel produits et le stock lot par lot, avec la peremption suivie au comptoir. Une sortie decremente le bon lot, pas le stock en general.
- 0:36-0:48 : L'ordonnancier garde qui a delivre quoi, et quand. L'achat et la vente se saisissent au comptoir, sans double saisie, et la trace reste consultable.
- 0:48-1:00 : Le pack PharmaManager est offert : vous payez la plateforme, pas le secteur. Il partage la paie et les equipes de votre officine, et s'active sur un point de vente d'abord.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-07.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Comptoir, un telephone sonne. Une boite posee sur le comptoir, numero de lot lisible. Personne ne repond tout de suite.
- 0:08-0:22 : Carnets empiles, deux ecrans de tableur, une caisse. Puis un plan serre sur un numero de lot illisible a la main.
- 0:22-0:36 : Fiche produit avec ses lots et leurs peremptions. Une vente decremente une ligne de lot precise.
- 0:36-0:48 : Ordonnancier consultable, filtre par date. Saisie au comptoir en un geste, sans second ecran.
- 0:48-1:00 : Passage du comptoir a l'ecran equipe et a la paie. Une officine activee, puis une deuxieme.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-07.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Chez qui est parti ce lot ?
- 0:08-0:22 : Ce n'est pas une erreur de stock.
- 0:22-0:36 : Le bon lot, pas le stock.
- 0:36-0:48 : Qui a delivre quoi, et quand.
- 0:48-1:00 : Une officine d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-07 "Pharmacie — le lot qu'on peut suivre jusqu'au bout".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ?
- 0:08-0:22 : Trois carnets, deux tableurs, une caisse. Le lot est quelque part dans cet ensemble, et personne ne peut le prouver avant l'inspection. En pharmacie, une erreur de lot n'est pas une erreur de stock.
- 0:22-0:36 : Le pack PharmaManager tient le referentiel produits et le stock lot par lot, avec la peremption suivie au comptoir. Une sortie decremente le bon lot, pas le stock en general.
- 0:36-0:48 : L'ordonnancier garde qui a delivre quoi, et quand. L'achat et la vente se saisissent au comptoir, sans double saisie, et la trace reste consultable.
- 0:48-1:00 : Le pack PharmaManager est offert : vous payez la plateforme, pas le secteur. Il partage la paie et les equipes de votre officine, et s'active sur un point de vente d'abord.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-07 "Pharmacie — le lot qu'on peut suivre jusqu'au bout".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Un lot rappele ce matin : combien de temps vous faut-il pour savoir chez qui il est parti ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-07 "Pharmacie — le lot qu'on peut suivre jusqu'au bout" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une officine — leopardo-rh.com/pilote
Sortie : leopardo_vid07_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-08 — Hotellerie — la chambre vendue deux fois

[Ouvrir l’animatique VID-08](ANIMATIQUES_VIDEOS.html?film=VID-08)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Hoteliers, gestionnaires de residences et de locations
- **Statut de production :** Redige
- **Objectif :** Montrer le pack HospitalityManager : etablissements, inventaire, reservations, baux et loyers.
- **Hook :** « « Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ? | Reception, deux clients devant le meme comptoir avec la meme cle. Le receptionniste cherche a l'ecran. | Combien de nuits perdues ? |
| 0:08-0:22 | Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir. Trois sources, et aucune ne sait ce que l'autre a vendu. La chambre libre ne coute rien ; la chambre vendue deux fois coute la saison. | Cahier de reservations, tableur d'inventaire, tiroir de baux. Puis le meme numero de chambre sur deux lignes differentes. | Trois sources. Aucune ne sait. |
| 0:22-0:36 | Le pack Hospitality pose les reservations sur l'inventaire reel : chambres, equipements, etats. Ce qui est vendu est retire, ce qui est libre reste visible. | Plan d'etages avec etats des chambres. Une reservation retire une chambre du disponible, en direct. | Vendu, retire. Libre, visible. |
| 0:36-0:48 | Pour la location longue duree, les baux et les loyers se suivent dans le meme outil, avec les echeances, les impayes et la maintenance des equipements. | Bail avec echeances, un impaye signale, une intervention de maintenance rattachee a la chambre. | Baux, loyers, maintenance. |
| 0:48-1:00 | Le pack HospitalityManager est offert : vous payez la plateforme, pas le secteur. Il s'active sur un etablissement, puis s'etend au groupe. | Un etablissement active, puis deux, puis trois. Plan large de la facade au soir. | Un etablissement d'abord. |

**CTA :** Demander le pilote sur un etablissement — leopardo-rh.com/pilote

**Son :** Piano, ambiance calme, 90 BPM.

**Notes :** Le RBAC de cette verticale est documente dans docs/hospitality/DONNEES_RBAC.md : utile pour un film dedie aux profils, pas ici. Le module HospitalityManager ne gere AUCUN menage ni housekeeping (verifie le 2026-11-27 : aucun modele, service ni route de menage) : ne jamais filmer de valet de chambre, de checklist de nettoyage ni de statut « chambre prete ». Les etats d'unite sont disponible, occupee, en maintenance, hors service.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-08 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-08 - "Hotellerie — la chambre vendue deux fois"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Piano, ambiance calme, 90 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Hoteliers, gestionnaires de residences et de locations
OBJECTIF : Montrer le pack HospitalityManager : etablissements, inventaire, reservations, baux et loyers.
ACCROCHE (0-3 s, doit tenir sans son) : "« Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ? | Reception, deux clients devant le meme comptoir avec la meme cle. Le receptionniste cherche a l'ecran. | Combien de nuits perdues ? |
| 0:08-0:22 | Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir. Trois sources, et aucune ne sait ce que l'autre a vendu. La chambre libre ne coute rien ; la chambre vendue deux fois coute la saison. | Cahier de reservations, tableur d'inventaire, tiroir de baux. Puis le meme numero de chambre sur deux lignes differentes. | Trois sources. Aucune ne sait. |
| 0:22-0:36 | Le pack Hospitality pose les reservations sur l'inventaire reel : chambres, equipements, etats. Ce qui est vendu est retire, ce qui est libre reste visible. | Plan d'etages avec etats des chambres. Une reservation retire une chambre du disponible, en direct. | Vendu, retire. Libre, visible. |
| 0:36-0:48 | Pour la location longue duree, les baux et les loyers se suivent dans le meme outil, avec les echeances, les impayes et la maintenance des equipements. | Bail avec echeances, un impaye signale, une intervention de maintenance rattachee a la chambre. | Baux, loyers, maintenance. |
| 0:48-1:00 | Le pack HospitalityManager est offert : vous payez la plateforme, pas le secteur. Il s'active sur un etablissement, puis s'etend au groupe. | Un etablissement active, puis deux, puis trois. Plan large de la facade au soir. | Un etablissement d'abord. |

CTA FINAL : Demander le pilote sur un etablissement — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Le RBAC de cette verticale est documente dans docs/hospitality/DONNEES_RBAC.md : utile pour un film dedie aux profils, pas ici. Le module HospitalityManager ne gere AUCUN menage ni housekeeping (verifie le 2026-11-27 : aucun modele, service ni route de menage) : ne jamais filmer de valet de chambre, de checklist de nettoyage ni de statut « chambre prete ». Les etats d'unite sont disponible, occupee, en maintenance, hors service.

SORTIES ATTENDUES :
- leopardo_vid08_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid08_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-08 "Hotellerie — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ? »"
Plan prevu : Reception, deux clients devant le meme comptoir avec la meme cle. Le receptionniste cherche a l'ecran.
Texte a l'ecran : Combien de nuits perdues ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-08 "Hotellerie — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ?
- 0:08-0:22 : Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir. Trois sources, et aucune ne sait ce que l'autre a vendu. La chambre libre ne coute rien ; la chambre vendue deux fois coute la saison.
- 0:22-0:36 : Le pack Hospitality pose les reservations sur l'inventaire reel : chambres, equipements, etats. Ce qui est vendu est retire, ce qui est libre reste visible.
- 0:36-0:48 : Pour la location longue duree, les baux et les loyers se suivent dans le meme outil, avec les echeances, les impayes et la maintenance des equipements.
- 0:48-1:00 : Le pack HospitalityManager est offert : vous payez la plateforme, pas le secteur. Il s'active sur un etablissement, puis s'etend au groupe.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-08.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Reception, deux clients devant le meme comptoir avec la meme cle. Le receptionniste cherche a l'ecran.
- 0:08-0:22 : Cahier de reservations, tableur d'inventaire, tiroir de baux. Puis le meme numero de chambre sur deux lignes differentes.
- 0:22-0:36 : Plan d'etages avec etats des chambres. Une reservation retire une chambre du disponible, en direct.
- 0:36-0:48 : Bail avec echeances, un impaye signale, une intervention de maintenance rattachee a la chambre.
- 0:48-1:00 : Un etablissement active, puis deux, puis trois. Plan large de la facade au soir.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-08.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Combien de nuits perdues ?
- 0:08-0:22 : Trois sources. Aucune ne sait.
- 0:22-0:36 : Vendu, retire. Libre, visible.
- 0:36-0:48 : Baux, loyers, maintenance.
- 0:48-1:00 : Un etablissement d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-08 "Hotellerie — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ?
- 0:08-0:22 : Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir. Trois sources, et aucune ne sait ce que l'autre a vendu. La chambre libre ne coute rien ; la chambre vendue deux fois coute la saison.
- 0:22-0:36 : Le pack Hospitality pose les reservations sur l'inventaire reel : chambres, equipements, etats. Ce qui est vendu est retire, ce qui est libre reste visible.
- 0:36-0:48 : Pour la location longue duree, les baux et les loyers se suivent dans le meme outil, avec les echeances, les impayes et la maintenance des equipements.
- 0:48-1:00 : Le pack HospitalityManager est offert : vous payez la plateforme, pas le secteur. Il s'active sur un etablissement, puis s'etend au groupe.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-08 "Hotellerie — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Une chambre comptee deux fois : combien de nuits cela vous a-t-il coute cette saison ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-08 "Hotellerie — la chambre vendue deux fois" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un etablissement — leopardo-rh.com/pilote
Sortie : leopardo_vid08_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-09 — Sante — la facture qui sait ce que le soin a fait

[Ouvrir l’animatique VID-09](ANIMATIQUES_VIDEOS.html?film=VID-09)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Cliniques privees, hopitaux, centres de soins
- **Statut de production :** Redige
- **Objectif :** Montrer le pack HealthManager : patients, rendez-vous, hospitalisations, facturation des soins.
- **Hook :** « « Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ? | Couloir de clinique. Une chambre qu'on quitte, un dossier papier pose sur un chariot. L'horloge du couloir. | Le soin est fait. Et la facture ? |
| 0:08-0:22 | L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire, le lendemain. Trois personnes, trois versions du meme patient. Et le dossier arrive toujours apres le patient. | Trois mains qui ecrivent sur trois supports differents. Puis trois ecrans qui affichent trois versions du meme nom. | Trois versions du meme patient. |
| 0:22-0:36 | Le pack HealthManager ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation. Une seule version, mise a jour au meme moment. | Un dossier unique, trois onglets visibles. Une saisie a l'accueil apparait cote soin et cote facturation. | Une seule version. |
| 0:36-0:48 | Le rendez-vous se replanifie sans rappeler le patient trois fois. L'hospitalisation et la facture des soins suivent le meme flux, sans ressaisie. | Agenda qui se replanifie, puis hospitalisation et facture sur la meme ligne de temps. | Le soin et la facture, meme flux. |
| 0:48-1:00 | Vos equipes soignantes, leurs plannings et leur paie restent dans Leopardo. Le pack est offert, et il s'active sur un service avant l'etablissement entier. | Planning soignant, puis paie. Un service active, puis l'etablissement. | Un service d'abord. |

**CTA :** Demander le pilote sur un service — leopardo-rh.com/pilote

**Son :** Nappe douce, aucune urgence sonore.

**Notes :** Ne jamais montrer de donnee patient reelle ni de nom lisible : utiliser des donnees de demonstration. Aucune allegation de conformite reglementaire.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-09 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-09 - "Sante — la facture qui sait ce que le soin a fait"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Nappe douce, aucune urgence sonore. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Cliniques privees, hopitaux, centres de soins
OBJECTIF : Montrer le pack HealthManager : patients, rendez-vous, hospitalisations, facturation des soins.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ? | Couloir de clinique. Une chambre qu'on quitte, un dossier papier pose sur un chariot. L'horloge du couloir. | Le soin est fait. Et la facture ? |
| 0:08-0:22 | L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire, le lendemain. Trois personnes, trois versions du meme patient. Et le dossier arrive toujours apres le patient. | Trois mains qui ecrivent sur trois supports differents. Puis trois ecrans qui affichent trois versions du meme nom. | Trois versions du meme patient. |
| 0:22-0:36 | Le pack HealthManager ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation. Une seule version, mise a jour au meme moment. | Un dossier unique, trois onglets visibles. Une saisie a l'accueil apparait cote soin et cote facturation. | Une seule version. |
| 0:36-0:48 | Le rendez-vous se replanifie sans rappeler le patient trois fois. L'hospitalisation et la facture des soins suivent le meme flux, sans ressaisie. | Agenda qui se replanifie, puis hospitalisation et facture sur la meme ligne de temps. | Le soin et la facture, meme flux. |
| 0:48-1:00 | Vos equipes soignantes, leurs plannings et leur paie restent dans Leopardo. Le pack est offert, et il s'active sur un service avant l'etablissement entier. | Planning soignant, puis paie. Un service active, puis l'etablissement. | Un service d'abord. |

CTA FINAL : Demander le pilote sur un service — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne jamais montrer de donnee patient reelle ni de nom lisible : utiliser des donnees de demonstration. Aucune allegation de conformite reglementaire.

SORTIES ATTENDUES :
- leopardo_vid09_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid09_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-09 "Sante — la facture qui sait ce que le soin a fait".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ? »"
Plan prevu : Couloir de clinique. Une chambre qu'on quitte, un dossier papier pose sur un chariot. L'horloge du couloir.
Texte a l'ecran : Le soin est fait. Et la facture ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-09 "Sante — la facture qui sait ce que le soin a fait".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ?
- 0:08-0:22 : L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire, le lendemain. Trois personnes, trois versions du meme patient. Et le dossier arrive toujours apres le patient.
- 0:22-0:36 : Le pack HealthManager ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation. Une seule version, mise a jour au meme moment.
- 0:36-0:48 : Le rendez-vous se replanifie sans rappeler le patient trois fois. L'hospitalisation et la facture des soins suivent le meme flux, sans ressaisie.
- 0:48-1:00 : Vos equipes soignantes, leurs plannings et leur paie restent dans Leopardo. Le pack est offert, et il s'active sur un service avant l'etablissement entier.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-09.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Couloir de clinique. Une chambre qu'on quitte, un dossier papier pose sur un chariot. L'horloge du couloir.
- 0:08-0:22 : Trois mains qui ecrivent sur trois supports differents. Puis trois ecrans qui affichent trois versions du meme nom.
- 0:22-0:36 : Un dossier unique, trois onglets visibles. Une saisie a l'accueil apparait cote soin et cote facturation.
- 0:36-0:48 : Agenda qui se replanifie, puis hospitalisation et facture sur la meme ligne de temps.
- 0:48-1:00 : Planning soignant, puis paie. Un service active, puis l'etablissement.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-09.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Le soin est fait. Et la facture ?
- 0:08-0:22 : Trois versions du meme patient.
- 0:22-0:36 : Une seule version.
- 0:36-0:48 : Le soin et la facture, meme flux.
- 0:48-1:00 : Un service d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-09 "Sante — la facture qui sait ce que le soin a fait".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ?
- 0:08-0:22 : L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire, le lendemain. Trois personnes, trois versions du meme patient. Et le dossier arrive toujours apres le patient.
- 0:22-0:36 : Le pack HealthManager ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation. Une seule version, mise a jour au meme moment.
- 0:36-0:48 : Le rendez-vous se replanifie sans rappeler le patient trois fois. L'hospitalisation et la facture des soins suivent le meme flux, sans ressaisie.
- 0:48-1:00 : Vos equipes soignantes, leurs plannings et leur paie restent dans Leopardo. Le pack est offert, et il s'active sur un service avant l'etablissement entier.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-09 "Sante — la facture qui sait ce que le soin a fait".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le soin est fait. Combien de temps avant que la facture le sache, et que le dossier soit complet ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-09 "Sante — la facture qui sait ce que le soin a fait" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un service — leopardo-rh.com/pilote
Sortie : leopardo_vid09_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-10 — Ecole — la note saisie une seule fois

[Ouvrir l’animatique VID-10](ANIMATIQUES_VIDEOS.html?film=VID-10)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** Ecoles privees, groupes scolaires
- **Statut de production :** Redige
- **Objectif :** Montrer le pack EduManager : etablissements, classes, notes, et le lien avec les equipes.
- **Hook :** « « La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? | Salle de classe, une note ecrite au stylo. Puis la meme note sur un tableur, puis sur une feuille, puis dictee au telephone. | Combien de fois la meme note ? |
| 0:07-0:20 | Les notes sur un tableur, les absences sur un cahier, et les parents qui appellent l'accueil. Trois personnes ressaisissent la meme information, et personne ne sait laquelle est juste. | Tableur de notes, cahier d'absences, standard qui sonne. Trois ecrans, trois valeurs differentes pour le meme eleve. | Personne ne sait laquelle est juste. |
| 0:20-0:33 | Le pack EduManager tient les etablissements et les classes dans un seul referentiel. Les notes se saisissent par classe et se consolident sans recopie. | Arborescence etablissement, classes, eleves. Saisie par classe, consolidation qui se fait seule. | Sans recopie. |
| 0:33-0:45 | Les enseignants et le personnel administratif sont dans le meme systeme que le reste : contrats, absences, paie. Le pack est offert, et il s'active sur un etablissement d'abord. | Passage de la classe a l'ecran RH, puis a la paie. Un etablissement active, puis un deuxieme. | Un etablissement d'abord. |

**CTA :** Demander le pilote sur un etablissement — leopardo-rh.com/pilote

**Son :** Leger, optimiste.

**Notes :** Ne pas montrer de notes d'eleves reelles. Le pack est decrit comme solution EduManager dans le registre de feature flags.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-10 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-10 - "Ecole — la note saisie une seule fois"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Leger, optimiste. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Ecoles privees, groupes scolaires
OBJECTIF : Montrer le pack EduManager : etablissements, classes, notes, et le lien avec les equipes.
ACCROCHE (0-3 s, doit tenir sans son) : "« La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? | Salle de classe, une note ecrite au stylo. Puis la meme note sur un tableur, puis sur une feuille, puis dictee au telephone. | Combien de fois la meme note ? |
| 0:07-0:20 | Les notes sur un tableur, les absences sur un cahier, et les parents qui appellent l'accueil. Trois personnes ressaisissent la meme information, et personne ne sait laquelle est juste. | Tableur de notes, cahier d'absences, standard qui sonne. Trois ecrans, trois valeurs differentes pour le meme eleve. | Personne ne sait laquelle est juste. |
| 0:20-0:33 | Le pack EduManager tient les etablissements et les classes dans un seul referentiel. Les notes se saisissent par classe et se consolident sans recopie. | Arborescence etablissement, classes, eleves. Saisie par classe, consolidation qui se fait seule. | Sans recopie. |
| 0:33-0:45 | Les enseignants et le personnel administratif sont dans le meme systeme que le reste : contrats, absences, paie. Le pack est offert, et il s'active sur un etablissement d'abord. | Passage de la classe a l'ecran RH, puis a la paie. Un etablissement active, puis un deuxieme. | Un etablissement d'abord. |

CTA FINAL : Demander le pilote sur un etablissement — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne pas montrer de notes d'eleves reelles. Le pack est decrit comme solution EduManager dans le registre de feature flags.

SORTIES ATTENDUES :
- leopardo_vid10_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid10_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-10 "Ecole — la note saisie une seule fois".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? »"
Plan prevu : Salle de classe, une note ecrite au stylo. Puis la meme note sur un tableur, puis sur une feuille, puis dictee au telephone.
Texte a l'ecran : Combien de fois la meme note ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-10 "Ecole — la note saisie une seule fois".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:07 : La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ?
- 0:07-0:20 : Les notes sur un tableur, les absences sur un cahier, et les parents qui appellent l'accueil. Trois personnes ressaisissent la meme information, et personne ne sait laquelle est juste.
- 0:20-0:33 : Le pack EduManager tient les etablissements et les classes dans un seul referentiel. Les notes se saisissent par classe et se consolident sans recopie.
- 0:33-0:45 : Les enseignants et le personnel administratif sont dans le meme systeme que le reste : contrats, absences, paie. Le pack est offert, et il s'active sur un etablissement d'abord.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-10.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:07 : Salle de classe, une note ecrite au stylo. Puis la meme note sur un tableur, puis sur une feuille, puis dictee au telephone.
- 0:07-0:20 : Tableur de notes, cahier d'absences, standard qui sonne. Trois ecrans, trois valeurs differentes pour le meme eleve.
- 0:20-0:33 : Arborescence etablissement, classes, eleves. Saisie par classe, consolidation qui se fait seule.
- 0:33-0:45 : Passage de la classe a l'ecran RH, puis a la paie. Un etablissement active, puis un deuxieme.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-10.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:07 : Combien de fois la meme note ?
- 0:07-0:20 : Personne ne sait laquelle est juste.
- 0:20-0:33 : Sans recopie.
- 0:33-0:45 : Un etablissement d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-10 "Ecole — la note saisie une seule fois".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:07 : La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ?
- 0:07-0:20 : Les notes sur un tableur, les absences sur un cahier, et les parents qui appellent l'accueil. Trois personnes ressaisissent la meme information, et personne ne sait laquelle est juste.
- 0:20-0:33 : Le pack EduManager tient les etablissements et les classes dans un seul referentiel. Les notes se saisissent par classe et se consolident sans recopie.
- 0:33-0:45 : Les enseignants et le personnel administratif sont dans le meme systeme que le reste : contrats, absences, paie. Le pack est offert, et il s'active sur un etablissement d'abord.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-10 "Ecole — la note saisie une seule fois".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-10 "Ecole — la note saisie une seule fois" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un etablissement — leopardo-rh.com/pilote
Sortie : leopardo_vid10_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-11 — Station-service — la recette rattachee a la bonne journee

[Ouvrir l’animatique VID-11](ANIMATIQUES_VIDEOS.html?film=VID-11)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** Reseaux de stations-service, gerants independants
- **Statut de production :** Redige
- **Objectif :** Montrer le pack FuelStation : suivi des postes, des volumes et des ecritures, avec les equipes en decalage.
- **Hook :** « « Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ? | Station de nuit, neons, un gerant qui note un releve sur un carnet. La pompe tourne encore derriere. | Quelle journee ? |
| 0:07-0:20 | Une station ne ferme jamais. Le releve se fait sur un carnet, et le lendemain personne ne sait a quelle journee rattacher la recette. L'ecart se raconte au lieu de se calculer. | Carnet de releves, deux ecritures qui se chevauchent a minuit. Puis un gerant qui explique un ecart de la main. | L'ecart se raconte. |
| 0:20-0:33 | Le pack FuelStation suit les postes et les volumes, et rattache chaque ecriture a la bonne journee. L'ecart se calcule, il ne se raconte pas. | Postes et volumes sur une ligne de temps. Une ecriture de 23 h 58 et une de 00 h 02 tombent sur deux journees distinctes. | L'ecart se calcule. |
| 0:33-0:45 | Les equipes en decalage pointent sur le kiosque, meme sans reseau. La paie de nuit se calcule sur les memes donnees. Le pack est offert, et s'active sur une station d'abord. | Kiosque hors-ligne, badge qui resynchronise. Puis la paie de nuit calculee. Une station active, puis le reseau. | Une station d'abord. |

**CTA :** Demander le pilote sur une station — leopardo-rh.com/pilote

**Son :** Basse continue, ambiance nocturne.

**Notes :** Verticale pilote terrain (BC-15 FUEL). Ne pas afficher de prix de carburant : ils varient par pays et par jour.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-11 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-11 - "Station-service — la recette rattachee a la bonne journee"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Basse continue, ambiance nocturne. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Reseaux de stations-service, gerants independants
OBJECTIF : Montrer le pack FuelStation : suivi des postes, des volumes et des ecritures, avec les equipes en decalage.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ? | Station de nuit, neons, un gerant qui note un releve sur un carnet. La pompe tourne encore derriere. | Quelle journee ? |
| 0:07-0:20 | Une station ne ferme jamais. Le releve se fait sur un carnet, et le lendemain personne ne sait a quelle journee rattacher la recette. L'ecart se raconte au lieu de se calculer. | Carnet de releves, deux ecritures qui se chevauchent a minuit. Puis un gerant qui explique un ecart de la main. | L'ecart se raconte. |
| 0:20-0:33 | Le pack FuelStation suit les postes et les volumes, et rattache chaque ecriture a la bonne journee. L'ecart se calcule, il ne se raconte pas. | Postes et volumes sur une ligne de temps. Une ecriture de 23 h 58 et une de 00 h 02 tombent sur deux journees distinctes. | L'ecart se calcule. |
| 0:33-0:45 | Les equipes en decalage pointent sur le kiosque, meme sans reseau. La paie de nuit se calcule sur les memes donnees. Le pack est offert, et s'active sur une station d'abord. | Kiosque hors-ligne, badge qui resynchronise. Puis la paie de nuit calculee. Une station active, puis le reseau. | Une station d'abord. |

CTA FINAL : Demander le pilote sur une station — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Verticale pilote terrain (BC-15 FUEL). Ne pas afficher de prix de carburant : ils varient par pays et par jour.

SORTIES ATTENDUES :
- leopardo_vid11_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid11_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-11 "Station-service — la recette rattachee a la bonne journee".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ? »"
Plan prevu : Station de nuit, neons, un gerant qui note un releve sur un carnet. La pompe tourne encore derriere.
Texte a l'ecran : Quelle journee ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-11 "Station-service — la recette rattachee a la bonne journee".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:07 : Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ?
- 0:07-0:20 : Une station ne ferme jamais. Le releve se fait sur un carnet, et le lendemain personne ne sait a quelle journee rattacher la recette. L'ecart se raconte au lieu de se calculer.
- 0:20-0:33 : Le pack FuelStation suit les postes et les volumes, et rattache chaque ecriture a la bonne journee. L'ecart se calcule, il ne se raconte pas.
- 0:33-0:45 : Les equipes en decalage pointent sur le kiosque, meme sans reseau. La paie de nuit se calcule sur les memes donnees. Le pack est offert, et s'active sur une station d'abord.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-11.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:07 : Station de nuit, neons, un gerant qui note un releve sur un carnet. La pompe tourne encore derriere.
- 0:07-0:20 : Carnet de releves, deux ecritures qui se chevauchent a minuit. Puis un gerant qui explique un ecart de la main.
- 0:20-0:33 : Postes et volumes sur une ligne de temps. Une ecriture de 23 h 58 et une de 00 h 02 tombent sur deux journees distinctes.
- 0:33-0:45 : Kiosque hors-ligne, badge qui resynchronise. Puis la paie de nuit calculee. Une station active, puis le reseau.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-11.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:07 : Quelle journee ?
- 0:07-0:20 : L'ecart se raconte.
- 0:20-0:33 : L'ecart se calcule.
- 0:33-0:45 : Une station d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-11 "Station-service — la recette rattachee a la bonne journee".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:07 : Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ?
- 0:07-0:20 : Une station ne ferme jamais. Le releve se fait sur un carnet, et le lendemain personne ne sait a quelle journee rattacher la recette. L'ecart se raconte au lieu de se calculer.
- 0:20-0:33 : Le pack FuelStation suit les postes et les volumes, et rattache chaque ecriture a la bonne journee. L'ecart se calcule, il ne se raconte pas.
- 0:33-0:45 : Les equipes en decalage pointent sur le kiosque, meme sans reseau. La paie de nuit se calcule sur les memes donnees. Le pack est offert, et s'active sur une station d'abord.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-11 "Station-service — la recette rattachee a la bonne journee".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le releve de nuit est fait. A quelle journee l'avez-vous rattache, et qui peut le prouver ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-11 "Station-service — la recette rattachee a la bonne journee" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une station — leopardo-rh.com/pilote
Sortie : leopardo_vid11_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-12 — VTC — le chauffeur designe en une minute

[Ouvrir l’animatique VID-12](ANIMATIQUES_VIDEOS.html?film=VID-12)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** Flottes VTC et taxi, plateformes locales
- **Statut de production :** Redige
- **Objectif :** Montrer le pack VTC : reservation de courses, dispatch au plus proche chauffeur via le core geospatial, tarification et suivi.
- **Hook :** « « Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ? | Standard d'une flotte. Trois telephones, une carte murale, un dispatcheur qui cherche a la main. | Combien de minutes ? |
| 0:07-0:20 | Trois appels pour une course. Et le chauffeur d'a cote attend toujours. Le dispatch se fait de memoire, et le prix se negocie au telephone. | Trois appels sur la meme course. Un chauffeur immobile dans sa voiture, a deux rues. | Le chauffeur d'a cote attend. |
| 0:20-0:33 | Le pack VTC prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial. Le tarif s'applique selon la course, sans negociation. | Carte avec positions des chauffeurs. Une course se cree, le plus proche est designe, le tarif s'affiche. | Le plus proche. Le tarif fixe. |
| 0:33-0:45 | Le suivi reste visible jusqu'a la fin de la course. Vos chauffeurs, leurs plannings et leur paie sont dans le meme outil. Le pack est offert, et s'active sur une flotte d'abord. | Suivi de course jusqu'a l'arrivee. Puis planning chauffeur et paie. Une flotte activee. | Une flotte d'abord. |

**CTA :** Demander le pilote sur une flotte — leopardo-rh.com/pilote

**Son :** Rythme urbain, 120 BPM.

**Notes :** Le pack VTC requiert le core geospatial `geo` (PostGIS). Ne pas promettre de dispatch temps reel si l'environnement de demo ne l'a pas active.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-12 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-12 - "VTC — le chauffeur designe en une minute"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Rythme urbain, 120 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Flottes VTC et taxi, plateformes locales
OBJECTIF : Montrer le pack VTC : reservation de courses, dispatch au plus proche chauffeur via le core geospatial, tarification et suivi.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ? | Standard d'une flotte. Trois telephones, une carte murale, un dispatcheur qui cherche a la main. | Combien de minutes ? |
| 0:07-0:20 | Trois appels pour une course. Et le chauffeur d'a cote attend toujours. Le dispatch se fait de memoire, et le prix se negocie au telephone. | Trois appels sur la meme course. Un chauffeur immobile dans sa voiture, a deux rues. | Le chauffeur d'a cote attend. |
| 0:20-0:33 | Le pack VTC prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial. Le tarif s'applique selon la course, sans negociation. | Carte avec positions des chauffeurs. Une course se cree, le plus proche est designe, le tarif s'affiche. | Le plus proche. Le tarif fixe. |
| 0:33-0:45 | Le suivi reste visible jusqu'a la fin de la course. Vos chauffeurs, leurs plannings et leur paie sont dans le meme outil. Le pack est offert, et s'active sur une flotte d'abord. | Suivi de course jusqu'a l'arrivee. Puis planning chauffeur et paie. Une flotte activee. | Une flotte d'abord. |

CTA FINAL : Demander le pilote sur une flotte — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Le pack VTC requiert le core geospatial `geo` (PostGIS). Ne pas promettre de dispatch temps reel si l'environnement de demo ne l'a pas active.

SORTIES ATTENDUES :
- leopardo_vid12_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid12_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-12 "VTC — le chauffeur designe en une minute".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ? »"
Plan prevu : Standard d'une flotte. Trois telephones, une carte murale, un dispatcheur qui cherche a la main.
Texte a l'ecran : Combien de minutes ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-12 "VTC — le chauffeur designe en une minute".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:07 : Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ?
- 0:07-0:20 : Trois appels pour une course. Et le chauffeur d'a cote attend toujours. Le dispatch se fait de memoire, et le prix se negocie au telephone.
- 0:20-0:33 : Le pack VTC prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial. Le tarif s'applique selon la course, sans negociation.
- 0:33-0:45 : Le suivi reste visible jusqu'a la fin de la course. Vos chauffeurs, leurs plannings et leur paie sont dans le meme outil. Le pack est offert, et s'active sur une flotte d'abord.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-12.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:07 : Standard d'une flotte. Trois telephones, une carte murale, un dispatcheur qui cherche a la main.
- 0:07-0:20 : Trois appels sur la meme course. Un chauffeur immobile dans sa voiture, a deux rues.
- 0:20-0:33 : Carte avec positions des chauffeurs. Une course se cree, le plus proche est designe, le tarif s'affiche.
- 0:33-0:45 : Suivi de course jusqu'a l'arrivee. Puis planning chauffeur et paie. Une flotte activee.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-12.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:07 : Combien de minutes ?
- 0:07-0:20 : Le chauffeur d'a cote attend.
- 0:20-0:33 : Le plus proche. Le tarif fixe.
- 0:33-0:45 : Une flotte d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-12 "VTC — le chauffeur designe en une minute".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:07 : Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ?
- 0:07-0:20 : Trois appels pour une course. Et le chauffeur d'a cote attend toujours. Le dispatch se fait de memoire, et le prix se negocie au telephone.
- 0:20-0:33 : Le pack VTC prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial. Le tarif s'applique selon la course, sans negociation.
- 0:33-0:45 : Le suivi reste visible jusqu'a la fin de la course. Vos chauffeurs, leurs plannings et leur paie sont dans le meme outil. Le pack est offert, et s'active sur une flotte d'abord.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-12 "VTC — le chauffeur designe en une minute".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le client appelle. Combien de minutes avant qu'un chauffeur soit designe, et que le prix soit fixe ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-12 "VTC — le chauffeur designe en une minute" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une flotte — leopardo-rh.com/pilote
Sortie : leopardo_vid12_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-24 — Farm OS — ce que la parcelle a rapporte

[Ouvrir l’animatique VID-24](ANIMATIQUES_VIDEOS.html?film=VID-24)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Agriculteurs, eleveurs, exploitations et cooperatives agricoles
- **Statut de production :** Redige
- **Objectif :** Montrer le pack Farm OS (BC-37) : parcelles et cultures, calendrier des travaux, intrants et stock, materiel, cheptel, recoltes et tracabilite, achats et ventes, couts et rentabilite.
- **Hook :** « « Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ? | Champ au petit matin. Un exploitant marche entre deux parcelles, un carnet a la main. | Ce que la parcelle a rapporte ? |
| 0:08-0:22 | Farm OS tient le parcellaire : chaque parcelle, sa culture, sa superficie declaree, son cycle cultural. Ce n'est pas un plan, c'est la reference de tous les calculs qui suivent. | Carte parcellaire avec cultures et cycles. Une parcelle selectionnee affiche son historique. | Le parcellaire, reference de tout. |
| 0:22-0:36 | Le calendrier des travaux se remplit depuis le champ, meme sans reseau. Chaque saisie porte un identifiant unique : rien n'est compte deux fois. | Saisie sur telephone au champ, hors reseau. Retour de connexion, synchronisation sans doublon. | Sans reseau. Sans doublon. |
| 0:36-0:50 | Intrants et stock, materiel, cheptel, recoltes et tracabilite : une recolte cree un seul lot de stock, et chaque sortie est un mouvement type. | Stock d'intrants, materiel, cheptel. Une recolte qui cree un lot unique, puis un mouvement de sortie. | Une recolte, un lot. |
| 0:50-1:00 | Achats, ventes, couts et rentabilite se calculent sur les memes donnees. Le pack Farm OS est offert : vous payez la plateforme, pas le secteur. | Couts par parcelle, puis rentabilite. Retour au champ, plan large. | La rentabilite, par parcelle. |

**CTA :** Demander le pilote sur une exploitation — leopardo-rh.com/pilote

**Son :** Cordes basses et percussions organiques, 95 BPM, respiration lente.

**Notes :** Chiffres verifies dans le depot au 2026-11-26 : 84 routes (api/routes/modules/farm_os.php), 73 chemins OpenAPI /farm/, 31 tables tenant (7 migrations), 13 capacites activables, 16 activites agricoles. Ne pas afficher de rendement ni de marge chiffree : le produit ne les invente pas (ADR-FARM-0003, honnetete des donnees). Le rendement est DECLARE par l'exploitant (attendus et reels, sur le cycle cultural) et n'est jamais estime par le systeme : ne jamais montrer de rendement calcule. Afficher des libelles, jamais des valeurs.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-24 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-24 - "Farm OS — ce que la parcelle a rapporte"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Cordes basses et percussions organiques, 95 BPM, respiration lente. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Agriculteurs, eleveurs, exploitations et cooperatives agricoles
OBJECTIF : Montrer le pack Farm OS (BC-37) : parcelles et cultures, calendrier des travaux, intrants et stock, materiel, cheptel, recoltes et tracabilite, achats et ventes, couts et rentabilite.
ACCROCHE (0-3 s, doit tenir sans son) : "« Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ? | Champ au petit matin. Un exploitant marche entre deux parcelles, un carnet a la main. | Ce que la parcelle a rapporte ? |
| 0:08-0:22 | Farm OS tient le parcellaire : chaque parcelle, sa culture, sa superficie declaree, son cycle cultural. Ce n'est pas un plan, c'est la reference de tous les calculs qui suivent. | Carte parcellaire avec cultures et cycles. Une parcelle selectionnee affiche son historique. | Le parcellaire, reference de tout. |
| 0:22-0:36 | Le calendrier des travaux se remplit depuis le champ, meme sans reseau. Chaque saisie porte un identifiant unique : rien n'est compte deux fois. | Saisie sur telephone au champ, hors reseau. Retour de connexion, synchronisation sans doublon. | Sans reseau. Sans doublon. |
| 0:36-0:50 | Intrants et stock, materiel, cheptel, recoltes et tracabilite : une recolte cree un seul lot de stock, et chaque sortie est un mouvement type. | Stock d'intrants, materiel, cheptel. Une recolte qui cree un lot unique, puis un mouvement de sortie. | Une recolte, un lot. |
| 0:50-1:00 | Achats, ventes, couts et rentabilite se calculent sur les memes donnees. Le pack Farm OS est offert : vous payez la plateforme, pas le secteur. | Couts par parcelle, puis rentabilite. Retour au champ, plan large. | La rentabilite, par parcelle. |

CTA FINAL : Demander le pilote sur une exploitation — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Chiffres verifies dans le depot au 2026-11-26 : 84 routes (api/routes/modules/farm_os.php), 73 chemins OpenAPI /farm/, 31 tables tenant (7 migrations), 13 capacites activables, 16 activites agricoles. Ne pas afficher de rendement ni de marge chiffree : le produit ne les invente pas (ADR-FARM-0003, honnetete des donnees). Le rendement est DECLARE par l'exploitant (attendus et reels, sur le cycle cultural) et n'est jamais estime par le systeme : ne jamais montrer de rendement calcule. Afficher des libelles, jamais des valeurs.

SORTIES ATTENDUES :
- leopardo_vid24_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid24_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-24 "Farm OS — ce que la parcelle a rapporte".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ? »"
Plan prevu : Champ au petit matin. Un exploitant marche entre deux parcelles, un carnet a la main.
Texte a l'ecran : Ce que la parcelle a rapporte ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-24 "Farm OS — ce que la parcelle a rapporte".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ?
- 0:08-0:22 : Farm OS tient le parcellaire : chaque parcelle, sa culture, sa superficie declaree, son cycle cultural. Ce n'est pas un plan, c'est la reference de tous les calculs qui suivent.
- 0:22-0:36 : Le calendrier des travaux se remplit depuis le champ, meme sans reseau. Chaque saisie porte un identifiant unique : rien n'est compte deux fois.
- 0:36-0:50 : Intrants et stock, materiel, cheptel, recoltes et tracabilite : une recolte cree un seul lot de stock, et chaque sortie est un mouvement type.
- 0:50-1:00 : Achats, ventes, couts et rentabilite se calculent sur les memes donnees. Le pack Farm OS est offert : vous payez la plateforme, pas le secteur.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-24.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Champ au petit matin. Un exploitant marche entre deux parcelles, un carnet a la main.
- 0:08-0:22 : Carte parcellaire avec cultures et cycles. Une parcelle selectionnee affiche son historique.
- 0:22-0:36 : Saisie sur telephone au champ, hors reseau. Retour de connexion, synchronisation sans doublon.
- 0:36-0:50 : Stock d'intrants, materiel, cheptel. Une recolte qui cree un lot unique, puis un mouvement de sortie.
- 0:50-1:00 : Couts par parcelle, puis rentabilite. Retour au champ, plan large.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-24.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Ce que la parcelle a rapporte ?
- 0:08-0:22 : Le parcellaire, reference de tout.
- 0:22-0:36 : Sans reseau. Sans doublon.
- 0:36-0:50 : Une recolte, un lot.
- 0:50-1:00 : La rentabilite, par parcelle.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-24 "Farm OS — ce que la parcelle a rapporte".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ?
- 0:08-0:22 : Farm OS tient le parcellaire : chaque parcelle, sa culture, sa superficie declaree, son cycle cultural. Ce n'est pas un plan, c'est la reference de tous les calculs qui suivent.
- 0:22-0:36 : Le calendrier des travaux se remplit depuis le champ, meme sans reseau. Chaque saisie porte un identifiant unique : rien n'est compte deux fois.
- 0:36-0:50 : Intrants et stock, materiel, cheptel, recoltes et tracabilite : une recolte cree un seul lot de stock, et chaque sortie est un mouvement type.
- 0:50-1:00 : Achats, ventes, couts et rentabilite se calculent sur les memes donnees. Le pack Farm OS est offert : vous payez la plateforme, pas le secteur.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-24 "Farm OS — ce que la parcelle a rapporte".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Vous savez ce que vous avez seme. Savez-vous ce que chaque parcelle a rapporte ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-24 "Farm OS — ce que la parcelle a rapporte" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une exploitation — leopardo-rh.com/pilote
Sortie : leopardo_vid24_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-25 — Trade OS — le cout rendu, pas le prix du devis

[Ouvrir l’animatique VID-25](ANIMATIQUES_VIDEOS.html?film=VID-25)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Importateurs, exportateurs, grossistes B2B, transitaires
- **Statut de production :** Redige
- **Objectif :** Montrer le pack International Trade OS (BC-36) : sourcing et contreparties, RFQ multi-fournisseurs, offres, commandes, transport, cout rendu et aide documentaire.
- **Hook :** « « Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ? | Devis signe sur un bureau. Un conteneur en arriere-plan, flou. | Cout rendu, ou prix de vente ? |
| 0:08-0:22 | Votre marge ne se perd pas au moment de la vente. Elle se perd entre le devis et le conteneur : transport, documents, frais, et une estimation de couloir qui n'a jamais ete verifiee. | Devis, facture de transport, documents douaniers empiles. Un chiffre entoure au crayon. | Entre le devis et le conteneur. |
| 0:22-0:36 | Trade OS tient vos contreparties et votre catalogue, cote achat comme cote vente. Une meme entreprise peut importer et exporter : aucun enfermement dans un role. | Fiches contreparties, catalogue double achat/vente. Une meme entreprise sur les deux cotes. | Achat et vente, sans role impose. |
| 0:36-0:50 | Vous lancez une demande de prix a plusieurs fournisseurs, vous comparez les offres, puis vous transformez la meilleure en commande. Transport, documents et couts se rattachent a cette commande. | RFQ envoyee a trois fournisseurs, comparatif cote a cote, transformation en commande. | Comparer, puis commander. |
| 0:50-1:00 | Le cout rendu se calcule sur des donnees reelles. L'aide documentaire prepare vos pieces : elle ne remplace ni le transitaire ni la douane, elle vous fait arriver prepare. | Cout rendu calcule ligne par ligne. Puis un dossier de pieces pret a transmettre. | Prepare, pas remplace. |

**CTA :** Demander le pilote sur un flux — leopardo-rh.com/pilote

**Son :** Percussions seches et nappe synthetique, 105 BPM, tension commerciale.

**Notes :** Chiffres verifies dans le depot au 2026-11-26 : 54 routes (api/routes/modules/trade.php), 29 chemins OpenAPI /trade/, 19 tables tenant (14 migrations). Garde anti-surpromesse (public-promises-guard.yml) : dire « aide a la preparation documentaire » et « estimation indicative », jamais « dedouanement automatique », « taux officiels » ni « fournisseurs verifies ». L'IA ne fixe ni taux ni prix.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-25 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-25 - "Trade OS — le cout rendu, pas le prix du devis"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Percussions seches et nappe synthetique, 105 BPM, tension commerciale. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Importateurs, exportateurs, grossistes B2B, transitaires
OBJECTIF : Montrer le pack International Trade OS (BC-36) : sourcing et contreparties, RFQ multi-fournisseurs, offres, commandes, transport, cout rendu et aide documentaire.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ? | Devis signe sur un bureau. Un conteneur en arriere-plan, flou. | Cout rendu, ou prix de vente ? |
| 0:08-0:22 | Votre marge ne se perd pas au moment de la vente. Elle se perd entre le devis et le conteneur : transport, documents, frais, et une estimation de couloir qui n'a jamais ete verifiee. | Devis, facture de transport, documents douaniers empiles. Un chiffre entoure au crayon. | Entre le devis et le conteneur. |
| 0:22-0:36 | Trade OS tient vos contreparties et votre catalogue, cote achat comme cote vente. Une meme entreprise peut importer et exporter : aucun enfermement dans un role. | Fiches contreparties, catalogue double achat/vente. Une meme entreprise sur les deux cotes. | Achat et vente, sans role impose. |
| 0:36-0:50 | Vous lancez une demande de prix a plusieurs fournisseurs, vous comparez les offres, puis vous transformez la meilleure en commande. Transport, documents et couts se rattachent a cette commande. | RFQ envoyee a trois fournisseurs, comparatif cote a cote, transformation en commande. | Comparer, puis commander. |
| 0:50-1:00 | Le cout rendu se calcule sur des donnees reelles. L'aide documentaire prepare vos pieces : elle ne remplace ni le transitaire ni la douane, elle vous fait arriver prepare. | Cout rendu calcule ligne par ligne. Puis un dossier de pieces pret a transmettre. | Prepare, pas remplace. |

CTA FINAL : Demander le pilote sur un flux — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Chiffres verifies dans le depot au 2026-11-26 : 54 routes (api/routes/modules/trade.php), 29 chemins OpenAPI /trade/, 19 tables tenant (14 migrations). Garde anti-surpromesse (public-promises-guard.yml) : dire « aide a la preparation documentaire » et « estimation indicative », jamais « dedouanement automatique », « taux officiels » ni « fournisseurs verifies ». L'IA ne fixe ni taux ni prix.

SORTIES ATTENDUES :
- leopardo_vid25_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid25_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-25 "Trade OS — le cout rendu, pas le prix du devis".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ? »"
Plan prevu : Devis signe sur un bureau. Un conteneur en arriere-plan, flou.
Texte a l'ecran : Cout rendu, ou prix de vente ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-25 "Trade OS — le cout rendu, pas le prix du devis".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ?
- 0:08-0:22 : Votre marge ne se perd pas au moment de la vente. Elle se perd entre le devis et le conteneur : transport, documents, frais, et une estimation de couloir qui n'a jamais ete verifiee.
- 0:22-0:36 : Trade OS tient vos contreparties et votre catalogue, cote achat comme cote vente. Une meme entreprise peut importer et exporter : aucun enfermement dans un role.
- 0:36-0:50 : Vous lancez une demande de prix a plusieurs fournisseurs, vous comparez les offres, puis vous transformez la meilleure en commande. Transport, documents et couts se rattachent a cette commande.
- 0:50-1:00 : Le cout rendu se calcule sur des donnees reelles. L'aide documentaire prepare vos pieces : elle ne remplace ni le transitaire ni la douane, elle vous fait arriver prepare.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-25.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Devis signe sur un bureau. Un conteneur en arriere-plan, flou.
- 0:08-0:22 : Devis, facture de transport, documents douaniers empiles. Un chiffre entoure au crayon.
- 0:22-0:36 : Fiches contreparties, catalogue double achat/vente. Une meme entreprise sur les deux cotes.
- 0:36-0:50 : RFQ envoyee a trois fournisseurs, comparatif cote a cote, transformation en commande.
- 0:50-1:00 : Cout rendu calcule ligne par ligne. Puis un dossier de pieces pret a transmettre.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-25.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Cout rendu, ou prix de vente ?
- 0:08-0:22 : Entre le devis et le conteneur.
- 0:22-0:36 : Achat et vente, sans role impose.
- 0:36-0:50 : Comparer, puis commander.
- 0:50-1:00 : Prepare, pas remplace.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-25 "Trade OS — le cout rendu, pas le prix du devis".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ?
- 0:08-0:22 : Votre marge ne se perd pas au moment de la vente. Elle se perd entre le devis et le conteneur : transport, documents, frais, et une estimation de couloir qui n'a jamais ete verifiee.
- 0:22-0:36 : Trade OS tient vos contreparties et votre catalogue, cote achat comme cote vente. Une meme entreprise peut importer et exporter : aucun enfermement dans un role.
- 0:36-0:50 : Vous lancez une demande de prix a plusieurs fournisseurs, vous comparez les offres, puis vous transformez la meilleure en commande. Transport, documents et couts se rattachent a cette commande.
- 0:50-1:00 : Le cout rendu se calcule sur des donnees reelles. L'aide documentaire prepare vos pieces : elle ne remplace ni le transitaire ni la douane, elle vous fait arriver prepare.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-25 "Trade OS — le cout rendu, pas le prix du devis".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le devis est signe. Connaissez-vous votre cout rendu, ou seulement votre prix de vente ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-25 "Trade OS — le cout rendu, pas le prix du devis" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Daryli (entreprises.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un flux — leopardo-rh.com/pilote
Sortie : leopardo_vid25_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-33 — Livraison — la preuve, pas la promesse

[Ouvrir l’animatique VID-33](ANIMATIQUES_VIDEOS.html?film=VID-33)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Transporteurs, agences de livraison, e-commercants, restaurants qui livrent
- **Statut de production :** Redige
- **Objectif :** Montrer le module Delivery (BC-26) : tournees et arrets, preuve de livraison (POD), suivi destinataire, encaissements a la livraison (COD) reconcilies avec la comptabilite.
- **Hook :** « « Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ? | Porte d'entree, un colis depose. Le livreur repart sans rien laisser. | Prouver, ou affirmer ? |
| 0:08-0:22 | Un colis livre sans preuve, c'est une contestation qui commence. Et une contestation se regle toujours au detriment de celui qui n'a pas de trace. | Reclamation client a l'ecran. Aucune piece jointe disponible. | La contestation commence. |
| 0:22-0:36 | Le module Livraison organise la tournee : enlevements, arrets, ordre de passage, et le statut de chaque arret. | Tournee sur une carte, arrets numerotes, statuts qui changent en direct. | Chaque arret, son statut. |
| 0:36-0:50 | A chaque arret, une preuve : photo, signature, horodatage. Le colis a une trace, pas une promesse. Le destinataire suit sa livraison par un lien, et peut se desinscrire des notifications. | Photo et signature capturees. Lien de suivi ouvert cote destinataire, avec un bouton de desinscription. | Photo. Signature. Horodatage. |
| 0:50-1:00 | Les encaissements a la livraison se reconcilient avec la comptabilite. Le module est offert : vous payez la plateforme, pas le secteur. | Encaissement a la livraison, puis rapprochement comptable. | Encaisse, rapproche. |

**CTA :** Demander le pilote sur une tournee — leopardo-rh.com/pilote

**Son :** Percussions regulieres, tempo de tournee, 110 BPM.

**Notes :** Module Delivery (BC-26, api/app/Modules/Delivery) : cycle de vie verrouille par DeliveryStateMachine (created -> assigned -> picked_up -> out_for_delivery -> arrived -> delivered | failed -> returned | cancelled ; etats terminaux non rouvrables). Statuts d'arret : pending, en_route, arrived, delivered, failed, skipped. Preuve de livraison = documents ; encaissements COD = comptabilite. Ne pas afficher de delai ni de taux de reussite chiffre : le produit ne les invente pas.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-33 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-33 - "Livraison — la preuve, pas la promesse"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Percussions regulieres, tempo de tournee, 110 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Transporteurs, agences de livraison, e-commercants, restaurants qui livrent
OBJECTIF : Montrer le module Delivery (BC-26) : tournees et arrets, preuve de livraison (POD), suivi destinataire, encaissements a la livraison (COD) reconcilies avec la comptabilite.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ? | Porte d'entree, un colis depose. Le livreur repart sans rien laisser. | Prouver, ou affirmer ? |
| 0:08-0:22 | Un colis livre sans preuve, c'est une contestation qui commence. Et une contestation se regle toujours au detriment de celui qui n'a pas de trace. | Reclamation client a l'ecran. Aucune piece jointe disponible. | La contestation commence. |
| 0:22-0:36 | Le module Livraison organise la tournee : enlevements, arrets, ordre de passage, et le statut de chaque arret. | Tournee sur une carte, arrets numerotes, statuts qui changent en direct. | Chaque arret, son statut. |
| 0:36-0:50 | A chaque arret, une preuve : photo, signature, horodatage. Le colis a une trace, pas une promesse. Le destinataire suit sa livraison par un lien, et peut se desinscrire des notifications. | Photo et signature capturees. Lien de suivi ouvert cote destinataire, avec un bouton de desinscription. | Photo. Signature. Horodatage. |
| 0:50-1:00 | Les encaissements a la livraison se reconcilient avec la comptabilite. Le module est offert : vous payez la plateforme, pas le secteur. | Encaissement a la livraison, puis rapprochement comptable. | Encaisse, rapproche. |

CTA FINAL : Demander le pilote sur une tournee — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Module Delivery (BC-26, api/app/Modules/Delivery) : cycle de vie verrouille par DeliveryStateMachine (created -> assigned -> picked_up -> out_for_delivery -> arrived -> delivered | failed -> returned | cancelled ; etats terminaux non rouvrables). Statuts d'arret : pending, en_route, arrived, delivered, failed, skipped. Preuve de livraison = documents ; encaissements COD = comptabilite. Ne pas afficher de delai ni de taux de reussite chiffre : le produit ne les invente pas.

SORTIES ATTENDUES :
- leopardo_vid33_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid33_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-33 "Livraison — la preuve, pas la promesse".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ? »"
Plan prevu : Porte d'entree, un colis depose. Le livreur repart sans rien laisser.
Texte a l'ecran : Prouver, ou affirmer ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-33 "Livraison — la preuve, pas la promesse".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ?
- 0:08-0:22 : Un colis livre sans preuve, c'est une contestation qui commence. Et une contestation se regle toujours au detriment de celui qui n'a pas de trace.
- 0:22-0:36 : Le module Livraison organise la tournee : enlevements, arrets, ordre de passage, et le statut de chaque arret.
- 0:36-0:50 : A chaque arret, une preuve : photo, signature, horodatage. Le colis a une trace, pas une promesse. Le destinataire suit sa livraison par un lien, et peut se desinscrire des notifications.
- 0:50-1:00 : Les encaissements a la livraison se reconcilient avec la comptabilite. Le module est offert : vous payez la plateforme, pas le secteur.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-33.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Porte d'entree, un colis depose. Le livreur repart sans rien laisser.
- 0:08-0:22 : Reclamation client a l'ecran. Aucune piece jointe disponible.
- 0:22-0:36 : Tournee sur une carte, arrets numerotes, statuts qui changent en direct.
- 0:36-0:50 : Photo et signature capturees. Lien de suivi ouvert cote destinataire, avec un bouton de desinscription.
- 0:50-1:00 : Encaissement a la livraison, puis rapprochement comptable.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-33.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Prouver, ou affirmer ?
- 0:08-0:22 : La contestation commence.
- 0:22-0:36 : Chaque arret, son statut.
- 0:36-0:50 : Photo. Signature. Horodatage.
- 0:50-1:00 : Encaisse, rapproche.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-33 "Livraison — la preuve, pas la promesse".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ?
- 0:08-0:22 : Un colis livre sans preuve, c'est une contestation qui commence. Et une contestation se regle toujours au detriment de celui qui n'a pas de trace.
- 0:22-0:36 : Le module Livraison organise la tournee : enlevements, arrets, ordre de passage, et le statut de chaque arret.
- 0:36-0:50 : A chaque arret, une preuve : photo, signature, horodatage. Le colis a une trace, pas une promesse. Le destinataire suit sa livraison par un lien, et peut se desinscrire des notifications.
- 0:50-1:00 : Les encaissements a la livraison se reconcilient avec la comptabilite. Le module est offert : vous payez la plateforme, pas le secteur.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-33 "Livraison — la preuve, pas la promesse".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le colis est livre. Pouvez-vous le prouver, ou seulement l'affirmer ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-33 "Livraison — la preuve, pas la promesse" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une tournee — leopardo-rh.com/pilote
Sortie : leopardo_vid33_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-34 — Bibliotheque — le catalogue qui ne ment pas

[Ouvrir l’animatique VID-34](ANIMATIQUES_VIDEOS.html?film=VID-34)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Etablissements de formation, entreprises, organisations qui diffusent des ressources
- **Statut de production :** Redige
- **Objectif :** Montrer le module Library : catalogue de ressources numeriques (livres, ebooks, guides, manuels, rapports, articles), modeles d'acces, achat a l'unite, progression de lecture et recherche par le sens.
- **Hook :** « « Combien de ressources de votre catalogue sont encore accessibles, et a qui ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Combien de ressources de votre catalogue sont encore accessibles, et a qui ? | Rayonnage, puis un tableur de catalogue avec des lignes grisees. | Accessibles, et a qui ? |
| 0:08-0:22 | Un catalogue qui vit dans un tableur finit toujours par mentir : un lien mort, un acces oublie, une ressource retiree que personne n'a signalee. | Lien qui ne s'ouvre pas. Un acces accorde a un compte parti depuis un an. | Le catalogue finit par mentir. |
| 0:22-0:36 | La Bibliotheque tient le catalogue : livres, ebooks, guides, manuels, rapports, articles, ranges par categorie et par collection. | Catalogue organise par categorie et collection. Recherche par titre. | Range, pas empile. |
| 0:36-0:50 | Chaque ressource a son modele d'acces : libre, lecture seule, achat a l'unite, inclus dans un abonnement, ou prive a votre organisation. Le droit suit la ressource, pas la personne. | Fiche ressource avec son modele d'acces. Un changement de modele s'applique a tous les lecteurs. | Le droit suit la ressource. |
| 0:50-1:00 | Le lecteur reprend ou il s'est arrete, et la recherche retrouve une ressource par son sens, pas seulement par son titre. La Bibliotheque est offerte. | Progression de lecture reprise. Recherche par sens qui trouve un document au titre different. | Reprendre. Retrouver. |

**CTA :** Demander le pilote sur un catalogue — leopardo-rh.com/pilote

**Son :** Nappe douce, piano discret, 90 BPM.

**Notes :** Module Library (api/app/Modules/Library) : types de document book, ebook, guide, manual, report, article ; modeles d'acces free, read_only, purchase, subscription, private (LibraryAccessModel). L'achat a l'unite reutilise le paiement Leopardo. La recherche est semantique (LibrarySemanticScorer). Ne pas promettre de pret physique ni de gestion d'emprunteurs : le module gere des ressources numeriques, pas des ouvrages papier.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-34 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-34 - "Bibliotheque — le catalogue qui ne ment pas"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Nappe douce, piano discret, 90 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Etablissements de formation, entreprises, organisations qui diffusent des ressources
OBJECTIF : Montrer le module Library : catalogue de ressources numeriques (livres, ebooks, guides, manuels, rapports, articles), modeles d'acces, achat a l'unite, progression de lecture et recherche par le sens.
ACCROCHE (0-3 s, doit tenir sans son) : "« Combien de ressources de votre catalogue sont encore accessibles, et a qui ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Combien de ressources de votre catalogue sont encore accessibles, et a qui ? | Rayonnage, puis un tableur de catalogue avec des lignes grisees. | Accessibles, et a qui ? |
| 0:08-0:22 | Un catalogue qui vit dans un tableur finit toujours par mentir : un lien mort, un acces oublie, une ressource retiree que personne n'a signalee. | Lien qui ne s'ouvre pas. Un acces accorde a un compte parti depuis un an. | Le catalogue finit par mentir. |
| 0:22-0:36 | La Bibliotheque tient le catalogue : livres, ebooks, guides, manuels, rapports, articles, ranges par categorie et par collection. | Catalogue organise par categorie et collection. Recherche par titre. | Range, pas empile. |
| 0:36-0:50 | Chaque ressource a son modele d'acces : libre, lecture seule, achat a l'unite, inclus dans un abonnement, ou prive a votre organisation. Le droit suit la ressource, pas la personne. | Fiche ressource avec son modele d'acces. Un changement de modele s'applique a tous les lecteurs. | Le droit suit la ressource. |
| 0:50-1:00 | Le lecteur reprend ou il s'est arrete, et la recherche retrouve une ressource par son sens, pas seulement par son titre. La Bibliotheque est offerte. | Progression de lecture reprise. Recherche par sens qui trouve un document au titre different. | Reprendre. Retrouver. |

CTA FINAL : Demander le pilote sur un catalogue — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Module Library (api/app/Modules/Library) : types de document book, ebook, guide, manual, report, article ; modeles d'acces free, read_only, purchase, subscription, private (LibraryAccessModel). L'achat a l'unite reutilise le paiement Leopardo. La recherche est semantique (LibrarySemanticScorer). Ne pas promettre de pret physique ni de gestion d'emprunteurs : le module gere des ressources numeriques, pas des ouvrages papier.

SORTIES ATTENDUES :
- leopardo_vid34_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid34_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-34 "Bibliotheque — le catalogue qui ne ment pas".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Combien de ressources de votre catalogue sont encore accessibles, et a qui ? »"
Plan prevu : Rayonnage, puis un tableur de catalogue avec des lignes grisees.
Texte a l'ecran : Accessibles, et a qui ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-34 "Bibliotheque — le catalogue qui ne ment pas".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Combien de ressources de votre catalogue sont encore accessibles, et a qui ?
- 0:08-0:22 : Un catalogue qui vit dans un tableur finit toujours par mentir : un lien mort, un acces oublie, une ressource retiree que personne n'a signalee.
- 0:22-0:36 : La Bibliotheque tient le catalogue : livres, ebooks, guides, manuels, rapports, articles, ranges par categorie et par collection.
- 0:36-0:50 : Chaque ressource a son modele d'acces : libre, lecture seule, achat a l'unite, inclus dans un abonnement, ou prive a votre organisation. Le droit suit la ressource, pas la personne.
- 0:50-1:00 : Le lecteur reprend ou il s'est arrete, et la recherche retrouve une ressource par son sens, pas seulement par son titre. La Bibliotheque est offerte.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-34.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Rayonnage, puis un tableur de catalogue avec des lignes grisees.
- 0:08-0:22 : Lien qui ne s'ouvre pas. Un acces accorde a un compte parti depuis un an.
- 0:22-0:36 : Catalogue organise par categorie et collection. Recherche par titre.
- 0:36-0:50 : Fiche ressource avec son modele d'acces. Un changement de modele s'applique a tous les lecteurs.
- 0:50-1:00 : Progression de lecture reprise. Recherche par sens qui trouve un document au titre different.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-34.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Accessibles, et a qui ?
- 0:08-0:22 : Le catalogue finit par mentir.
- 0:22-0:36 : Range, pas empile.
- 0:36-0:50 : Le droit suit la ressource.
- 0:50-1:00 : Reprendre. Retrouver.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-34 "Bibliotheque — le catalogue qui ne ment pas".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Combien de ressources de votre catalogue sont encore accessibles, et a qui ?
- 0:08-0:22 : Un catalogue qui vit dans un tableur finit toujours par mentir : un lien mort, un acces oublie, une ressource retiree que personne n'a signalee.
- 0:22-0:36 : La Bibliotheque tient le catalogue : livres, ebooks, guides, manuels, rapports, articles, ranges par categorie et par collection.
- 0:36-0:50 : Chaque ressource a son modele d'acces : libre, lecture seule, achat a l'unite, inclus dans un abonnement, ou prive a votre organisation. Le droit suit la ressource, pas la personne.
- 0:50-1:00 : Le lecteur reprend ou il s'est arrete, et la recherche retrouve une ressource par son sens, pas seulement par son titre. La Bibliotheque est offerte.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-34 "Bibliotheque — le catalogue qui ne ment pas".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Combien de ressources de votre catalogue sont encore accessibles, et a qui ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-34 "Bibliotheque — le catalogue qui ne ment pas" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un catalogue — leopardo-rh.com/pilote
Sortie : leopardo_vid34_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-35 — Flotte et cameras — l'echeance et l'acces

[Ouvrir l’animatique VID-35](ANIMATIQUES_VIDEOS.html?film=VID-35)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Entreprises avec parc de vehicules, sites a superviser, gestionnaires de flotte
- **Statut de production :** Redige
- **Objectif :** Montrer les modules Fleet et Cameras : vehicules et affectations, echeances (assurance, controle technique) et alertes, cameras IP supervisees avec acces a duree limitee et journalise, alertes dedupliquees.
- **Hook :** « « Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ? | Vehicule a l'arret, capot ouvert. Un papier d'assurance perime sur le pare-brise. | A quelle date l'avez-vous su ? |
| 0:08-0:22 | Un vehicule qui tombe en panne, c'est une tournee qui s'arrete. Une camera muette, c'est un doute qui reste. Dans les deux cas, le cout n'est pas l'equipement : c'est le delai avant que quelqu'un le sache. | Tournee interrompue. Puis un ecran de camera noir, sans alerte. | Le cout, c'est le delai. |
| 0:22-0:36 | La Flotte tient chaque vehicule : immatriculation, marque, kilometrage, affectation a un chauffeur et a un site. Assurance et controle technique ont une echeance, et l'alerte part avant la date. | Fiche vehicule complete. Echeances listees, une alerte qui part trois semaines avant. | L'alerte part avant. |
| 0:36-0:50 | Les cameras IP se declarent, se supervisent et se consultent par un lien d'acces a duree limitee. Chaque acces est journalise. | Declaration d'une camera, supervision, lien d'acces qui expire. Journal d'acces qui se remplit. | Un lien qui expire. Un acces journalise. |
| 0:50-1:00 | Les alertes se dedupliquent : une rafale de mouvement ne produit qu'une alerte. Flotte et Cameras sont offerts : vous payez la plateforme, pas le secteur. | Rafale de mouvements, puis une seule alerte. Retour au parc de vehicules. | Une rafale, une alerte. |

**CTA :** Demander le pilote sur un parc — leopardo-rh.com/pilote

**Son :** Basse reguliere, nappe tendue, 100 BPM.

**Notes :** Modules Fleet (api/app/Modules/Fleet) et Cameras (api/app/Modules/Cameras). Fleet : Vehicle (immatriculation, marque, kilometrage, assurance, controle technique, affectation chauffeur/site), VehicleAlert, VehicleMaintenance, VehicleTrip. Cameras : Camera (rtsp_url chiffre en base), CameraAccessToken (lien a duree limitee), CameraAccessLog (journal des acces), CameraAlert (types motion, person, vehicle, line_crossing, tamper ; severites info, warning, high, critical ; cycle open -> acknowledged -> resolved ; dedupliquee par alert_key unique par tenant). Ne pas afficher de flux video reel d'un site client : utiliser un flux de demonstration.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-35 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-35 - "Flotte et cameras — l'echeance et l'acces"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Basse reguliere, nappe tendue, 100 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Entreprises avec parc de vehicules, sites a superviser, gestionnaires de flotte
OBJECTIF : Montrer les modules Fleet et Cameras : vehicules et affectations, echeances (assurance, controle technique) et alertes, cameras IP supervisees avec acces a duree limitee et journalise, alertes dedupliquees.
ACCROCHE (0-3 s, doit tenir sans son) : "« Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ? | Vehicule a l'arret, capot ouvert. Un papier d'assurance perime sur le pare-brise. | A quelle date l'avez-vous su ? |
| 0:08-0:22 | Un vehicule qui tombe en panne, c'est une tournee qui s'arrete. Une camera muette, c'est un doute qui reste. Dans les deux cas, le cout n'est pas l'equipement : c'est le delai avant que quelqu'un le sache. | Tournee interrompue. Puis un ecran de camera noir, sans alerte. | Le cout, c'est le delai. |
| 0:22-0:36 | La Flotte tient chaque vehicule : immatriculation, marque, kilometrage, affectation a un chauffeur et a un site. Assurance et controle technique ont une echeance, et l'alerte part avant la date. | Fiche vehicule complete. Echeances listees, une alerte qui part trois semaines avant. | L'alerte part avant. |
| 0:36-0:50 | Les cameras IP se declarent, se supervisent et se consultent par un lien d'acces a duree limitee. Chaque acces est journalise. | Declaration d'une camera, supervision, lien d'acces qui expire. Journal d'acces qui se remplit. | Un lien qui expire. Un acces journalise. |
| 0:50-1:00 | Les alertes se dedupliquent : une rafale de mouvement ne produit qu'une alerte. Flotte et Cameras sont offerts : vous payez la plateforme, pas le secteur. | Rafale de mouvements, puis une seule alerte. Retour au parc de vehicules. | Une rafale, une alerte. |

CTA FINAL : Demander le pilote sur un parc — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Modules Fleet (api/app/Modules/Fleet) et Cameras (api/app/Modules/Cameras). Fleet : Vehicle (immatriculation, marque, kilometrage, assurance, controle technique, affectation chauffeur/site), VehicleAlert, VehicleMaintenance, VehicleTrip. Cameras : Camera (rtsp_url chiffre en base), CameraAccessToken (lien a duree limitee), CameraAccessLog (journal des acces), CameraAlert (types motion, person, vehicle, line_crossing, tamper ; severites info, warning, high, critical ; cycle open -> acknowledged -> resolved ; dedupliquee par alert_key unique par tenant). Ne pas afficher de flux video reel d'un site client : utiliser un flux de demonstration.

SORTIES ATTENDUES :
- leopardo_vid35_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid35_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-35 "Flotte et cameras — l'echeance et l'acces".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ? »"
Plan prevu : Vehicule a l'arret, capot ouvert. Un papier d'assurance perime sur le pare-brise.
Texte a l'ecran : A quelle date l'avez-vous su ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-35 "Flotte et cameras — l'echeance et l'acces".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ?
- 0:08-0:22 : Un vehicule qui tombe en panne, c'est une tournee qui s'arrete. Une camera muette, c'est un doute qui reste. Dans les deux cas, le cout n'est pas l'equipement : c'est le delai avant que quelqu'un le sache.
- 0:22-0:36 : La Flotte tient chaque vehicule : immatriculation, marque, kilometrage, affectation a un chauffeur et a un site. Assurance et controle technique ont une echeance, et l'alerte part avant la date.
- 0:36-0:50 : Les cameras IP se declarent, se supervisent et se consultent par un lien d'acces a duree limitee. Chaque acces est journalise.
- 0:50-1:00 : Les alertes se dedupliquent : une rafale de mouvement ne produit qu'une alerte. Flotte et Cameras sont offerts : vous payez la plateforme, pas le secteur.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-35.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Vehicule a l'arret, capot ouvert. Un papier d'assurance perime sur le pare-brise.
- 0:08-0:22 : Tournee interrompue. Puis un ecran de camera noir, sans alerte.
- 0:22-0:36 : Fiche vehicule complete. Echeances listees, une alerte qui part trois semaines avant.
- 0:36-0:50 : Declaration d'une camera, supervision, lien d'acces qui expire. Journal d'acces qui se remplit.
- 0:50-1:00 : Rafale de mouvements, puis une seule alerte. Retour au parc de vehicules.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-35.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : A quelle date l'avez-vous su ?
- 0:08-0:22 : Le cout, c'est le delai.
- 0:22-0:36 : L'alerte part avant.
- 0:36-0:50 : Un lien qui expire. Un acces journalise.
- 0:50-1:00 : Une rafale, une alerte.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-35 "Flotte et cameras — l'echeance et l'acces".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ?
- 0:08-0:22 : Un vehicule qui tombe en panne, c'est une tournee qui s'arrete. Une camera muette, c'est un doute qui reste. Dans les deux cas, le cout n'est pas l'equipement : c'est le delai avant que quelqu'un le sache.
- 0:22-0:36 : La Flotte tient chaque vehicule : immatriculation, marque, kilometrage, affectation a un chauffeur et a un site. Assurance et controle technique ont une echeance, et l'alerte part avant la date.
- 0:36-0:50 : Les cameras IP se declarent, se supervisent et se consultent par un lien d'acces a duree limitee. Chaque acces est journalise.
- 0:50-1:00 : Les alertes se dedupliquent : une rafale de mouvement ne produit qu'une alerte. Flotte et Cameras sont offerts : vous payez la plateforme, pas le secteur.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-35 "Flotte et cameras — l'echeance et l'acces".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Un controle technique oublie : combien de jours d'immobilisation, et a quelle date l'avez-vous su ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-35 "Flotte et cameras — l'echeance et l'acces" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un parc — leopardo-rh.com/pilote
Sortie : leopardo_vid35_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-36 — Retail — l'ecart de caisse calcule, pas raconte

[Ouvrir l’animatique VID-36](ANIMATIQUES_VIDEOS.html?film=VID-36)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Commercants, boutiques, superettes, e-commercants, gerants de point de vente
- **Statut de production :** Redige
- **Objectif :** Montrer le module Retail (BC-17) : caisse POS avec session et cloture, stock tenu par mouvements traces, commandes en ligne et vitrine publique Tijaroq, rapports de vente. Leopardo reste le nom de la suite professionnelle.
- **Hook :** « « La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ? | Boutique en fin de journee, tiroir-caisse ouvert, un gerant qui compte. | Calcule, ou explique ? |
| 0:08-0:22 | La caisse dit une chose, le stock une autre. A la fin du mois, personne ne sait qui a raison, et l'ecart se raconte au lieu de se calculer. | Ticket de caisse, puis fiche de stock. Deux chiffres differents pour le meme article. | Qui a raison ? |
| 0:22-0:36 | La caisse ouvre une session, encaisse, imprime le ticket, et ferme sur un ecart calcule. Pas un ecart raconte. | Ouverture de session, encaissement, ticket, cloture avec ecart affiche. | Un ecart calcule. |
| 0:36-0:50 | Chaque vente decremente le stock. Chaque entree, chaque perte, chaque transfert laisse un mouvement trace : le stock ne peut pas devenir negatif. | Mouvements de stock listes avec leur type. Une tentative de sortie impossible sur stock nul. | Un mouvement trace. |
| 0:50-1:00 | La boutique en ligne vend le meme catalogue, et la vitrine publique Tijaroq ne presente que les vendeurs qui l'ont activee. Leopardo reste votre espace de gestion professionnel. | Boutique en ligne sur le meme catalogue avec l'identite visuelle Tijaroq. Vendeurs actifs seulement; Leopardo reste visible dans l'espace professionnel. | Tijaroq pour vos clients. Leopardo pour votre gestion. |

**CTA :** Demander le pilote sur un point de vente — leopardo-rh.com/pilote

**Son :** Percussions seches, tempo de comptoir, 108 BPM.

**Notes :** Module Retail (BC-17, api/app/Modules/Retail). POS : RetailPosSession (statut open/closed, une seule session ouverte par emplacement), RetailOrder (source pos/online, statut draft/completed/cancelled), RetailPaymentMethod (cash, card, mobile, online), RetailPosRefund. Stock : RetailStockService est le point d'ecriture UNIQUE, chaque mouvement est un RetailInventoryMovement (reason_code purchase, sale, adjustment, return, transfer_in, transfer_out, loss) ; le stock n'est JAMAIS negatif ; cout moyen pondere (avg_cost_minor) alimente par les entrees. En ligne : RetailFulfillmentStatus (pending, confirmed, ready, shipped, delivered, cancelled), checkout invite avec cle d'idempotence. Marketplace : RetailMarketplaceService agrege uniquement les vendeurs opt-in (boutique activee + feature retail + company valide) ; aucune quantite de stock n'est exposee publiquement, seulement available: bool. Rapports : RetailReportService (ventes, top produits, clotures de caisse, valorisation du stock avec cost_source average|catalog). Ne pas afficher de chiffre de vente, de marge ni de taux : le produit ne les invente pas.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-36 a partir du script ci-dessous, sans rien inventer.


IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-36 - "Retail — l'ecart de caisse calcule, pas raconte"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Percussions seches, tempo de comptoir, 108 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Commercants, boutiques, superettes, e-commercants, gerants de point de vente
OBJECTIF : Montrer le module Retail (BC-17) : caisse POS avec session et cloture, stock tenu par mouvements traces, commandes en ligne et vitrine publique Tijaroq, rapports de vente.
ACCROCHE (0-3 s, doit tenir sans son) : "« La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ? | Boutique en fin de journee, tiroir-caisse ouvert, un gerant qui compte. | Calcule, ou explique ? |
| 0:08-0:22 | La caisse dit une chose, le stock une autre. A la fin du mois, personne ne sait qui a raison, et l'ecart se raconte au lieu de se calculer. | Ticket de caisse, puis fiche de stock. Deux chiffres differents pour le meme article. | Qui a raison ? |
| 0:22-0:36 | La caisse ouvre une session, encaisse, imprime le ticket, et ferme sur un ecart calcule. Pas un ecart raconte. | Ouverture de session, encaissement, ticket, cloture avec ecart affiche. | Un ecart calcule. |
| 0:36-0:50 | Chaque vente decremente le stock. Chaque entree, chaque perte, chaque transfert laisse un mouvement trace : le stock ne peut pas devenir negatif. | Mouvements de stock listes avec leur type. Une tentative de sortie impossible sur stock nul. | Un mouvement trace. |
| 0:50-1:00 | La boutique en ligne vend le meme catalogue, et la vitrine publique Tijaroq ne presente que les vendeurs qui l'ont activee. Leopardo reste votre espace de gestion professionnel. | Boutique en ligne sur le meme catalogue avec l'identite visuelle Tijaroq. Vendeurs actifs seulement; Leopardo reste visible dans l'espace professionnel. | Tijaroq pour vos clients. Leopardo pour votre gestion. |

CTA FINAL : Demander le pilote sur un point de vente — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Module Retail (BC-17, api/app/Modules/Retail). POS : RetailPosSession (statut open/closed, une seule session ouverte par emplacement), RetailOrder (source pos/online, statut draft/completed/cancelled), RetailPaymentMethod (cash, card, mobile, online), RetailPosRefund. Stock : RetailStockService est le point d'ecriture UNIQUE, chaque mouvement est un RetailInventoryMovement (reason_code purchase, sale, adjustment, return, transfer_in, transfer_out, loss) ; le stock n'est JAMAIS negatif ; cout moyen pondere (avg_cost_minor) alimente par les entrees. En ligne : RetailFulfillmentStatus (pending, confirmed, ready, shipped, delivered, cancelled), checkout invite avec cle d'idempotence. Marketplace : RetailMarketplaceService agrege uniquement les vendeurs opt-in (boutique activee + feature retail + company valide) ; aucune quantite de stock n'est exposee publiquement, seulement available: bool. Rapports : RetailReportService (ventes, top produits, clotures de caisse, valorisation du stock avec cost_source average|catalog). Ne pas afficher de chiffre de vente, de marge ni de taux : le produit ne les invente pas.

SORTIES ATTENDUES :
- leopardo_vid36_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid36_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-36 "Retail — l'ecart de caisse calcule, pas raconte".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ? »"
Plan prevu : Boutique en fin de journee, tiroir-caisse ouvert, un gerant qui compte.
Texte a l'ecran : Calcule, ou explique ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-36 "Retail — l'ecart de caisse calcule, pas raconte".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ?
- 0:08-0:22 : La caisse dit une chose, le stock une autre. A la fin du mois, personne ne sait qui a raison, et l'ecart se raconte au lieu de se calculer.
- 0:22-0:36 : La caisse ouvre une session, encaisse, imprime le ticket, et ferme sur un ecart calcule. Pas un ecart raconte.
- 0:36-0:50 : Chaque vente decremente le stock. Chaque entree, chaque perte, chaque transfert laisse un mouvement trace : le stock ne peut pas devenir negatif.
- 0:50-1:00 : La boutique en ligne vend le meme catalogue, et la vitrine publique Tijaroq ne presente que les vendeurs qui l'ont activee. Leopardo reste votre espace de gestion professionnel.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-36.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Boutique en fin de journee, tiroir-caisse ouvert, un gerant qui compte.
- 0:08-0:22 : Ticket de caisse, puis fiche de stock. Deux chiffres differents pour le meme article.
- 0:22-0:36 : Ouverture de session, encaissement, ticket, cloture avec ecart affiche.
- 0:36-0:50 : Mouvements de stock listes avec leur type. Une tentative de sortie impossible sur stock nul.
- 0:50-1:00 : Boutique en ligne sur le meme catalogue avec l'identite visuelle Tijaroq. Vendeurs actifs seulement; Leopardo reste visible dans l'espace professionnel.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-36.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Calcule, ou explique ?
- 0:08-0:22 : Qui a raison ?
- 0:22-0:36 : Un ecart calcule.
- 0:36-0:50 : Un mouvement trace.
- 0:50-1:00 : Tijaroq pour vos clients. Leopardo pour votre gestion.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-36 "Retail — l'ecart de caisse calcule, pas raconte".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ?
- 0:08-0:22 : La caisse dit une chose, le stock une autre. A la fin du mois, personne ne sait qui a raison, et l'ecart se raconte au lieu de se calculer.
- 0:22-0:36 : La caisse ouvre une session, encaisse, imprime le ticket, et ferme sur un ecart calcule. Pas un ecart raconte.
- 0:36-0:50 : Chaque vente decremente le stock. Chaque entree, chaque perte, chaque transfert laisse un mouvement trace : le stock ne peut pas devenir negatif.
- 0:50-1:00 : La boutique en ligne vend le meme catalogue, et la vitrine publique Tijaroq ne presente que les vendeurs qui l'ont activee. Leopardo reste votre espace de gestion professionnel.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-36 "Retail — l'ecart de caisse calcule, pas raconte".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« La caisse ferme. L'ecart, vous le calculez ou vous l'expliquez ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-36 "Retail — l'ecart de caisse calcule, pas raconte" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Tijaroq (marche.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un point de vente — leopardo-rh.com/pilote
Sortie : leopardo_vid36_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-37 — Cagnottes — la collecte verifiable

[Ouvrir l’animatique VID-37](ANIMATIQUES_VIDEOS.html?film=VID-37)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Associations, ONG, mutuelles, ecoles, entreprises citoyennes, collectifs
- **Statut de production :** Redige
- **Objectif :** Montrer le module Fundraising : cagnotte publiee par lien court, contributions par carte et mobile money, suivi de la collecte, reversement au beneficiaire.
- **Hook :** « « La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ? | Salle associative, un carnet de dons, un telephone avec des messages. Une table de comptage. | Don par don ? |
| 0:08-0:22 | Une collecte qui vit dans un carnet et un telephone, personne ne peut la verifier. Et une collecte qu'on ne peut pas verifier ne se redemande pas. | Carnet annote, messages WhatsApp, especes non comptees. Puis un donateur qui hesite. | Non verifiable, non renouvelable. |
| 0:22-0:36 | La cagnotte se publie par un lien court. On le partage sur WhatsApp, sur les reseaux, ou par un QR code. Donner ne demande aucun compte. | Lien court cree, partage, QR code scanne. Un don effectue sans creation de compte. | Donner sans compte. |
| 0:36-0:50 | Les contributions arrivent par carte ou par mobile money. Le montant est borne par la cagnotte, et le don peut rester anonyme. Le responsable confirme aussi les dons en especes ou par virement. | Paiement carte et mobile money. Un don anonyme. Saisie manuelle d'un don en especes. | Carte, mobile money, especes. |
| 0:50-1:00 | Le solde se reverse au beneficiaire, par mobile money ou par virement, avec une trace de chaque etape. Le pack Cagnottes solidaires est offert. | Reversement effectue, trace datee a chaque etape. Recu consultable. | Chaque etape tracee. |

**CTA :** Demander le pilote sur une collecte — leopardo-rh.com/pilote

**Son :** Nappe chaleureuse, cordes discretes, 92 BPM.

**Notes :** Module Fundraising (api/app/Modules/Fundraising, spec docs/specifications/SOLUTION_FUNDRAISING.md). Cagnotte : Fundraiser (slug public stable, categorie medical/education/emergency/community/project/other, objectif, montants suggeres, fenetre de collecte starts_at..ends_at, statut draft/active/paused/completed/closed/cancelled). Contributions : ContributionMethod (card, mobile_money, bank_transfer, cash), ContributionStatus (pending, completed, failed, refunded) ; passerelles Stripe (carte), CinetPay / PayDunya / Pvit (mobile money), et confirmation manuelle des especes / virements par le responsable. Reversements : FundraisingPayout (method mobile_money ou bank_transfer, statut requested/processing/paid/failed/cancelled). Reglages : methodes activees, montants min/max, anonymat, messages, affichage des soutiens. IMPORTANT : le recu fiscal automatique n'existe pas encore (mentionne 'recu phase 2' dans le code) : ne jamais promettre que les recus partent seuls. Ne pas afficher de montant collecte reel ni de nombre de donateurs : donnees de demonstration uniquement.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-37 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-37 - "Cagnottes — la collecte verifiable"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Nappe chaleureuse, cordes discretes, 92 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Associations, ONG, mutuelles, ecoles, entreprises citoyennes, collectifs
OBJECTIF : Montrer le module Fundraising : cagnotte publiee par lien court, contributions par carte et mobile money, suivi de la collecte, reversement au beneficiaire.
ACCROCHE (0-3 s, doit tenir sans son) : "« La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ? | Salle associative, un carnet de dons, un telephone avec des messages. Une table de comptage. | Don par don ? |
| 0:08-0:22 | Une collecte qui vit dans un carnet et un telephone, personne ne peut la verifier. Et une collecte qu'on ne peut pas verifier ne se redemande pas. | Carnet annote, messages WhatsApp, especes non comptees. Puis un donateur qui hesite. | Non verifiable, non renouvelable. |
| 0:22-0:36 | La cagnotte se publie par un lien court. On le partage sur WhatsApp, sur les reseaux, ou par un QR code. Donner ne demande aucun compte. | Lien court cree, partage, QR code scanne. Un don effectue sans creation de compte. | Donner sans compte. |
| 0:36-0:50 | Les contributions arrivent par carte ou par mobile money. Le montant est borne par la cagnotte, et le don peut rester anonyme. Le responsable confirme aussi les dons en especes ou par virement. | Paiement carte et mobile money. Un don anonyme. Saisie manuelle d'un don en especes. | Carte, mobile money, especes. |
| 0:50-1:00 | Le solde se reverse au beneficiaire, par mobile money ou par virement, avec une trace de chaque etape. Le pack Cagnottes solidaires est offert. | Reversement effectue, trace datee a chaque etape. Recu consultable. | Chaque etape tracee. |

CTA FINAL : Demander le pilote sur une collecte — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Module Fundraising (api/app/Modules/Fundraising, spec docs/specifications/SOLUTION_FUNDRAISING.md). Cagnotte : Fundraiser (slug public stable, categorie medical/education/emergency/community/project/other, objectif, montants suggeres, fenetre de collecte starts_at..ends_at, statut draft/active/paused/completed/closed/cancelled). Contributions : ContributionMethod (card, mobile_money, bank_transfer, cash), ContributionStatus (pending, completed, failed, refunded) ; passerelles Stripe (carte), CinetPay / PayDunya / Pvit (mobile money), et confirmation manuelle des especes / virements par le responsable. Reversements : FundraisingPayout (method mobile_money ou bank_transfer, statut requested/processing/paid/failed/cancelled). Reglages : methodes activees, montants min/max, anonymat, messages, affichage des soutiens. IMPORTANT : le recu fiscal automatique n'existe pas encore (mentionne 'recu phase 2' dans le code) : ne jamais promettre que les recus partent seuls. Ne pas afficher de montant collecte reel ni de nombre de donateurs : donnees de demonstration uniquement.

SORTIES ATTENDUES :
- leopardo_vid37_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid37_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-37 "Cagnottes — la collecte verifiable".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ? »"
Plan prevu : Salle associative, un carnet de dons, un telephone avec des messages. Une table de comptage.
Texte a l'ecran : Don par don ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-37 "Cagnottes — la collecte verifiable".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ?
- 0:08-0:22 : Une collecte qui vit dans un carnet et un telephone, personne ne peut la verifier. Et une collecte qu'on ne peut pas verifier ne se redemande pas.
- 0:22-0:36 : La cagnotte se publie par un lien court. On le partage sur WhatsApp, sur les reseaux, ou par un QR code. Donner ne demande aucun compte.
- 0:36-0:50 : Les contributions arrivent par carte ou par mobile money. Le montant est borne par la cagnotte, et le don peut rester anonyme. Le responsable confirme aussi les dons en especes ou par virement.
- 0:50-1:00 : Le solde se reverse au beneficiaire, par mobile money ou par virement, avec une trace de chaque etape. Le pack Cagnottes solidaires est offert.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-37.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Salle associative, un carnet de dons, un telephone avec des messages. Une table de comptage.
- 0:08-0:22 : Carnet annote, messages WhatsApp, especes non comptees. Puis un donateur qui hesite.
- 0:22-0:36 : Lien court cree, partage, QR code scanne. Un don effectue sans creation de compte.
- 0:36-0:50 : Paiement carte et mobile money. Un don anonyme. Saisie manuelle d'un don en especes.
- 0:50-1:00 : Reversement effectue, trace datee a chaque etape. Recu consultable.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-37.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Don par don ?
- 0:08-0:22 : Non verifiable, non renouvelable.
- 0:22-0:36 : Donner sans compte.
- 0:36-0:50 : Carte, mobile money, especes.
- 0:50-1:00 : Chaque etape tracee.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-37 "Cagnottes — la collecte verifiable".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ?
- 0:08-0:22 : Une collecte qui vit dans un carnet et un telephone, personne ne peut la verifier. Et une collecte qu'on ne peut pas verifier ne se redemande pas.
- 0:22-0:36 : La cagnotte se publie par un lien court. On le partage sur WhatsApp, sur les reseaux, ou par un QR code. Donner ne demande aucun compte.
- 0:36-0:50 : Les contributions arrivent par carte ou par mobile money. Le montant est borne par la cagnotte, et le don peut rester anonyme. Le responsable confirme aussi les dons en especes ou par virement.
- 0:50-1:00 : Le solde se reverse au beneficiaire, par mobile money ou par virement, avec une trace de chaque etape. Le pack Cagnottes solidaires est offert.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-37 "Cagnottes — la collecte verifiable".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« La collecte est close. Pouvez-vous montrer, don par don, ou l'argent est alle ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-37 "Cagnottes — la collecte verifiable" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une collecte — leopardo-rh.com/pilote
Sortie : leopardo_vid37_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-38 — Cabinet comptable — la piece, le lettrage, l'export

[Ouvrir l’animatique VID-38](ANIMATIQUES_VIDEOS.html?film=VID-38)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Experts-comptables, cabinets partenaires, DAF, responsables administratifs et financiers
- **Statut de production :** Redige
- **Objectif :** Montrer le parcours du cabinet : documents comptables partages par lien a duree limitee, ecritures et lettrage, export FEC normalise, cloture d'exercice.
- **Hook :** « « Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ? | Bureau de cabinet, fin de mois. Boite mail pleine, appels en attente, dossiers ouverts. | Combien d'heures ? |
| 0:08-0:22 | Chaque client a son format d'export. Chaque fin de mois recommence par une chasse aux pieces, et le cabinet paie ce temps deux fois : en heures et en retard de cloture. | Trois formats d'export differents. Un tableau de suivi des pieces manquantes. | Le temps, paye deux fois. |
| 0:22-0:36 | Les documents comptables se partagent par un lien a duree limitee. Le destinataire ouvre le document, et rien d'autre. | Lien cree avec une date d'expiration. Le client ouvre un seul document, sans acces au reste. | Un document, rien d'autre. |
| 0:36-0:50 | Factures, avoirs, devis, bons de livraison : chaque piece a son statut, du brouillon au paiement, avec les reglements rattaches. Les ecritures se lettrent avec une trace de qui a rapproche quoi. | Liste de pieces avec statuts. Lettrage avec auteur et date. | Chaque piece, son statut. |
| 0:50-1:00 | L'export FEC sort dans le format attendu. L'exercice se cloture quand les comptes sont prets, pas quand la date l'impose. Leopardo, pour le cabinet et son client, dans le meme outil. | Export FEC genere. Cloture validee. Deux ecrans cote a cote : cabinet et client. | Cloturer quand c'est pret. |

**CTA :** Demander le pilote sur un portefeuille — leopardo-rh.com/pilote

**Son :** Neutre, precis, metronomique, 96 BPM.

**Notes :** Le parcours cabinet s'appuie sur le module Accounting (api/app/Modules/Accounting), PAS sur le module Cabinet (api/app/Modules/Cabinet) : ce dernier est un placard personnel de documents (dossiers, upload, partage par token), pas un outil d'expertise comptable. Accounting : AccountingDocument (DocumentType invoice, proforma, quote, credit_note, delivery_note, receipt, purchase_invoice, purchase_credit_note ; DocumentStatus draft, sent, partially_paid, paid, cancelled, overdue), AccountingJournal (JournalType sale, purchase, bank, cash, payroll, misc, opening), lettrage (LetteringService, erreurs LETTERING_UNBALANCED / LETTERING_INVALID / LETTERING_ALREADY_USED), export FEC (norme DGFiP, 13 colonnes CSV UTF-8, nom de fichier SIRENFECAAAAMMJJ pour un tenant francais), AccountingFiscalYear et AccountingClosedPeriod (cloture d'exercice, periode verrouillee), partage de document par token (DocumentShareService, TTL par defaut 14 jours, borne 1 a 365 jours). Le role 'comptable' existe dans le RBAC (manager_role). Ne pas afficher de montants reels ni de taux : ils dependent du pays et de l'annee. Le FEC est un format francais : preciser le pays si le film est diffuse hors France.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-38 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-38 - "Cabinet comptable — la piece, le lettrage, l'export"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Neutre, precis, metronomique, 96 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Experts-comptables, cabinets partenaires, DAF, responsables administratifs et financiers
OBJECTIF : Montrer le parcours du cabinet : documents comptables partages par lien a duree limitee, ecritures et lettrage, export FEC normalise, cloture d'exercice.
ACCROCHE (0-3 s, doit tenir sans son) : "« Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ? | Bureau de cabinet, fin de mois. Boite mail pleine, appels en attente, dossiers ouverts. | Combien d'heures ? |
| 0:08-0:22 | Chaque client a son format d'export. Chaque fin de mois recommence par une chasse aux pieces, et le cabinet paie ce temps deux fois : en heures et en retard de cloture. | Trois formats d'export differents. Un tableau de suivi des pieces manquantes. | Le temps, paye deux fois. |
| 0:22-0:36 | Les documents comptables se partagent par un lien a duree limitee. Le destinataire ouvre le document, et rien d'autre. | Lien cree avec une date d'expiration. Le client ouvre un seul document, sans acces au reste. | Un document, rien d'autre. |
| 0:36-0:50 | Factures, avoirs, devis, bons de livraison : chaque piece a son statut, du brouillon au paiement, avec les reglements rattaches. Les ecritures se lettrent avec une trace de qui a rapproche quoi. | Liste de pieces avec statuts. Lettrage avec auteur et date. | Chaque piece, son statut. |
| 0:50-1:00 | L'export FEC sort dans le format attendu. L'exercice se cloture quand les comptes sont prets, pas quand la date l'impose. Leopardo, pour le cabinet et son client, dans le meme outil. | Export FEC genere. Cloture validee. Deux ecrans cote a cote : cabinet et client. | Cloturer quand c'est pret. |

CTA FINAL : Demander le pilote sur un portefeuille — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Le parcours cabinet s'appuie sur le module Accounting (api/app/Modules/Accounting), PAS sur le module Cabinet (api/app/Modules/Cabinet) : ce dernier est un placard personnel de documents (dossiers, upload, partage par token), pas un outil d'expertise comptable. Accounting : AccountingDocument (DocumentType invoice, proforma, quote, credit_note, delivery_note, receipt, purchase_invoice, purchase_credit_note ; DocumentStatus draft, sent, partially_paid, paid, cancelled, overdue), AccountingJournal (JournalType sale, purchase, bank, cash, payroll, misc, opening), lettrage (LetteringService, erreurs LETTERING_UNBALANCED / LETTERING_INVALID / LETTERING_ALREADY_USED), export FEC (norme DGFiP, 13 colonnes CSV UTF-8, nom de fichier SIRENFECAAAAMMJJ pour un tenant francais), AccountingFiscalYear et AccountingClosedPeriod (cloture d'exercice, periode verrouillee), partage de document par token (DocumentShareService, TTL par defaut 14 jours, borne 1 a 365 jours). Le role 'comptable' existe dans le RBAC (manager_role). Ne pas afficher de montants reels ni de taux : ils dependent du pays et de l'annee. Le FEC est un format francais : preciser le pays si le film est diffuse hors France.

SORTIES ATTENDUES :
- leopardo_vid38_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid38_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-38 "Cabinet comptable — la piece, le lettrage, l'export".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ? »"
Plan prevu : Bureau de cabinet, fin de mois. Boite mail pleine, appels en attente, dossiers ouverts.
Texte a l'ecran : Combien d'heures ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-38 "Cabinet comptable — la piece, le lettrage, l'export".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ?
- 0:08-0:22 : Chaque client a son format d'export. Chaque fin de mois recommence par une chasse aux pieces, et le cabinet paie ce temps deux fois : en heures et en retard de cloture.
- 0:22-0:36 : Les documents comptables se partagent par un lien a duree limitee. Le destinataire ouvre le document, et rien d'autre.
- 0:36-0:50 : Factures, avoirs, devis, bons de livraison : chaque piece a son statut, du brouillon au paiement, avec les reglements rattaches. Les ecritures se lettrent avec une trace de qui a rapproche quoi.
- 0:50-1:00 : L'export FEC sort dans le format attendu. L'exercice se cloture quand les comptes sont prets, pas quand la date l'impose. Leopardo, pour le cabinet et son client, dans le meme outil.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-38.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Bureau de cabinet, fin de mois. Boite mail pleine, appels en attente, dossiers ouverts.
- 0:08-0:22 : Trois formats d'export differents. Un tableau de suivi des pieces manquantes.
- 0:22-0:36 : Lien cree avec une date d'expiration. Le client ouvre un seul document, sans acces au reste.
- 0:36-0:50 : Liste de pieces avec statuts. Lettrage avec auteur et date.
- 0:50-1:00 : Export FEC genere. Cloture validee. Deux ecrans cote a cote : cabinet et client.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-38.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Combien d'heures ?
- 0:08-0:22 : Le temps, paye deux fois.
- 0:22-0:36 : Un document, rien d'autre.
- 0:36-0:50 : Chaque piece, son statut.
- 0:50-1:00 : Cloturer quand c'est pret.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-38 "Cabinet comptable — la piece, le lettrage, l'export".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ?
- 0:08-0:22 : Chaque client a son format d'export. Chaque fin de mois recommence par une chasse aux pieces, et le cabinet paie ce temps deux fois : en heures et en retard de cloture.
- 0:22-0:36 : Les documents comptables se partagent par un lien a duree limitee. Le destinataire ouvre le document, et rien d'autre.
- 0:36-0:50 : Factures, avoirs, devis, bons de livraison : chaque piece a son statut, du brouillon au paiement, avec les reglements rattaches. Les ecritures se lettrent avec une trace de qui a rapproche quoi.
- 0:50-1:00 : L'export FEC sort dans le format attendu. L'exercice se cloture quand les comptes sont prets, pas quand la date l'impose. Leopardo, pour le cabinet et son client, dans le meme outil.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-38 "Cabinet comptable — la piece, le lettrage, l'export".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Fin de mois : combien d'heures passees a reclamer des pieces a vos clients ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-38 "Cabinet comptable — la piece, le lettrage, l'export" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un portefeuille — leopardo-rh.com/pilote
Sortie : leopardo_vid38_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

## 👥 Profils utilisateurs

Un film par role : ce que chaque personne fait concretement dans Leopardo, en 45 secondes.

### VID-13 — Employe — trois gestes, aucun appel aux RH

[Ouvrir l’animatique VID-13](ANIMATIQUES_VIDEOS.html?film=VID-13)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** Collaborateurs, candidats, onboarding interne
- **Statut de production :** Redige
- **Objectif :** Montrer le self-service employe : pointer, demander un conge, consulter un bulletin. Aucune formation necessaire.
- **Hook :** « « Premier jour. Trois gestes a savoir faire, et personne a appeler. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Premier jour. Trois gestes a savoir faire, et personne a appeler. | Un nouvel employe, badge neuf, telephone en main. Il regarde autour de lui, hesitant. | Trois gestes. Personne a appeler. |
| 0:06-0:18 | Vous pointez depuis votre telephone, ou sur le kiosque de l'entree. Le geste prend deux secondes, et il est enregistre. | Pointage sur telephone, puis sur kiosque. Un badge de confirmation apparait, une seule fois. | Pointer. Deux secondes. |
| 0:18-0:30 | Vous demandez un conge, et vous voyez ou en est la validation. Pas de mail, pas de relance. | Formulaire de conge, puis statut qui passe de « demande » a « validee ». | Demander. Suivre. |
| 0:30-0:45 | Vous consultez votre bulletin, archive et telechargeable. C'est tout ce que ce film avait a dire. | Bulletin PDF ouvert, puis telecharge. Retour au visage du nouvel employe, rassure. | Consulter. Telecharger. |

**CTA :** Aucun CTA commercial — film d'onboarding, a integrer dans le parcours d'arrivee

**Son :** Pop legere, 105 BPM.

**Notes :** Film interne : ne pas l'utiliser en acquisition. Les personas de demonstration sont listes dans docs/DEMO_ACCOUNTS.md.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-13 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-13 - "Employe — trois gestes, aucun appel aux RH"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Pop legere, 105 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Collaborateurs, candidats, onboarding interne
OBJECTIF : Montrer le self-service employe : pointer, demander un conge, consulter un bulletin. Aucune formation necessaire.
ACCROCHE (0-3 s, doit tenir sans son) : "« Premier jour. Trois gestes a savoir faire, et personne a appeler. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Premier jour. Trois gestes a savoir faire, et personne a appeler. | Un nouvel employe, badge neuf, telephone en main. Il regarde autour de lui, hesitant. | Trois gestes. Personne a appeler. |
| 0:06-0:18 | Vous pointez depuis votre telephone, ou sur le kiosque de l'entree. Le geste prend deux secondes, et il est enregistre. | Pointage sur telephone, puis sur kiosque. Un badge de confirmation apparait, une seule fois. | Pointer. Deux secondes. |
| 0:18-0:30 | Vous demandez un conge, et vous voyez ou en est la validation. Pas de mail, pas de relance. | Formulaire de conge, puis statut qui passe de « demande » a « validee ». | Demander. Suivre. |
| 0:30-0:45 | Vous consultez votre bulletin, archive et telechargeable. C'est tout ce que ce film avait a dire. | Bulletin PDF ouvert, puis telecharge. Retour au visage du nouvel employe, rassure. | Consulter. Telecharger. |

CTA FINAL : Aucun CTA commercial — film d'onboarding, a integrer dans le parcours d'arrivee

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Film interne : ne pas l'utiliser en acquisition. Les personas de demonstration sont listes dans docs/DEMO_ACCOUNTS.md.

SORTIES ATTENDUES :
- leopardo_vid13_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid13_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-13 "Employe — trois gestes, aucun appel aux RH".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Premier jour. Trois gestes a savoir faire, et personne a appeler. »"
Plan prevu : Un nouvel employe, badge neuf, telephone en main. Il regarde autour de lui, hesitant.
Texte a l'ecran : Trois gestes. Personne a appeler.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-13 "Employe — trois gestes, aucun appel aux RH".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:06 : Premier jour. Trois gestes a savoir faire, et personne a appeler.
- 0:06-0:18 : Vous pointez depuis votre telephone, ou sur le kiosque de l'entree. Le geste prend deux secondes, et il est enregistre.
- 0:18-0:30 : Vous demandez un conge, et vous voyez ou en est la validation. Pas de mail, pas de relance.
- 0:30-0:45 : Vous consultez votre bulletin, archive et telechargeable. C'est tout ce que ce film avait a dire.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-13.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:06 : Un nouvel employe, badge neuf, telephone en main. Il regarde autour de lui, hesitant.
- 0:06-0:18 : Pointage sur telephone, puis sur kiosque. Un badge de confirmation apparait, une seule fois.
- 0:18-0:30 : Formulaire de conge, puis statut qui passe de « demande » a « validee ».
- 0:30-0:45 : Bulletin PDF ouvert, puis telecharge. Retour au visage du nouvel employe, rassure.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-13.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:06 : Trois gestes. Personne a appeler.
- 0:06-0:18 : Pointer. Deux secondes.
- 0:18-0:30 : Demander. Suivre.
- 0:30-0:45 : Consulter. Telecharger.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-13 "Employe — trois gestes, aucun appel aux RH".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:06 : Premier jour. Trois gestes a savoir faire, et personne a appeler.
- 0:06-0:18 : Vous pointez depuis votre telephone, ou sur le kiosque de l'entree. Le geste prend deux secondes, et il est enregistre.
- 0:18-0:30 : Vous demandez un conge, et vous voyez ou en est la validation. Pas de mail, pas de relance.
- 0:30-0:45 : Vous consultez votre bulletin, archive et telechargeable. C'est tout ce que ce film avait a dire.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-13 "Employe — trois gestes, aucun appel aux RH".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Premier jour. Trois gestes a savoir faire, et personne a appeler. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-13 "Employe — trois gestes, aucun appel aux RH" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Aucun CTA commercial — film d'onboarding, a integrer dans le parcours d'arrivee
Sortie : leopardo_vid13_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-14 — Manager — la semaine en cours, pas le rapport du vendredi

[Ouvrir l’animatique VID-14](ANIMATIQUES_VIDEOS.html?film=VID-14)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** Managers operationnels, directeurs d'exploitation
- **Statut de production :** Redige
- **Objectif :** Montrer le tableau de bord manager : equipes, presence, validations, CRM.
- **Hook :** « « Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ? | Bureau, vendredi 18 h. Un rapport imprime, une semaine deja finie a l'ecran. | Et maintenant ? |
| 0:06-0:18 | La presence de vos equipes, aujourd'hui, maintenant. Pas la moyenne de la semaine derniere. | Tableau de bord de presence en direct, par site. Une absence du jour signalee. | Aujourd'hui. Maintenant. |
| 0:18-0:30 | Les demandes de conge et les validations arrivent dans une seule file, avec le delai depuis la demande. | File unique de validations, triee par anciennete. Un delai de trois jours visible. | Une seule file. |
| 0:30-0:45 | Et le suivi client est dans le meme ecran que vos equipes. Le manager voit la meme chose que le commercial, au meme moment. | Ecran partage entre equipe et suivi client. Deux personnes regardent le meme ecran. | La meme chose, au meme moment. |

**CTA :** Demander le pilote sur un site — leopardo-rh.com/pilote

**Son :** Montant, 110 BPM.

**Notes :** Ne pas montrer de noms d'employes reels : utiliser les comptes de demonstration.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-14 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-14 - "Manager — la semaine en cours, pas le rapport du vendredi"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Montant, 110 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Managers operationnels, directeurs d'exploitation
OBJECTIF : Montrer le tableau de bord manager : equipes, presence, validations, CRM.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ? | Bureau, vendredi 18 h. Un rapport imprime, une semaine deja finie a l'ecran. | Et maintenant ? |
| 0:06-0:18 | La presence de vos equipes, aujourd'hui, maintenant. Pas la moyenne de la semaine derniere. | Tableau de bord de presence en direct, par site. Une absence du jour signalee. | Aujourd'hui. Maintenant. |
| 0:18-0:30 | Les demandes de conge et les validations arrivent dans une seule file, avec le delai depuis la demande. | File unique de validations, triee par anciennete. Un delai de trois jours visible. | Une seule file. |
| 0:30-0:45 | Et le suivi client est dans le meme ecran que vos equipes. Le manager voit la meme chose que le commercial, au meme moment. | Ecran partage entre equipe et suivi client. Deux personnes regardent le meme ecran. | La meme chose, au meme moment. |

CTA FINAL : Demander le pilote sur un site — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne pas montrer de noms d'employes reels : utiliser les comptes de demonstration.

SORTIES ATTENDUES :
- leopardo_vid14_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid14_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-14 "Manager — la semaine en cours, pas le rapport du vendredi".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ? »"
Plan prevu : Bureau, vendredi 18 h. Un rapport imprime, une semaine deja finie a l'ecran.
Texte a l'ecran : Et maintenant ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-14 "Manager — la semaine en cours, pas le rapport du vendredi".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:06 : Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ?
- 0:06-0:18 : La presence de vos equipes, aujourd'hui, maintenant. Pas la moyenne de la semaine derniere.
- 0:18-0:30 : Les demandes de conge et les validations arrivent dans une seule file, avec le delai depuis la demande.
- 0:30-0:45 : Et le suivi client est dans le meme ecran que vos equipes. Le manager voit la meme chose que le commercial, au meme moment.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-14.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:06 : Bureau, vendredi 18 h. Un rapport imprime, une semaine deja finie a l'ecran.
- 0:06-0:18 : Tableau de bord de presence en direct, par site. Une absence du jour signalee.
- 0:18-0:30 : File unique de validations, triee par anciennete. Un delai de trois jours visible.
- 0:30-0:45 : Ecran partage entre equipe et suivi client. Deux personnes regardent le meme ecran.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-14.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:06 : Et maintenant ?
- 0:06-0:18 : Aujourd'hui. Maintenant.
- 0:18-0:30 : Une seule file.
- 0:30-0:45 : La meme chose, au meme moment.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-14 "Manager — la semaine en cours, pas le rapport du vendredi".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:06 : Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ?
- 0:06-0:18 : La presence de vos equipes, aujourd'hui, maintenant. Pas la moyenne de la semaine derniere.
- 0:18-0:30 : Les demandes de conge et les validations arrivent dans une seule file, avec le delai depuis la demande.
- 0:30-0:45 : Et le suivi client est dans le meme ecran que vos equipes. Le manager voit la meme chose que le commercial, au meme moment.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-14 "Manager — la semaine en cours, pas le rapport du vendredi".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le rapport du vendredi vous dit ce qui s'est passe. Que vous dit-il sur ce qui se passe maintenant ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-14 "Manager — la semaine en cours, pas le rapport du vendredi" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un site — leopardo-rh.com/pilote
Sortie : leopardo_vid14_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-15 — RH — le referentiel dont depend la paie

[Ouvrir l’animatique VID-15](ANIMATIQUES_VIDEOS.html?film=VID-15)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** Responsables RH, DRH de PME multi-sites
- **Statut de production :** Redige
- **Objectif :** Montrer le role RH : referentiel employes, contrats, absences, roles, recrutement.
- **Hook :** « « Un contrat mal saisi en janvier : combien de bulletins faux en decembre ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Un contrat mal saisi en janvier : combien de bulletins faux en decembre ? | Dossier de contrat ouvert, une date surlignee. Puis une pile de bulletins. | Combien de bulletins faux ? |
| 0:06-0:18 | Si le referentiel employe est faux, la paie est fausse. Tout le reste suit, et personne ne s'en apercoit avant la reclamation. | Fiche employe avec un champ vide. Puis un bulletin qui reprend l'erreur, sans alerte. | L'erreur se propage. |
| 0:18-0:30 | Un dossier par employe : contrat, documents, departement, historique. Les absences et les soldes se mettent a jour sans recalcul manuel. | Dossier employe complet, onglets visibles. Un solde de conges qui se met a jour seul. | Un dossier. A jour. |
| 0:30-0:45 | Les roles et les droits se distribuent par profil, pas par personne. Le referentiel tient, et la paie suit. | Matrice de roles par profil. Puis un bulletin correct qui se genere. | Par profil, pas par personne. |

**CTA :** Aucun CTA commercial — film d'adhesion RH, a diffuser en interne avant un deploiement

**Son :** Neutre, structure.

**Notes :** Le RBAC est un point de vente : montrer l'ecran de roles, pas seulement le dossier employe.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-15 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-15 - "RH — le referentiel dont depend la paie"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Neutre, structure. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Responsables RH, DRH de PME multi-sites
OBJECTIF : Montrer le role RH : referentiel employes, contrats, absences, roles, recrutement.
ACCROCHE (0-3 s, doit tenir sans son) : "« Un contrat mal saisi en janvier : combien de bulletins faux en decembre ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Un contrat mal saisi en janvier : combien de bulletins faux en decembre ? | Dossier de contrat ouvert, une date surlignee. Puis une pile de bulletins. | Combien de bulletins faux ? |
| 0:06-0:18 | Si le referentiel employe est faux, la paie est fausse. Tout le reste suit, et personne ne s'en apercoit avant la reclamation. | Fiche employe avec un champ vide. Puis un bulletin qui reprend l'erreur, sans alerte. | L'erreur se propage. |
| 0:18-0:30 | Un dossier par employe : contrat, documents, departement, historique. Les absences et les soldes se mettent a jour sans recalcul manuel. | Dossier employe complet, onglets visibles. Un solde de conges qui se met a jour seul. | Un dossier. A jour. |
| 0:30-0:45 | Les roles et les droits se distribuent par profil, pas par personne. Le referentiel tient, et la paie suit. | Matrice de roles par profil. Puis un bulletin correct qui se genere. | Par profil, pas par personne. |

CTA FINAL : Aucun CTA commercial — film d'adhesion RH, a diffuser en interne avant un deploiement

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Le RBAC est un point de vente : montrer l'ecran de roles, pas seulement le dossier employe.

SORTIES ATTENDUES :
- leopardo_vid15_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid15_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-15 "RH — le referentiel dont depend la paie".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Un contrat mal saisi en janvier : combien de bulletins faux en decembre ? »"
Plan prevu : Dossier de contrat ouvert, une date surlignee. Puis une pile de bulletins.
Texte a l'ecran : Combien de bulletins faux ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-15 "RH — le referentiel dont depend la paie".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:06 : Un contrat mal saisi en janvier : combien de bulletins faux en decembre ?
- 0:06-0:18 : Si le referentiel employe est faux, la paie est fausse. Tout le reste suit, et personne ne s'en apercoit avant la reclamation.
- 0:18-0:30 : Un dossier par employe : contrat, documents, departement, historique. Les absences et les soldes se mettent a jour sans recalcul manuel.
- 0:30-0:45 : Les roles et les droits se distribuent par profil, pas par personne. Le referentiel tient, et la paie suit.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-15.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:06 : Dossier de contrat ouvert, une date surlignee. Puis une pile de bulletins.
- 0:06-0:18 : Fiche employe avec un champ vide. Puis un bulletin qui reprend l'erreur, sans alerte.
- 0:18-0:30 : Dossier employe complet, onglets visibles. Un solde de conges qui se met a jour seul.
- 0:30-0:45 : Matrice de roles par profil. Puis un bulletin correct qui se genere.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-15.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:06 : Combien de bulletins faux ?
- 0:06-0:18 : L'erreur se propage.
- 0:18-0:30 : Un dossier. A jour.
- 0:30-0:45 : Par profil, pas par personne.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-15 "RH — le referentiel dont depend la paie".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:06 : Un contrat mal saisi en janvier : combien de bulletins faux en decembre ?
- 0:06-0:18 : Si le referentiel employe est faux, la paie est fausse. Tout le reste suit, et personne ne s'en apercoit avant la reclamation.
- 0:18-0:30 : Un dossier par employe : contrat, documents, departement, historique. Les absences et les soldes se mettent a jour sans recalcul manuel.
- 0:30-0:45 : Les roles et les droits se distribuent par profil, pas par personne. Le referentiel tient, et la paie suit.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-15 "RH — le referentiel dont depend la paie".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Un contrat mal saisi en janvier : combien de bulletins faux en decembre ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-15 "RH — le referentiel dont depend la paie" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Aucun CTA commercial — film d'adhesion RH, a diffuser en interne avant un deploiement
Sortie : leopardo_vid15_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-16 — Comptable — le mois de paie qui commence par une simulation

[Ouvrir l’animatique VID-16](ANIMATIQUES_VIDEOS.html?film=VID-16)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** Comptables, cabinets, responsables paie
- **Statut de production :** Redige
- **Objectif :** Montrer le parcours comptable : structures salariales, simulation, bulletins, conformite pays.
- **Hook :** « « Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ? | Ecran de run de paie, barre de progression. Un comptable attend, les mains posees. | Trop tard. |
| 0:06-0:18 | Le mois de paie ne devrait pas commencer par un export de tableur. Il commence par une simulation, qui montre le resultat avant de figer quoi que ce soit. | Export de tableur abandonne. Ecran de simulation avec ecarts signales en rouge. | Simuler avant de figer. |
| 0:18-0:30 | Les structures salariales sont definies une fois, par pays et par categorie. Elles ne se ressaisissent pas chaque mois. | Structures salariales par pays et par categorie, reutilisees d'un mois sur l'autre. | Definies une fois. |
| 0:30-0:45 | Les bulletins se generent, s'archivent et restent auditables. Le run se verrouille quand vous le decidez, pas quand le calendrier l'impose. | Bulletins generes, archives, journal d'audit. Un cadenas qui se ferme sur decision. | Verrouille quand vous decidez. |

**CTA :** Demander le pilote sur un cycle de paie — leopardo-rh.com/pilote

**Son :** Precis, metronomique.

**Notes :** Ne pas afficher de montants reels ni de taux de cotisation : ils dependent du pays et de l'annee.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-16 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-16 - "Comptable — le mois de paie qui commence par une simulation"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Precis, metronomique. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Comptables, cabinets, responsables paie
OBJECTIF : Montrer le parcours comptable : structures salariales, simulation, bulletins, conformite pays.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ? | Ecran de run de paie, barre de progression. Un comptable attend, les mains posees. | Trop tard. |
| 0:06-0:18 | Le mois de paie ne devrait pas commencer par un export de tableur. Il commence par une simulation, qui montre le resultat avant de figer quoi que ce soit. | Export de tableur abandonne. Ecran de simulation avec ecarts signales en rouge. | Simuler avant de figer. |
| 0:18-0:30 | Les structures salariales sont definies une fois, par pays et par categorie. Elles ne se ressaisissent pas chaque mois. | Structures salariales par pays et par categorie, reutilisees d'un mois sur l'autre. | Definies une fois. |
| 0:30-0:45 | Les bulletins se generent, s'archivent et restent auditables. Le run se verrouille quand vous le decidez, pas quand le calendrier l'impose. | Bulletins generes, archives, journal d'audit. Un cadenas qui se ferme sur decision. | Verrouille quand vous decidez. |

CTA FINAL : Demander le pilote sur un cycle de paie — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne pas afficher de montants reels ni de taux de cotisation : ils dependent du pays et de l'annee.

SORTIES ATTENDUES :
- leopardo_vid16_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid16_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-16 "Comptable — le mois de paie qui commence par une simulation".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ? »"
Plan prevu : Ecran de run de paie, barre de progression. Un comptable attend, les mains posees.
Texte a l'ecran : Trop tard.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-16 "Comptable — le mois de paie qui commence par une simulation".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:06 : Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ?
- 0:06-0:18 : Le mois de paie ne devrait pas commencer par un export de tableur. Il commence par une simulation, qui montre le resultat avant de figer quoi que ce soit.
- 0:18-0:30 : Les structures salariales sont definies une fois, par pays et par categorie. Elles ne se ressaisissent pas chaque mois.
- 0:30-0:45 : Les bulletins se generent, s'archivent et restent auditables. Le run se verrouille quand vous le decidez, pas quand le calendrier l'impose.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-16.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:06 : Ecran de run de paie, barre de progression. Un comptable attend, les mains posees.
- 0:06-0:18 : Export de tableur abandonne. Ecran de simulation avec ecarts signales en rouge.
- 0:18-0:30 : Structures salariales par pays et par categorie, reutilisees d'un mois sur l'autre.
- 0:30-0:45 : Bulletins generes, archives, journal d'audit. Un cadenas qui se ferme sur decision.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-16.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:06 : Trop tard.
- 0:06-0:18 : Simuler avant de figer.
- 0:18-0:30 : Definies une fois.
- 0:30-0:45 : Verrouille quand vous decidez.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-16 "Comptable — le mois de paie qui commence par une simulation".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:06 : Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ?
- 0:06-0:18 : Le mois de paie ne devrait pas commencer par un export de tableur. Il commence par une simulation, qui montre le resultat avant de figer quoi que ce soit.
- 0:18-0:30 : Les structures salariales sont definies une fois, par pays et par categorie. Elles ne se ressaisissent pas chaque mois.
- 0:30-0:45 : Les bulletins se generent, s'archivent et restent auditables. Le run se verrouille quand vous le decidez, pas quand le calendrier l'impose.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-16 "Comptable — le mois de paie qui commence par une simulation".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le run est lance. Combien d'erreurs decouvrez-vous apres le verrouillage, quand il est trop tard ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-16 "Comptable — le mois de paie qui commence par une simulation" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur un cycle de paie — leopardo-rh.com/pilote
Sortie : leopardo_vid16_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

## ⚙️ Fonctionnalites

Films produit : paie multi-pays, pointage et kiosque hors-ligne, comptabilite, assistant IA et vitrine publique.

### VID-17 — La paie multi-pays — ce que « 21 pays » veut dire exactement

[Ouvrir l’animatique VID-17](ANIMATIQUES_VIDEOS.html?film=VID-17)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** DAF, DRH groupe, DSI — groupes multi-pays
- **Statut de production :** Redige
- **Objectif :** Transformer un chiffre de brochure (21 pays) en argument de revue technique : ce qui est couvert, a quel niveau de validation, et ce que le client doit faire de son cote.
- **Hook :** « « Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier. | Cinq bulletins de formats differents, empiles. Puis un ecran unique qui les aligne. | Cinq pays. Un seul endroit. |
| 0:08-0:24 | Chaque pays porte ses regles, ses structures et ses categories. Le moteur resout le pays du contrat, pas celui du siege — une filiale a Dakar ne calcule pas comme la maison mere a Alger. | Selecteur de pays, puis structure salariale qui change selon le choix. Le nom du pays est lisible a l'ecran. | Le pays du contrat, pas du siege. |
| 0:24-0:40 | Les variables de pointage et de conges remontent automatiquement dans le calcul. Vous ne recopiez plus une ligne : ce qui a ete pointe sur le site est ce qui est paye. | Ecran de variables, une ligne de pointage qui arrive seule, puis le calcul qui l'integre. | Pointe sur le site. Paye tel quel. |
| 0:40-0:50 | La simulation valide le mois avant edition, et chaque bulletin reste auditable. Un run valide se verrouille : plus personne ne le modifie en silence. | Simulation, ecart affiche, validation, cadenas. Le journal d'audit s'ouvre une seconde. | Simule. Valide. Verrouille. |
| 0:50-1:00 | Vingt-et-un pays de regles aujourd'hui. Tous ne sont pas au meme niveau de validation : la liste et le statut de chacun sont publics. | Tableau des pays avec une colonne de statut, lisible. Pas de drapeaux decoratifs. | 21 pays. Statut public. |

**CTA :** Voir la liste des pays et leur statut de validation — leopardo-rh.com/paie/pays

**Son :** Nappe internationale, discrete.

**Notes :** Le mot « pilote » est obligatoire : ne pas presenter la couverture comme complete. Chiffre mesure le 2026-09-09 sur le site produit.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-17 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-17 - "La paie multi-pays — ce que « 21 pays » veut dire exactement"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Nappe internationale, discrete. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : DAF, DRH groupe, DSI — groupes multi-pays
OBJECTIF : Transformer un chiffre de brochure (21 pays) en argument de revue technique : ce qui est couvert, a quel niveau de validation, et ce que le client doit faire de son cote.
ACCROCHE (0-3 s, doit tenir sans son) : "« Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier. | Cinq bulletins de formats differents, empiles. Puis un ecran unique qui les aligne. | Cinq pays. Un seul endroit. |
| 0:08-0:24 | Chaque pays porte ses regles, ses structures et ses categories. Le moteur resout le pays du contrat, pas celui du siege — une filiale a Dakar ne calcule pas comme la maison mere a Alger. | Selecteur de pays, puis structure salariale qui change selon le choix. Le nom du pays est lisible a l'ecran. | Le pays du contrat, pas du siege. |
| 0:24-0:40 | Les variables de pointage et de conges remontent automatiquement dans le calcul. Vous ne recopiez plus une ligne : ce qui a ete pointe sur le site est ce qui est paye. | Ecran de variables, une ligne de pointage qui arrive seule, puis le calcul qui l'integre. | Pointe sur le site. Paye tel quel. |
| 0:40-0:50 | La simulation valide le mois avant edition, et chaque bulletin reste auditable. Un run valide se verrouille : plus personne ne le modifie en silence. | Simulation, ecart affiche, validation, cadenas. Le journal d'audit s'ouvre une seconde. | Simule. Valide. Verrouille. |
| 0:50-1:00 | Vingt-et-un pays de regles aujourd'hui. Tous ne sont pas au meme niveau de validation : la liste et le statut de chacun sont publics. | Tableau des pays avec une colonne de statut, lisible. Pas de drapeaux decoratifs. | 21 pays. Statut public. |

CTA FINAL : Voir la liste des pays et leur statut de validation — leopardo-rh.com/paie/pays

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Le mot « pilote » est obligatoire : ne pas presenter la couverture comme complete. Chiffre mesure le 2026-09-09 sur le site produit.

SORTIES ATTENDUES :
- leopardo_vid17_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid17_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-17 "La paie multi-pays — ce que « 21 pays » veut dire exactement".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier. »"
Plan prevu : Cinq bulletins de formats differents, empiles. Puis un ecran unique qui les aligne.
Texte a l'ecran : Cinq pays. Un seul endroit.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-17 "La paie multi-pays — ce que « 21 pays » veut dire exactement".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier.
- 0:08-0:24 : Chaque pays porte ses regles, ses structures et ses categories. Le moteur resout le pays du contrat, pas celui du siege — une filiale a Dakar ne calcule pas comme la maison mere a Alger.
- 0:24-0:40 : Les variables de pointage et de conges remontent automatiquement dans le calcul. Vous ne recopiez plus une ligne : ce qui a ete pointe sur le site est ce qui est paye.
- 0:40-0:50 : La simulation valide le mois avant edition, et chaque bulletin reste auditable. Un run valide se verrouille : plus personne ne le modifie en silence.
- 0:50-1:00 : Vingt-et-un pays de regles aujourd'hui. Tous ne sont pas au meme niveau de validation : la liste et le statut de chacun sont publics.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-17.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Cinq bulletins de formats differents, empiles. Puis un ecran unique qui les aligne.
- 0:08-0:24 : Selecteur de pays, puis structure salariale qui change selon le choix. Le nom du pays est lisible a l'ecran.
- 0:24-0:40 : Ecran de variables, une ligne de pointage qui arrive seule, puis le calcul qui l'integre.
- 0:40-0:50 : Simulation, ecart affiche, validation, cadenas. Le journal d'audit s'ouvre une seconde.
- 0:50-1:00 : Tableau des pays avec une colonne de statut, lisible. Pas de drapeaux decoratifs.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-17.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Cinq pays. Un seul endroit.
- 0:08-0:24 : Le pays du contrat, pas du siege.
- 0:24-0:40 : Pointe sur le site. Paye tel quel.
- 0:40-0:50 : Simule. Valide. Verrouille.
- 0:50-1:00 : 21 pays. Statut public.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-17 "La paie multi-pays — ce que « 21 pays » veut dire exactement".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier.
- 0:08-0:24 : Chaque pays porte ses regles, ses structures et ses categories. Le moteur resout le pays du contrat, pas celui du siege — une filiale a Dakar ne calcule pas comme la maison mere a Alger.
- 0:24-0:40 : Les variables de pointage et de conges remontent automatiquement dans le calcul. Vous ne recopiez plus une ligne : ce qui a ete pointe sur le site est ce qui est paye.
- 0:40-0:50 : La simulation valide le mois avant edition, et chaque bulletin reste auditable. Un run valide se verrouille : plus personne ne le modifie en silence.
- 0:50-1:00 : Vingt-et-un pays de regles aujourd'hui. Tous ne sont pas au meme niveau de validation : la liste et le statut de chacun sont publics.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-17 "La paie multi-pays — ce que « 21 pays » veut dire exactement".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Un groupe, cinq pays, cinq facons de calculer un bulletin. Et un seul endroit ou les verifier. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-17 "La paie multi-pays — ce que « 21 pays » veut dire exactement" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Voir la liste des pays et leur statut de validation — leopardo-rh.com/paie/pays
Sortie : leopardo_vid17_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-18 — Le pointage — la preuve de l'heure, pas la declaration

[Ouvrir l’animatique VID-18](ANIMATIQUES_VIDEOS.html?film=VID-18)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Directeurs d'exploitation, responsables de site, DSI
- **Statut de production :** Redige
- **Objectif :** Faire du pointage un sujet d'audit et de contentieux, pas un sujet de badge. C'est le critere 2 du pilote : 100 % des heures du site prouvees.
- **Hook :** « « En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si. | Un carnet de presence, une photo floue de badge, puis un ecran d'horodatage net. Coupe seche. | Declaree. Ou prouvee. |
| 0:08-0:24 | Trois chemins pour pointer : le mobile du collaborateur, la borne biometrique du site, et le mode secours au matricule quand la biometrie ne passe pas. Un seul chemin par salarie, choisi par site. | Les trois gestes, dans cet ordre, chacun en un plan. Pas de surimpression de texte technique. | Trois chemins. Un par site. |
| 0:24-0:40 | Hors-ligne, les pointages se mettent en file sur la borne, puis se synchronisent au retour du lien. Rien n'est perdu, et rien n'est invente : la borne ne fabrique pas d'heure quand elle ne sait pas. | Cable reseau debranche, borne qui continue d'afficher, file locale qui se remplit, puis rebranchement et passage au vert. | La borne ne fabrique pas d'heure. |
| 0:40-0:52 | Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation. C'est ce qui rend le registre opposable, et non simplement consultable. | Deux colonnes a l'ecran : heure d'origine, heure de synchronisation. L'ecart est visible et assume. | L'heure d'origine. |
| 0:52-1:00 | Et ces heures alimentent directement la paie, sans export intermediaire. Le pilote le verifie sur un site, sur douze semaines. | Passage du registre de pointage au run de paie, sans ecran intermediaire. | Du pointage a la paie. Sans export. |

**CTA :** Demander le pilote pointage sur un site — leopardo-rh.com/pilote

**Son :** Tension legere puis resolution.

**Notes :** Le mode hors-ligne est un argument fort : le montrer en coupure simulee, pas en animation. Documentation : docs/kiosk/README.md et docs/kiosk/punch-methods-config.md.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-18 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-18 - "Le pointage — la preuve de l'heure, pas la declaration"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Tension legere puis resolution. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Directeurs d'exploitation, responsables de site, DSI
OBJECTIF : Faire du pointage un sujet d'audit et de contentieux, pas un sujet de badge. C'est le critere 2 du pilote : 100 % des heures du site prouvees.
ACCROCHE (0-3 s, doit tenir sans son) : "« En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si. | Un carnet de presence, une photo floue de badge, puis un ecran d'horodatage net. Coupe seche. | Declaree. Ou prouvee. |
| 0:08-0:24 | Trois chemins pour pointer : le mobile du collaborateur, la borne biometrique du site, et le mode secours au matricule quand la biometrie ne passe pas. Un seul chemin par salarie, choisi par site. | Les trois gestes, dans cet ordre, chacun en un plan. Pas de surimpression de texte technique. | Trois chemins. Un par site. |
| 0:24-0:40 | Hors-ligne, les pointages se mettent en file sur la borne, puis se synchronisent au retour du lien. Rien n'est perdu, et rien n'est invente : la borne ne fabrique pas d'heure quand elle ne sait pas. | Cable reseau debranche, borne qui continue d'afficher, file locale qui se remplit, puis rebranchement et passage au vert. | La borne ne fabrique pas d'heure. |
| 0:40-0:52 | Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation. C'est ce qui rend le registre opposable, et non simplement consultable. | Deux colonnes a l'ecran : heure d'origine, heure de synchronisation. L'ecart est visible et assume. | L'heure d'origine. |
| 0:52-1:00 | Et ces heures alimentent directement la paie, sans export intermediaire. Le pilote le verifie sur un site, sur douze semaines. | Passage du registre de pointage au run de paie, sans ecran intermediaire. | Du pointage a la paie. Sans export. |

CTA FINAL : Demander le pilote pointage sur un site — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Le mode hors-ligne est un argument fort : le montrer en coupure simulee, pas en animation. Documentation : docs/kiosk/README.md et docs/kiosk/punch-methods-config.md.

SORTIES ATTENDUES :
- leopardo_vid18_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid18_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-18 "Le pointage — la preuve de l'heure, pas la declaration".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si. »"
Plan prevu : Un carnet de presence, une photo floue de badge, puis un ecran d'horodatage net. Coupe seche.
Texte a l'ecran : Declaree. Ou prouvee.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-18 "Le pointage — la preuve de l'heure, pas la declaration".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si.
- 0:08-0:24 : Trois chemins pour pointer : le mobile du collaborateur, la borne biometrique du site, et le mode secours au matricule quand la biometrie ne passe pas. Un seul chemin par salarie, choisi par site.
- 0:24-0:40 : Hors-ligne, les pointages se mettent en file sur la borne, puis se synchronisent au retour du lien. Rien n'est perdu, et rien n'est invente : la borne ne fabrique pas d'heure quand elle ne sait pas.
- 0:40-0:52 : Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation. C'est ce qui rend le registre opposable, et non simplement consultable.
- 0:52-1:00 : Et ces heures alimentent directement la paie, sans export intermediaire. Le pilote le verifie sur un site, sur douze semaines.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-18.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Un carnet de presence, une photo floue de badge, puis un ecran d'horodatage net. Coupe seche.
- 0:08-0:24 : Les trois gestes, dans cet ordre, chacun en un plan. Pas de surimpression de texte technique.
- 0:24-0:40 : Cable reseau debranche, borne qui continue d'afficher, file locale qui se remplit, puis rebranchement et passage au vert.
- 0:40-0:52 : Deux colonnes a l'ecran : heure d'origine, heure de synchronisation. L'ecart est visible et assume.
- 0:52-1:00 : Passage du registre de pointage au run de paie, sans ecran intermediaire.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-18.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Declaree. Ou prouvee.
- 0:08-0:24 : Trois chemins. Un par site.
- 0:24-0:40 : La borne ne fabrique pas d'heure.
- 0:40-0:52 : L'heure d'origine.
- 0:52-1:00 : Du pointage a la paie. Sans export.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-18 "Le pointage — la preuve de l'heure, pas la declaration".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si.
- 0:08-0:24 : Trois chemins pour pointer : le mobile du collaborateur, la borne biometrique du site, et le mode secours au matricule quand la biometrie ne passe pas. Un seul chemin par salarie, choisi par site.
- 0:24-0:40 : Hors-ligne, les pointages se mettent en file sur la borne, puis se synchronisent au retour du lien. Rien n'est perdu, et rien n'est invente : la borne ne fabrique pas d'heure quand elle ne sait pas.
- 0:40-0:52 : Chaque pointage garde son horodatage d'origine, pas celui de la synchronisation. C'est ce qui rend le registre opposable, et non simplement consultable.
- 0:52-1:00 : Et ces heures alimentent directement la paie, sans export intermediaire. Le pilote le verifie sur un site, sur douze semaines.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-18 "Le pointage — la preuve de l'heure, pas la declaration".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« En cas de contentieux, une heure declaree ne vaut rien. Une heure horodatee, si. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-18 "Le pointage — la preuve de l'heure, pas la declaration" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote pointage sur un site — leopardo-rh.com/pilote
Sortie : leopardo_vid18_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-19 — La comptabilite — les memes donnees que la paie

[Ouvrir l’animatique VID-19](ANIMATIQUES_VIDEOS.html?film=VID-19)

- **Format :** 16:9 · **Duree :** 45 s · **Audience :** DAF, experts-comptables, cabinets partenaires
- **Statut de production :** Redige
- **Objectif :** Vendre l'absence de ressaisie entre paie et comptabilite, pas la presence d'un module comptable de plus.
- **Hook :** « « Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure. | Bureau de cabinet, piles de classeurs, puis un ecran de relance. Pas de visage, juste des mains. | Des pieces. A l'heure. |
| 0:07-0:20 | Journaux, grand livre et balance vivent dans le meme tenant que vos ecritures de paie. L'ecriture de paie n'est pas reimportee : elle est deja la. | Passage du run de paie au journal, sans ecran d'import. Le lien est continu. | Pas de reimport. |
| 0:20-0:33 | Le FEC s'exporte dans le format attendu par votre cabinet. Le lettrage se fait dans l'outil, avec la trace de qui a rapproche quoi, et quand. | Export FEC, puis ecran de lettrage avec une ligne d'historique visible. | FEC. Lettrage trace. |
| 0:33-0:45 | Et la cloture se fait quand les comptes sont prets, pas quand la date l'impose. Le cabinet et son client travaillent dans le meme outil, sur les memes pieces. | Ecran de cloture avec un etat « pret » plutot qu'une date. Deux curseurs, deux utilisateurs, un seul dossier. | Prets. Pas dates. |

**CTA :** Ouvrir un dossier cabinet — leopardo-rh.com/cabinet

**Son :** Neutre, precis.

**Notes :** Ne pas afficher de montants. Le FEC est un format francais : preciser le pays dans la description si le film est diffuse hors France.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-19 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-19 - "La comptabilite — les memes donnees que la paie"
- Format 16:9, duree cible 45 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Neutre, precis. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : DAF, experts-comptables, cabinets partenaires
OBJECTIF : Vendre l'absence de ressaisie entre paie et comptabilite, pas la presence d'un module comptable de plus.
ACCROCHE (0-3 s, doit tenir sans son) : "« Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:07 | Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure. | Bureau de cabinet, piles de classeurs, puis un ecran de relance. Pas de visage, juste des mains. | Des pieces. A l'heure. |
| 0:07-0:20 | Journaux, grand livre et balance vivent dans le meme tenant que vos ecritures de paie. L'ecriture de paie n'est pas reimportee : elle est deja la. | Passage du run de paie au journal, sans ecran d'import. Le lien est continu. | Pas de reimport. |
| 0:20-0:33 | Le FEC s'exporte dans le format attendu par votre cabinet. Le lettrage se fait dans l'outil, avec la trace de qui a rapproche quoi, et quand. | Export FEC, puis ecran de lettrage avec une ligne d'historique visible. | FEC. Lettrage trace. |
| 0:33-0:45 | Et la cloture se fait quand les comptes sont prets, pas quand la date l'impose. Le cabinet et son client travaillent dans le meme outil, sur les memes pieces. | Ecran de cloture avec un etat « pret » plutot qu'une date. Deux curseurs, deux utilisateurs, un seul dossier. | Prets. Pas dates. |

CTA FINAL : Ouvrir un dossier cabinet — leopardo-rh.com/cabinet

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne pas afficher de montants. Le FEC est un format francais : preciser le pays dans la description si le film est diffuse hors France.

SORTIES ATTENDUES :
- leopardo_vid19_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid19_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 45 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-19 "La comptabilite — les memes donnees que la paie".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure. »"
Plan prevu : Bureau de cabinet, piles de classeurs, puis un ecran de relance. Pas de visage, juste des mains.
Texte a l'ecran : Des pieces. A l'heure.
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-19 "La comptabilite — les memes donnees que la paie".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:07 : Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure.
- 0:07-0:20 : Journaux, grand livre et balance vivent dans le meme tenant que vos ecritures de paie. L'ecriture de paie n'est pas reimportee : elle est deja la.
- 0:20-0:33 : Le FEC s'exporte dans le format attendu par votre cabinet. Le lettrage se fait dans l'outil, avec la trace de qui a rapproche quoi, et quand.
- 0:33-0:45 : Et la cloture se fait quand les comptes sont prets, pas quand la date l'impose. Le cabinet et son client travaillent dans le meme outil, sur les memes pieces.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-19.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:07 : Bureau de cabinet, piles de classeurs, puis un ecran de relance. Pas de visage, juste des mains.
- 0:07-0:20 : Passage du run de paie au journal, sans ecran d'import. Le lien est continu.
- 0:20-0:33 : Export FEC, puis ecran de lettrage avec une ligne d'historique visible.
- 0:33-0:45 : Ecran de cloture avec un etat « pret » plutot qu'une date. Deux curseurs, deux utilisateurs, un seul dossier.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-19.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:07 : Des pieces. A l'heure.
- 0:07-0:20 : Pas de reimport.
- 0:20-0:33 : FEC. Lettrage trace.
- 0:33-0:45 : Prets. Pas dates.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-19 "La comptabilite — les memes donnees que la paie".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:07 : Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure.
- 0:07-0:20 : Journaux, grand livre et balance vivent dans le meme tenant que vos ecritures de paie. L'ecriture de paie n'est pas reimportee : elle est deja la.
- 0:20-0:33 : Le FEC s'exporte dans le format attendu par votre cabinet. Le lettrage se fait dans l'outil, avec la trace de qui a rapproche quoi, et quand.
- 0:33-0:45 : Et la cloture se fait quand les comptes sont prets, pas quand la date l'impose. Le cabinet et son client travaillent dans le meme outil, sur les memes pieces.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-19 "La comptabilite — les memes donnees que la paie".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Votre expert-comptable ne vous demande pas un logiciel. Il vous demande des pieces, a l'heure. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-19 "La comptabilite — les memes donnees que la paie" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Ouvrir un dossier cabinet — leopardo-rh.com/cabinet
Sortie : leopardo_vid19_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-20 — Vitrine et assistant — etre trouve, puis repondre sans exposer

[Ouvrir l’animatique VID-20](ANIMATIQUES_VIDEOS.html?film=VID-20)

- **Format :** 16:9 · **Duree :** 60 s · **Audience :** Dirigeants, responsables marketing
- **Statut de production :** Redige
- **Objectif :** Montrer la vitrine publique en 1 clic et l'assistant IA (avec la minimisation RGPD et l'audit).
- **Hook :** « « Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ? | Recherche sur telephone, resultat sans contenu. Le client rappelle un concurrent. | Combien d'appels perdus ? |
| 0:08-0:24 | La vitrine publique se cree en un clic : sections, theme, publication. Elle est a vous, sur votre nom, et elle se met a jour quand vous la mettez a jour. | Creation de vitrine, choix de sections, publication. L'adresse publique s'affiche. | En un clic. A vous. |
| 0:24-0:40 | L'assistant repond aux questions courantes, avec la minimisation des donnees et un journal d'audit. Chaque echange laisse une trace consultable. | Conversation avec l'assistant. Un panneau d'audit montre l'echange enregistre. | Minimise. Journalise. |
| 0:40-0:52 | L'envoi vers un fournisseur cloud reste une decision explicite, desactivable. Rien ne part sans que vous l'ayez decide. | Reglage d'envoi cloud, interrupteur sur « desactive ». Puis activation volontaire. | Rien ne part sans vous. |
| 0:52-1:00 | Etre trouve, repondre, et garder la maitrise de vos donnees. Le pack s'active sur une entite d'abord. | Retour a la vitrine publiee, puis a l'ecran d'activation d'une entite. | Une entite d'abord. |

**CTA :** Demander le pilote sur une entite — leopardo-rh.com/pilote

**Son :** Moderne, lumineux.

**Notes :** Ne jamais suggerer que l'IA est indispensable : le kill switch `ai_cloud_allowed` est un argument de confiance. Ne pas promettre de SEO.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-20 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-20 - "Vitrine et assistant — etre trouve, puis repondre sans exposer"
- Format 16:9, duree cible 60 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Moderne, lumineux. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Dirigeants, responsables marketing
OBJECTIF : Montrer la vitrine publique en 1 clic et l'assistant IA (avec la minimisation RGPD et l'audit).
ACCROCHE (0-3 s, doit tenir sans son) : "« Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:08 | Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ? | Recherche sur telephone, resultat sans contenu. Le client rappelle un concurrent. | Combien d'appels perdus ? |
| 0:08-0:24 | La vitrine publique se cree en un clic : sections, theme, publication. Elle est a vous, sur votre nom, et elle se met a jour quand vous la mettez a jour. | Creation de vitrine, choix de sections, publication. L'adresse publique s'affiche. | En un clic. A vous. |
| 0:24-0:40 | L'assistant repond aux questions courantes, avec la minimisation des donnees et un journal d'audit. Chaque echange laisse une trace consultable. | Conversation avec l'assistant. Un panneau d'audit montre l'echange enregistre. | Minimise. Journalise. |
| 0:40-0:52 | L'envoi vers un fournisseur cloud reste une decision explicite, desactivable. Rien ne part sans que vous l'ayez decide. | Reglage d'envoi cloud, interrupteur sur « desactive ». Puis activation volontaire. | Rien ne part sans vous. |
| 0:52-1:00 | Etre trouve, repondre, et garder la maitrise de vos donnees. Le pack s'active sur une entite d'abord. | Retour a la vitrine publiee, puis a l'ecran d'activation d'une entite. | Une entite d'abord. |

CTA FINAL : Demander le pilote sur une entite — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Ne jamais suggerer que l'IA est indispensable : le kill switch `ai_cloud_allowed` est un argument de confiance. Ne pas promettre de SEO.

SORTIES ATTENDUES :
- leopardo_vid20_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid20_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 60 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-20 "Vitrine et assistant — etre trouve, puis repondre sans exposer".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ? »"
Plan prevu : Recherche sur telephone, resultat sans contenu. Le client rappelle un concurrent.
Texte a l'ecran : Combien d'appels perdus ?
Format 16:9, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-20 "Vitrine et assistant — etre trouve, puis repondre sans exposer".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:08 : Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ?
- 0:08-0:24 : La vitrine publique se cree en un clic : sections, theme, publication. Elle est a vous, sur votre nom, et elle se met a jour quand vous la mettez a jour.
- 0:24-0:40 : L'assistant repond aux questions courantes, avec la minimisation des donnees et un journal d'audit. Chaque echange laisse une trace consultable.
- 0:40-0:52 : L'envoi vers un fournisseur cloud reste une decision explicite, desactivable. Rien ne part sans que vous l'ayez decide.
- 0:52-1:00 : Etre trouve, repondre, et garder la maitrise de vos donnees. Le pack s'active sur une entite d'abord.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-20.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:08 : Recherche sur telephone, resultat sans contenu. Le client rappelle un concurrent.
- 0:08-0:24 : Creation de vitrine, choix de sections, publication. L'adresse publique s'affiche.
- 0:24-0:40 : Conversation avec l'assistant. Un panneau d'audit montre l'echange enregistre.
- 0:40-0:52 : Reglage d'envoi cloud, interrupteur sur « desactive ». Puis activation volontaire.
- 0:52-1:00 : Retour a la vitrine publiee, puis a l'ecran d'activation d'une entite.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-20.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:08 : Combien d'appels perdus ?
- 0:08-0:24 : En un clic. A vous.
- 0:24-0:40 : Minimise. Journalise.
- 0:40-0:52 : Rien ne part sans vous.
- 0:52-1:00 : Une entite d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-20 "Vitrine et assistant — etre trouve, puis repondre sans exposer".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:08 : Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ?
- 0:08-0:24 : La vitrine publique se cree en un clic : sections, theme, publication. Elle est a vous, sur votre nom, et elle se met a jour quand vous la mettez a jour.
- 0:24-0:40 : L'assistant repond aux questions courantes, avec la minimisation des donnees et un journal d'audit. Chaque echange laisse une trace consultable.
- 0:40-0:52 : L'envoi vers un fournisseur cloud reste une decision explicite, desactivable. Rien ne part sans que vous l'ayez decide.
- 0:52-1:00 : Etre trouve, repondre, et garder la maitrise de vos donnees. Le pack s'active sur une entite d'abord.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-20 "Vitrine et assistant — etre trouve, puis repondre sans exposer".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Un client vous cherche. Il trouve une page vide. Combien d'appels perdus avant que vous ne le sachiez ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-20 "Vitrine et assistant — etre trouve, puis repondre sans exposer" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le pilote sur une entite — leopardo-rh.com/pilote
Sortie : leopardo_vid20_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

## 📱 Formats courts & social

Vertical 9:16 : hooks, temoignages et onboarding, pour TikTok, Reels, Shorts et LinkedIn.

### VID-21 — Le hook 9:16 — trois signes, un seul diagnostic

[Ouvrir l’animatique VID-21](ANIMATIQUES_VIDEOS.html?film=VID-21)

- **Format :** 9:16 · **Duree :** 20 s · **Audience :** TikTok, Reels, Shorts, LinkedIn video — leads cold et warm
- **Statut de production :** Redige
- **Objectif :** Format de decouverte pur : aucun produit, aucun argument. Il doit produire un arret de scroll et un clic vers le film long. C'est le seul endroit ou l'essai 14 jours est legitime.
- **Hook :** « « Trois signes que votre entreprise a depasse Excel sans le savoir. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:04 | Trois signes que votre entreprise a depasse Excel sans le savoir. | Visage face camera, cadrage serre, lumiere naturelle. Pas de texte anime. | Trois signes. |
| 0:04-0:09 | Un : votre paie depend d'une seule personne. Et elle est en conge. | Bureau vide, un poste allume, une chaise poussee. | 1. La paie tient a une personne. |
| 0:09-0:14 | Deux : vos pointages arrivent en photo sur WhatsApp, et quelqu'un les retape. | Fil WhatsApp de photos de feuilles de presence, puis une main qui retape. | 2. Les heures arrivent en photo. |
| 0:14-0:20 | Trois : vous ne savez pas ce que coute une heure de travail. Leopardo, si. | Retour face camera. Un seul carton, deux secondes. | 3. Le cout d'une heure ? Inconnu. |

**CTA :** Lien en bio : essai 14 jours, sans carte — leopardo-rh.com/essai

**Son :** Beat court, 130 BPM, coupe nette.

**Notes :** Format vertical : sous-titres obligatoires, texte dans les 60 % centraux de l'ecran. Aucun chiffre invente.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-21 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-21 - "Le hook 9:16 — trois signes, un seul diagnostic"
- Format 9:16, duree cible 20 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Beat court, 130 BPM, coupe nette. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : TikTok, Reels, Shorts, LinkedIn video — leads cold et warm
OBJECTIF : Format de decouverte pur : aucun produit, aucun argument. Il doit produire un arret de scroll et un clic vers le film long. C'est le seul endroit ou l'essai 14 jours est legitime.
ACCROCHE (0-3 s, doit tenir sans son) : "« Trois signes que votre entreprise a depasse Excel sans le savoir. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:04 | Trois signes que votre entreprise a depasse Excel sans le savoir. | Visage face camera, cadrage serre, lumiere naturelle. Pas de texte anime. | Trois signes. |
| 0:04-0:09 | Un : votre paie depend d'une seule personne. Et elle est en conge. | Bureau vide, un poste allume, une chaise poussee. | 1. La paie tient a une personne. |
| 0:09-0:14 | Deux : vos pointages arrivent en photo sur WhatsApp, et quelqu'un les retape. | Fil WhatsApp de photos de feuilles de presence, puis une main qui retape. | 2. Les heures arrivent en photo. |
| 0:14-0:20 | Trois : vous ne savez pas ce que coute une heure de travail. Leopardo, si. | Retour face camera. Un seul carton, deux secondes. | 3. Le cout d'une heure ? Inconnu. |

CTA FINAL : Lien en bio : essai 14 jours, sans carte — leopardo-rh.com/essai

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical : sous-titres obligatoires, texte dans les 60 % centraux de l'ecran. Aucun chiffre invente.

SORTIES ATTENDUES :
- leopardo_vid21_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid21_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 20 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-21 "Le hook 9:16 — trois signes, un seul diagnostic".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Trois signes que votre entreprise a depasse Excel sans le savoir. »"
Plan prevu : Visage face camera, cadrage serre, lumiere naturelle. Pas de texte anime.
Texte a l'ecran : Trois signes.
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-21 "Le hook 9:16 — trois signes, un seul diagnostic".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:04 : Trois signes que votre entreprise a depasse Excel sans le savoir.
- 0:04-0:09 : Un : votre paie depend d'une seule personne. Et elle est en conge.
- 0:09-0:14 : Deux : vos pointages arrivent en photo sur WhatsApp, et quelqu'un les retape.
- 0:14-0:20 : Trois : vous ne savez pas ce que coute une heure de travail. Leopardo, si.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-21.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:04 : Visage face camera, cadrage serre, lumiere naturelle. Pas de texte anime.
- 0:04-0:09 : Bureau vide, un poste allume, une chaise poussee.
- 0:09-0:14 : Fil WhatsApp de photos de feuilles de presence, puis une main qui retape.
- 0:14-0:20 : Retour face camera. Un seul carton, deux secondes.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-21.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:04 : Trois signes.
- 0:04-0:09 : 1. La paie tient a une personne.
- 0:09-0:14 : 2. Les heures arrivent en photo.
- 0:14-0:20 : 3. Le cout d'une heure ? Inconnu.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-21 "Le hook 9:16 — trois signes, un seul diagnostic".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:04 : Trois signes que votre entreprise a depasse Excel sans le savoir.
- 0:04-0:09 : Un : votre paie depend d'une seule personne. Et elle est en conge.
- 0:09-0:14 : Deux : vos pointages arrivent en photo sur WhatsApp, et quelqu'un les retape.
- 0:14-0:20 : Trois : vous ne savez pas ce que coute une heure de travail. Leopardo, si.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-21 "Le hook 9:16 — trois signes, un seul diagnostic".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Trois signes que votre entreprise a depasse Excel sans le savoir. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-21 "Le hook 9:16 — trois signes, un seul diagnostic" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Lien en bio : essai 14 jours, sans carte — leopardo-rh.com/essai
Sortie : leopardo_vid21_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-22 — Temoignage — avant, declencheur, apres, conseil

[Ouvrir l’animatique VID-22](ANIMATIQUES_VIDEOS.html?film=VID-22)

- **Format :** 9:16 · **Duree :** 30 s · **Audience :** Social, page temoignages, argumentaire commercial
- **Statut de production :** Redige
- **Objectif :** Structure de temoignage reutilisable : avant, declencheur, apres, conseil. A tourner avec un client reel.
- **Hook :** « « Avant, je passais le vendredi a recoller des tableurs. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Avant, je passais le vendredi a recoller des tableurs. | Interview face camera, lumiere naturelle. Un plan d'illustration : tableur ouvert un vendredi soir. | Avant. |
| 0:06-0:14 | On a commence par le pointage et la paie, parce que c'est la que les erreurs coutaient le plus. | Retour camera. Puis plan du site, d'une borne, d'un bulletin. | Le declencheur. |
| 0:14-0:24 | Aujourd'hui, le vendredi sert a autre chose. Et le total du groupe, je l'ai le lundi matin, pas le douze du mois. | Camera. Puis ecran de consolidation avec une date visible. | Le resultat, daté. |
| 0:24-0:30 | Mon conseil : commencez par un seul module, pas par tout. | Camera, plan serre. Carton final avec le nom du client et son secteur. | Un module d'abord. |

**CTA :** Voir l'etude de cas complete sur le site produit

**Son :** Aucune musique sur la voix ; nappe tres basse en fin.

**Notes :** Gabarit a remplir avec un client reel et son accord ecrit. Ne jamais fabriquer un temoignage : si aucun client n'est disponible, ne pas produire ce film.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-22 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-22 - "Temoignage — avant, declencheur, apres, conseil"
- Format 9:16, duree cible 30 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Aucune musique sur la voix ; nappe tres basse en fin. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Social, page temoignages, argumentaire commercial
OBJECTIF : Structure de temoignage reutilisable : avant, declencheur, apres, conseil. A tourner avec un client reel.
ACCROCHE (0-3 s, doit tenir sans son) : "« Avant, je passais le vendredi a recoller des tableurs. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Avant, je passais le vendredi a recoller des tableurs. | Interview face camera, lumiere naturelle. Un plan d'illustration : tableur ouvert un vendredi soir. | Avant. |
| 0:06-0:14 | On a commence par le pointage et la paie, parce que c'est la que les erreurs coutaient le plus. | Retour camera. Puis plan du site, d'une borne, d'un bulletin. | Le declencheur. |
| 0:14-0:24 | Aujourd'hui, le vendredi sert a autre chose. Et le total du groupe, je l'ai le lundi matin, pas le douze du mois. | Camera. Puis ecran de consolidation avec une date visible. | Le resultat, date. |
| 0:24-0:30 | Mon conseil : commencez par un seul module, pas par tout. | Camera, plan serre. Carton final avec le nom du client et son secteur. | Un module d'abord. |

CTA FINAL : Voir l'etude de cas complete sur le site produit

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Gabarit a remplir avec un client reel et son accord ecrit. Ne jamais fabriquer un temoignage : si aucun client n'est disponible, ne pas produire ce film.

SORTIES ATTENDUES :
- leopardo_vid22_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid22_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 30 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-22 "Temoignage — avant, declencheur, apres, conseil".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Avant, je passais le vendredi a recoller des tableurs. »"
Plan prevu : Interview face camera, lumiere naturelle. Un plan d'illustration : tableur ouvert un vendredi soir.
Texte a l'ecran : Avant.
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-22 "Temoignage — avant, declencheur, apres, conseil".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:06 : Avant, je passais le vendredi a recoller des tableurs.
- 0:06-0:14 : On a commence par le pointage et la paie, parce que c'est la que les erreurs coutaient le plus.
- 0:14-0:24 : Aujourd'hui, le vendredi sert a autre chose. Et le total du groupe, je l'ai le lundi matin, pas le douze du mois.
- 0:24-0:30 : Mon conseil : commencez par un seul module, pas par tout.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-22.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:06 : Interview face camera, lumiere naturelle. Un plan d'illustration : tableur ouvert un vendredi soir.
- 0:06-0:14 : Retour camera. Puis plan du site, d'une borne, d'un bulletin.
- 0:14-0:24 : Camera. Puis ecran de consolidation avec une date visible.
- 0:24-0:30 : Camera, plan serre. Carton final avec le nom du client et son secteur.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-22.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:06 : Avant.
- 0:06-0:14 : Le declencheur.
- 0:14-0:24 : Le resultat, date.
- 0:24-0:30 : Un module d'abord.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-22 "Temoignage — avant, declencheur, apres, conseil".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:06 : Avant, je passais le vendredi a recoller des tableurs.
- 0:06-0:14 : On a commence par le pointage et la paie, parce que c'est la que les erreurs coutaient le plus.
- 0:14-0:24 : Aujourd'hui, le vendredi sert a autre chose. Et le total du groupe, je l'ai le lundi matin, pas le douze du mois.
- 0:24-0:30 : Mon conseil : commencez par un seul module, pas par tout.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-22 "Temoignage — avant, declencheur, apres, conseil".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Avant, je passais le vendredi a recoller des tableurs. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-22 "Temoignage — avant, declencheur, apres, conseil" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Voir l'etude de cas complete sur le site produit
Sortie : leopardo_vid22_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-23 — Le pilote en 12 semaines — ce qui se passe, semaine par semaine

[Ouvrir l’animatique VID-23](ANIMATIQUES_VIDEOS.html?film=VID-23)

- **Format :** 9:16 · **Duree :** 30 s · **Audience :** DAF et DSI ayant accepte un premier echange — envoye avant la revue technique
- **Statut de production :** Redige
- **Objectif :** Combler un trou du corpus : aucun film ne decrit le deroulement du pilote. C'est pourtant la seule question qui reste a un DAF apres la demo. Le script change de segment : l'onboarding self-serve reste couvert par VID-13 et VID-22.
- **Hook :** « « Douze semaines, une entite, un site. Voici ce qui se passe, et ce qui doit etre vrai a la fin. » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Douze semaines, une entite, un site. Voici ce qui se passe. | Un calendrier de douze cases, une seule allumee. Pas de bureaux, pas d'equipe en reunion. | 12 semaines. 1 entite. |
| 0:06-0:13 | Semaines un et deux : le referentiel est charge, votre DSI recoit le dossier de securite. | Import du referentiel, puis un document remis en main propre. | S1-S2 : referentiel + dossier. |
| 0:13-0:20 | Semaines trois a dix : le site pointe, la paie tourne. Trois paies sans erreur imputable a l'outil. | Trois runs de paie qui s'empilent, chacun valide. Un compteur 1/3, 2/3, 3/3. | 3 paies sans erreur. |
| 0:20-0:25 | Semaines onze et douze : les heures sont auditees, la revue technique se tient sur les resultats. | Registre de pointage exporte, puis une salle de revue avec deux personnes et un ecran. | 100 % des heures prouvees. |
| 0:25-0:30 | Trois criteres ecrits avant. A la fin, ils sont vrais ou ils ne le sont pas. | Le document de trois lignes, coche ou non. Fin seche. | Ecrit avant. Verifie apres. |

**CTA :** Demander le cadrage du pilote — leopardo-rh.com/pilote

**Son :** Montant, 120 BPM.

**Notes :** La promesse « moins de 30 minutes » figure deja sur le site produit : ne pas la durcir. Filmer un vrai parcours, pas une maquette.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-23 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-23 - "Le pilote en 12 semaines — ce qui se passe, semaine par semaine"
- Format 9:16, duree cible 30 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Montant, 120 BPM. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : DAF et DSI ayant accepte un premier echange — envoye avant la revue technique
OBJECTIF : Combler un trou du corpus : aucun film ne decrit le deroulement du pilote. C'est pourtant la seule question qui reste a un DAF apres la demo. Le script change de segment : l'onboarding self-serve reste couvert par VID-13 et VID-22.
ACCROCHE (0-3 s, doit tenir sans son) : "« Douze semaines, une entite, un site. Voici ce qui se passe, et ce qui doit etre vrai a la fin. »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:06 | Douze semaines, une entite, un site. Voici ce qui se passe. | Un calendrier de douze cases, une seule allumee. Pas de bureaux, pas d'equipe en reunion. | 12 semaines. 1 entite. |
| 0:06-0:13 | Semaines un et deux : le referentiel est charge, votre DSI recoit le dossier de securite. | Import du referentiel, puis un document remis en main propre. | S1-S2 : referentiel + dossier. |
| 0:13-0:20 | Semaines trois a dix : le site pointe, la paie tourne. Trois paies sans erreur imputable a l'outil. | Trois runs de paie qui s'empilent, chacun valide. Un compteur 1/3, 2/3, 3/3. | 3 paies sans erreur. |
| 0:20-0:25 | Semaines onze et douze : les heures sont auditees, la revue technique se tient sur les resultats. | Registre de pointage exporte, puis une salle de revue avec deux personnes et un ecran. | 100 % des heures prouvees. |
| 0:25-0:30 | Trois criteres ecrits avant. A la fin, ils sont vrais ou ils ne le sont pas. | Le document de trois lignes, coche ou non. Fin seche. | Ecrit avant. Verifie apres. |

CTA FINAL : Demander le cadrage du pilote — leopardo-rh.com/pilote

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : La promesse « moins de 30 minutes » figure deja sur le site produit : ne pas la durcir. Filmer un vrai parcours, pas une maquette.

SORTIES ATTENDUES :
- leopardo_vid23_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid23_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 30 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-23 "Le pilote en 12 semaines — ce qui se passe, semaine par semaine".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Douze semaines, une entite, un site. Voici ce qui se passe, et ce qui doit etre vrai a la fin. »"
Plan prevu : Un calendrier de douze cases, une seule allumee. Pas de bureaux, pas d'equipe en reunion.
Texte a l'ecran : 12 semaines. 1 entite.
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-23 "Le pilote en 12 semaines — ce qui se passe, semaine par semaine".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:06 : Douze semaines, une entite, un site. Voici ce qui se passe.
- 0:06-0:13 : Semaines un et deux : le referentiel est charge, votre DSI recoit le dossier de securite.
- 0:13-0:20 : Semaines trois a dix : le site pointe, la paie tourne. Trois paies sans erreur imputable a l'outil.
- 0:20-0:25 : Semaines onze et douze : les heures sont auditees, la revue technique se tient sur les resultats.
- 0:25-0:30 : Trois criteres ecrits avant. A la fin, ils sont vrais ou ils ne le sont pas.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-23.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:06 : Un calendrier de douze cases, une seule allumee. Pas de bureaux, pas d'equipe en reunion.
- 0:06-0:13 : Import du referentiel, puis un document remis en main propre.
- 0:13-0:20 : Trois runs de paie qui s'empilent, chacun valide. Un compteur 1/3, 2/3, 3/3.
- 0:20-0:25 : Registre de pointage exporte, puis une salle de revue avec deux personnes et un ecran.
- 0:25-0:30 : Le document de trois lignes, coche ou non. Fin seche.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-23.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:06 : 12 semaines. 1 entite.
- 0:06-0:13 : S1-S2 : referentiel + dossier.
- 0:13-0:20 : 3 paies sans erreur.
- 0:20-0:25 : 100 % des heures prouvees.
- 0:25-0:30 : Ecrit avant. Verifie apres.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-23 "Le pilote en 12 semaines — ce qui se passe, semaine par semaine".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:06 : Douze semaines, une entite, un site. Voici ce qui se passe.
- 0:06-0:13 : Semaines un et deux : le referentiel est charge, votre DSI recoit le dossier de securite.
- 0:13-0:20 : Semaines trois a dix : le site pointe, la paie tourne. Trois paies sans erreur imputable a l'outil.
- 0:20-0:25 : Semaines onze et douze : les heures sont auditees, la revue technique se tient sur les resultats.
- 0:25-0:30 : Trois criteres ecrits avant. A la fin, ils sont vrais ou ils ne le sont pas.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-23 "Le pilote en 12 semaines — ce qui se passe, semaine par semaine".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Douze semaines, une entite, un site. Voici ce qui se passe, et ce qui doit etre vrai a la fin. »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-23 "Le pilote en 12 semaines — ce qui se passe, semaine par semaine" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Demander le cadrage du pilote — leopardo-rh.com/pilote
Sortie : leopardo_vid23_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-26 — Restaurant 9:16 — le service qui a rapporte quoi

[Ouvrir l’animatique VID-26](ANIMATIQUES_VIDEOS.html?film=VID-26)

- **Format :** 9:16 · **Duree :** 35 s · **Audience :** Restaurateurs, gerants de salle, chaines de restauration — TikTok, Reels, Shorts
- **Statut de production :** Redige
- **Objectif :** Decliner la verticale Restaurant en format vertical natif : montrer le coup de feu en salle et la marge du soir, sans demonstration produit longue. Renvoi vers le film 16:9 VID-05 pour la version complete.
- **Hook :** « « Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ? | Salle vide, chaises retournees, caisse qui affiche un total. Plan vertical serre. | Rapporte, ou encaisse ? |
| 0:05-0:12 | Additions, pourboires, remises, couverts annules : tout est la, mais dans trois endroits differents. | Trois ecrans empiles verticalement : caisse, carnet de pourboires, feuille de remises. | Trois endroits. |
| 0:12-0:20 | Leopardo tient la salle : commandes, encaissements, pourboires et remises sur la meme journee. | Un seul ecran, les quatre blocs visibles en vertical. | Une seule journee. |
| 0:20-0:28 | Et le soir, la marge reelle par service. Pas le chiffre d'affaires. La marge. | Classement de plats par marge, en vertical. Un plat en rouge en bas. | La marge, pas le CA. |
| 0:28-0:35 | Restaurant : du service en salle a la marge du soir. Le film complet est en bio. | Retour salle vide, plan large vertical. Carton avec le nom. | Film complet en bio. |

**CTA :** Film complet (16:9) en bio — activer le pack Restaurant, sans frais de pack

**Son :** Beat sobre 100 BPM, ambiance restauration ; coupe nette sur le CTA.

**Notes :** Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-05 : reutiliser les rushes de salle, ne pas re-tourner. Aucune donnee client reelle a l'ecran.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-26 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-26 - "Restaurant 9:16 — le service qui a rapporte quoi"
- Format 9:16, duree cible 35 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Beat sobre 100 BPM, ambiance restauration ; coupe nette sur le CTA. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Restaurateurs, gerants de salle, chaines de restauration — TikTok, Reels, Shorts
OBJECTIF : Decliner la verticale Restaurant en format vertical natif : montrer le coup de feu en salle et la marge du soir, sans demonstration produit longue. Renvoi vers le film 16:9 VID-05 pour la version complete.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ? | Salle vide, chaises retournees, caisse qui affiche un total. Plan vertical serre. | Rapporte, ou encaisse ? |
| 0:05-0:12 | Additions, pourboires, remises, couverts annules : tout est la, mais dans trois endroits differents. | Trois ecrans empiles verticalement : caisse, carnet de pourboires, feuille de remises. | Trois endroits. |
| 0:12-0:20 | Leopardo tient la salle : commandes, encaissements, pourboires et remises sur la meme journee. | Un seul ecran, les quatre blocs visibles en vertical. | Une seule journee. |
| 0:20-0:28 | Et le soir, la marge reelle par service. Pas le chiffre d'affaires. La marge. | Classement de plats par marge, en vertical. Un plat en rouge en bas. | La marge, pas le CA. |
| 0:28-0:35 | Restaurant : du service en salle a la marge du soir. Le film complet est en bio. | Retour salle vide, plan large vertical. Carton avec le nom. | Film complet en bio. |

CTA FINAL : Film complet (16:9) en bio — activer le pack Restaurant, sans frais de pack

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-05 : reutiliser les rushes de salle, ne pas re-tourner. Aucune donnee client reelle a l'ecran.

SORTIES ATTENDUES :
- leopardo_vid26_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid26_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 35 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-26 "Restaurant 9:16 — le service qui a rapporte quoi".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ? »"
Plan prevu : Salle vide, chaises retournees, caisse qui affiche un total. Plan vertical serre.
Texte a l'ecran : Rapporte, ou encaisse ?
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-26 "Restaurant 9:16 — le service qui a rapporte quoi".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ?
- 0:05-0:12 : Additions, pourboires, remises, couverts annules : tout est la, mais dans trois endroits differents.
- 0:12-0:20 : Leopardo tient la salle : commandes, encaissements, pourboires et remises sur la meme journee.
- 0:20-0:28 : Et le soir, la marge reelle par service. Pas le chiffre d'affaires. La marge.
- 0:28-0:35 : Restaurant : du service en salle a la marge du soir. Le film complet est en bio.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-26.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Salle vide, chaises retournees, caisse qui affiche un total. Plan vertical serre.
- 0:05-0:12 : Trois ecrans empiles verticalement : caisse, carnet de pourboires, feuille de remises.
- 0:12-0:20 : Un seul ecran, les quatre blocs visibles en vertical.
- 0:20-0:28 : Classement de plats par marge, en vertical. Un plat en rouge en bas.
- 0:28-0:35 : Retour salle vide, plan large vertical. Carton avec le nom.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-26.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : Rapporte, ou encaisse ?
- 0:05-0:12 : Trois endroits.
- 0:12-0:20 : Une seule journee.
- 0:20-0:28 : La marge, pas le CA.
- 0:28-0:35 : Film complet en bio.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-26 "Restaurant 9:16 — le service qui a rapporte quoi".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ?
- 0:05-0:12 : Additions, pourboires, remises, couverts annules : tout est la, mais dans trois endroits differents.
- 0:12-0:20 : Leopardo tient la salle : commandes, encaissements, pourboires et remises sur la meme journee.
- 0:20-0:28 : Et le soir, la marge reelle par service. Pas le chiffre d'affaires. La marge.
- 0:28-0:35 : Restaurant : du service en salle a la marge du soir. Le film complet est en bio.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-26 "Restaurant 9:16 — le service qui a rapporte quoi".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le coup de feu est fini. Vous savez combien le service vous a rapporte — ou seulement combien il a encaisse ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-26 "Restaurant 9:16 — le service qui a rapporte quoi" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Zeat (restaurants.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Film complet (16:9) en bio — activer le pack Restaurant, sans frais de pack
Sortie : leopardo_vid26_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-27 — Pharmacie 9:16 — le lot rappele

[Ouvrir l’animatique VID-27](ANIMATIQUES_VIDEOS.html?film=VID-27)

- **Format :** 9:16 · **Duree :** 35 s · **Audience :** Pharmaciens, prepares, groupements officinaux - TikTok, Reels, Shorts
- **Statut de production :** Redige
- **Objectif :** Decliner la verticale Pharmacie en format vertical natif : le lot rappele et l'ordonnancier, sans demonstration produit longue. Renvoi vers le film 16:9 VID-07 pour la version complete.
- **Hook :** « « Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ? | Comptoir, une boite posee, numero de lot lisible en gros plan vertical. | En combien de temps ? |
| 0:05-0:12 | Trois carnets, deux tableurs, une caisse. Et une boite qui n'aurait jamais du sortir. | Carnets empiles, deux ecrans, une caisse. Puis la boite isolee. | Une boite qui n'aurait pas du sortir. |
| 0:12-0:20 | Leopardo tient le stock lot par lot, avec la peremption suivie au comptoir. | Fiche produit avec ses lots et peremptions, en vertical. | Lot par lot. |
| 0:20-0:28 | L'ordonnancier garde qui a delivre quoi, et quand. | Ordonnancier filtre par date, une ligne ouverte. | Qui, quoi, quand. |
| 0:28-0:35 | Pharmacie : du comptoir au lot. Le film complet est en bio. | Retour comptoir, plan vertical. Carton. | Film complet en bio. |

**CTA :** Film complet (16:9) en bio — activer le pack PharmaManager, sans frais de pack

**Son :** Nappe sobre, percussions discretes, aucun effet de tension medicale.

**Notes :** Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-07 : reutiliser les rushes du comptoir, ne pas re-tourner. Sujet sensible : ne jamais suggerer une conformite reglementaire pays que le produit ne certifie pas, et ne jamais montrer de donnee patient reelle.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-27 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-27 - "Pharmacie 9:16 — le lot rappele"
- Format 9:16, duree cible 35 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Nappe sobre, percussions discretes, aucun effet de tension medicale. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Pharmaciens, prepares, groupements officinaux - TikTok, Reels, Shorts
OBJECTIF : Decliner la verticale Pharmacie en format vertical natif : le lot rappele et l'ordonnancier, sans demonstration produit longue. Renvoi vers le film 16:9 VID-07 pour la version complete.
ACCROCHE (0-3 s, doit tenir sans son) : "« Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ? | Comptoir, une boite posee, numero de lot lisible en gros plan vertical. | En combien de temps ? |
| 0:05-0:12 | Trois carnets, deux tableurs, une caisse. Et une boite qui n'aurait jamais du sortir. | Carnets empiles, deux ecrans, une caisse. Puis la boite isolee. | Une boite qui n'aurait pas du sortir. |
| 0:12-0:20 | Leopardo tient le stock lot par lot, avec la peremption suivie au comptoir. | Fiche produit avec ses lots et peremptions, en vertical. | Lot par lot. |
| 0:20-0:28 | L'ordonnancier garde qui a delivre quoi, et quand. | Ordonnancier filtre par date, une ligne ouverte. | Qui, quoi, quand. |
| 0:28-0:35 | Pharmacie : du comptoir au lot. Le film complet est en bio. | Retour comptoir, plan vertical. Carton. | Film complet en bio. |

CTA FINAL : Film complet (16:9) en bio — activer le pack PharmaManager, sans frais de pack

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-07 : reutiliser les rushes du comptoir, ne pas re-tourner. Sujet sensible : ne jamais suggerer une conformite reglementaire pays que le produit ne certifie pas, et ne jamais montrer de donnee patient reelle.

SORTIES ATTENDUES :
- leopardo_vid27_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid27_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 35 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-27 "Pharmacie 9:16 — le lot rappele".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ? »"
Plan prevu : Comptoir, une boite posee, numero de lot lisible en gros plan vertical.
Texte a l'ecran : En combien de temps ?
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-27 "Pharmacie 9:16 — le lot rappele".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ?
- 0:05-0:12 : Trois carnets, deux tableurs, une caisse. Et une boite qui n'aurait jamais du sortir.
- 0:12-0:20 : Leopardo tient le stock lot par lot, avec la peremption suivie au comptoir.
- 0:20-0:28 : L'ordonnancier garde qui a delivre quoi, et quand.
- 0:28-0:35 : Pharmacie : du comptoir au lot. Le film complet est en bio.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-27.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Comptoir, une boite posee, numero de lot lisible en gros plan vertical.
- 0:05-0:12 : Carnets empiles, deux ecrans, une caisse. Puis la boite isolee.
- 0:12-0:20 : Fiche produit avec ses lots et peremptions, en vertical.
- 0:20-0:28 : Ordonnancier filtre par date, une ligne ouverte.
- 0:28-0:35 : Retour comptoir, plan vertical. Carton.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-27.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : En combien de temps ?
- 0:05-0:12 : Une boite qui n'aurait pas du sortir.
- 0:12-0:20 : Lot par lot.
- 0:20-0:28 : Qui, quoi, quand.
- 0:28-0:35 : Film complet en bio.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-27 "Pharmacie 9:16 — le lot rappele".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ?
- 0:05-0:12 : Trois carnets, deux tableurs, une caisse. Et une boite qui n'aurait jamais du sortir.
- 0:12-0:20 : Leopardo tient le stock lot par lot, avec la peremption suivie au comptoir.
- 0:20-0:28 : L'ordonnancier garde qui a delivre quoi, et quand.
- 0:28-0:35 : Pharmacie : du comptoir au lot. Le film complet est en bio.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-27 "Pharmacie 9:16 — le lot rappele".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Un lot rappele ce matin. Vous savez ou il est parti — en combien de temps ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-27 "Pharmacie 9:16 — le lot rappele" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Pharmax (pharmax.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Film complet (16:9) en bio — activer le pack PharmaManager, sans frais de pack
Sortie : leopardo_vid27_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-28 — Hotellerie 9:16 — la chambre vendue deux fois

[Ouvrir l’animatique VID-28](ANIMATIQUES_VIDEOS.html?film=VID-28)

- **Format :** 9:16 · **Duree :** 35 s · **Audience :** Hoteliers, gestionnaires de residences et de locations longue duree - TikTok, Reels, Shorts
- **Statut de production :** Redige
- **Objectif :** Decliner la verticale Hotellerie en format vertical natif : l'inventaire reel et les baux, sans demonstration produit longue. Renvoi vers le film 16:9 VID-08 pour la version complete.
- **Hook :** « « Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ? | Reception, deux clients avec la meme cle. Plan vertical serre sur les cles. | Combien de nuits perdues ? |
| 0:05-0:12 | Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir. | Cahier, tableur, tiroir ouvert. Trois plans verticaux. | Trois sources. |
| 0:12-0:20 | Leopardo pose les reservations sur l'inventaire reel : chambres, equipements, etats. | Plan d'etages vertical, etats des chambres en couleurs. | L'inventaire reel. |
| 0:20-0:28 | Et la location longue duree suit baux et loyers dans le meme outil. | Bail avec echeances, un impaye signale. | Baux et loyers. |
| 0:28-0:35 | Hotellerie : de la chambre a la marge. Le film complet est en bio. | Retour reception, plan vertical. Carton. | Film complet en bio. |

**CTA :** Film complet (16:9) en bio — activer le pack HospitalityManager, sans frais de pack

**Son :** Beat discret, ambiance lounge, aucun effet de urgence.

**Notes :** Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-08 : reutiliser les rushes de couloir et de chambre, ne pas re-tourner. Aucune donnee client reelle ni nom de client a l'ecran.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-28 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-28 - "Hotellerie 9:16 — la chambre vendue deux fois"
- Format 9:16, duree cible 35 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Beat discret, ambiance lounge, aucun effet de urgence. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Hoteliers, gestionnaires de residences et de locations longue duree - TikTok, Reels, Shorts
OBJECTIF : Decliner la verticale Hotellerie en format vertical natif : l'inventaire reel et les baux, sans demonstration produit longue. Renvoi vers le film 16:9 VID-08 pour la version complete.
ACCROCHE (0-3 s, doit tenir sans son) : "« Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ? | Reception, deux clients avec la meme cle. Plan vertical serre sur les cles. | Combien de nuits perdues ? |
| 0:05-0:12 | Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir. | Cahier, tableur, tiroir ouvert. Trois plans verticaux. | Trois sources. |
| 0:12-0:20 | Leopardo pose les reservations sur l'inventaire reel : chambres, equipements, etats. | Plan d'etages vertical, etats des chambres en couleurs. | L'inventaire reel. |
| 0:20-0:28 | Et la location longue duree suit baux et loyers dans le meme outil. | Bail avec echeances, un impaye signale. | Baux et loyers. |
| 0:28-0:35 | Hotellerie : de la chambre a la marge. Le film complet est en bio. | Retour reception, plan vertical. Carton. | Film complet en bio. |

CTA FINAL : Film complet (16:9) en bio — activer le pack HospitalityManager, sans frais de pack

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-08 : reutiliser les rushes de couloir et de chambre, ne pas re-tourner. Aucune donnee client reelle ni nom de client a l'ecran.

SORTIES ATTENDUES :
- leopardo_vid28_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid28_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 35 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-28 "Hotellerie 9:16 — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ? »"
Plan prevu : Reception, deux clients avec la meme cle. Plan vertical serre sur les cles.
Texte a l'ecran : Combien de nuits perdues ?
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-28 "Hotellerie 9:16 — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ?
- 0:05-0:12 : Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir.
- 0:12-0:20 : Leopardo pose les reservations sur l'inventaire reel : chambres, equipements, etats.
- 0:20-0:28 : Et la location longue duree suit baux et loyers dans le meme outil.
- 0:28-0:35 : Hotellerie : de la chambre a la marge. Le film complet est en bio.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-28.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Reception, deux clients avec la meme cle. Plan vertical serre sur les cles.
- 0:05-0:12 : Cahier, tableur, tiroir ouvert. Trois plans verticaux.
- 0:12-0:20 : Plan d'etages vertical, etats des chambres en couleurs.
- 0:20-0:28 : Bail avec echeances, un impaye signale.
- 0:28-0:35 : Retour reception, plan vertical. Carton.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-28.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : Combien de nuits perdues ?
- 0:05-0:12 : Trois sources.
- 0:12-0:20 : L'inventaire reel.
- 0:20-0:28 : Baux et loyers.
- 0:28-0:35 : Film complet en bio.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-28 "Hotellerie 9:16 — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ?
- 0:05-0:12 : Reservations sur un cahier, inventaire sur un tableur, baux dans un tiroir.
- 0:12-0:20 : Leopardo pose les reservations sur l'inventaire reel : chambres, equipements, etats.
- 0:20-0:28 : Et la location longue duree suit baux et loyers dans le meme outil.
- 0:28-0:35 : Hotellerie : de la chambre a la marge. Le film complet est en bio.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-28 "Hotellerie 9:16 — la chambre vendue deux fois".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Une chambre comptee deux fois. Combien de nuits cela vous a-t-il coute cette saison ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-28 "Hotellerie 9:16 — la chambre vendue deux fois" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rouvana (sejours.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Film complet (16:9) en bio — activer le pack HospitalityManager, sans frais de pack
Sortie : leopardo_vid28_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-29 — Ecole 9:16 — la note saisie trois fois

[Ouvrir l’animatique VID-29](ANIMATIQUES_VIDEOS.html?film=VID-29)

- **Format :** 9:16 · **Duree :** 35 s · **Audience :** Directeurs d'ecoles privees, groupes scolaires, responsables administratifs - TikTok, Reels, Shorts
- **Statut de production :** Redige
- **Objectif :** Decliner la verticale Ecole en format vertical natif : la note, l'absence et l'appel des parents, sans demonstration produit longue. Renvoi vers le film 16:9 VID-10 pour la version complete.
- **Hook :** « « La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? | Salle de classe, une note au stylo. Puis la meme note sur trois supports verticaux. | Combien de fois ? |
| 0:05-0:12 | Trois personnes ressaisissent la meme information. Et personne ne sait laquelle est juste. | Trois ecrans empiles, trois valeurs differentes pour le meme eleve. | Laquelle est juste ? |
| 0:12-0:20 | Leopardo tient les etablissements et les classes dans un seul referentiel. | Arborescence etablissement, classes, eleves, en vertical. | Un seul referentiel. |
| 0:20-0:28 | Les notes se saisissent par classe et se consolident sans recopie. | Saisie par classe, consolidation automatique. | Sans recopie. |
| 0:28-0:35 | Ecole : de la salle de classe au bulletin. Le film complet est en bio. | Retour salle de classe, plan vertical. Carton. | Film complet en bio. |

**CTA :** Film complet (16:9) en bio — activer le pack EduManager, sans frais de pack

**Son :** Leger, optimiste, percussions claires. Aucun effet de tension scolaire.

**Notes :** Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-10 : reutiliser les rushes de salle des profs et les captures d'ecran, ne pas re-tourner. Ne jamais montrer de note d'eleve reelle ni de nom d'eleve : utiliser des donnees de demonstration et flouter tout nom propre. Ne pas suggerer une conformite aux obligations scolaires locales que le produit ne certifie pas.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-29 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-29 - "Ecole 9:16 — la note saisie trois fois"
- Format 9:16, duree cible 35 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Leger, optimiste, percussions claires. Aucun effet de tension scolaire. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Directeurs d'ecoles privees, groupes scolaires, responsables administratifs - TikTok, Reels, Shorts
OBJECTIF : Decliner la verticale Ecole en format vertical natif : la note, l'absence et l'appel des parents, sans demonstration produit longue. Renvoi vers le film 16:9 VID-10 pour la version complete.
ACCROCHE (0-3 s, doit tenir sans son) : "« La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? | Salle de classe, une note au stylo. Puis la meme note sur trois supports verticaux. | Combien de fois ? |
| 0:05-0:12 | Trois personnes ressaisissent la meme information. Et personne ne sait laquelle est juste. | Trois ecrans empiles, trois valeurs differentes pour le meme eleve. | Laquelle est juste ? |
| 0:12-0:20 | Leopardo tient les etablissements et les classes dans un seul referentiel. | Arborescence etablissement, classes, eleves, en vertical. | Un seul referentiel. |
| 0:20-0:28 | Les notes se saisissent par classe et se consolident sans recopie. | Saisie par classe, consolidation automatique. | Sans recopie. |
| 0:28-0:35 | Ecole : de la salle de classe au bulletin. Le film complet est en bio. | Retour salle de classe, plan vertical. Carton. | Film complet en bio. |

CTA FINAL : Film complet (16:9) en bio — activer le pack EduManager, sans frais de pack

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-10 : reutiliser les rushes de salle des profs et les captures d'ecran, ne pas re-tourner. Ne jamais montrer de note d'eleve reelle ni de nom d'eleve : utiliser des donnees de demonstration et flouter tout nom propre. Ne pas suggerer une conformite aux obligations scolaires locales que le produit ne certifie pas.

SORTIES ATTENDUES :
- leopardo_vid29_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid29_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 35 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-29 "Ecole 9:16 — la note saisie trois fois".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? »"
Plan prevu : Salle de classe, une note au stylo. Puis la meme note sur trois supports verticaux.
Texte a l'ecran : Combien de fois ?
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-29 "Ecole 9:16 — la note saisie trois fois".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ?
- 0:05-0:12 : Trois personnes ressaisissent la meme information. Et personne ne sait laquelle est juste.
- 0:12-0:20 : Leopardo tient les etablissements et les classes dans un seul referentiel.
- 0:20-0:28 : Les notes se saisissent par classe et se consolident sans recopie.
- 0:28-0:35 : Ecole : de la salle de classe au bulletin. Le film complet est en bio.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-29.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Salle de classe, une note au stylo. Puis la meme note sur trois supports verticaux.
- 0:05-0:12 : Trois ecrans empiles, trois valeurs differentes pour le meme eleve.
- 0:12-0:20 : Arborescence etablissement, classes, eleves, en vertical.
- 0:20-0:28 : Saisie par classe, consolidation automatique.
- 0:28-0:35 : Retour salle de classe, plan vertical. Carton.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-29.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : Combien de fois ?
- 0:05-0:12 : Laquelle est juste ?
- 0:12-0:20 : Un seul referentiel.
- 0:20-0:28 : Sans recopie.
- 0:28-0:35 : Film complet en bio.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-29 "Ecole 9:16 — la note saisie trois fois".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ?
- 0:05-0:12 : Trois personnes ressaisissent la meme information. Et personne ne sait laquelle est juste.
- 0:12-0:20 : Leopardo tient les etablissements et les classes dans un seul referentiel.
- 0:20-0:28 : Les notes se saisissent par classe et se consolident sans recopie.
- 0:28-0:35 : Ecole : de la salle de classe au bulletin. Le film complet est en bio.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-29 "Ecole 9:16 — la note saisie trois fois".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« La note est saisie une fois. Combien de personnes la ressaisissent avant le bulletin ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-29 "Ecole 9:16 — la note saisie trois fois" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Film complet (16:9) en bio — activer le pack EduManager, sans frais de pack
Sortie : leopardo_vid29_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-30 — Station-service 9:16 — la recette de minuit

[Ouvrir l’animatique VID-30](ANIMATIQUES_VIDEOS.html?film=VID-30)

- **Format :** 9:16 · **Duree :** 35 s · **Audience :** Gerants de stations-service, reseaux de distribution carburant - TikTok, Reels, Shorts
- **Statut de production :** Redige
- **Objectif :** Decliner la verticale Station-service en format vertical natif : la nuit, le poste et la marge, sans demonstration produit longue. Renvoi vers le film 16:9 VID-11 pour la version complete.
- **Hook :** « « Le releve de nuit est fait. A quelle journee l'avez-vous rattache ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le releve de nuit est fait. A quelle journee l'avez-vous rattache ? | Station de nuit, neons, carnet de releve. Plan vertical. | Quelle journee ? |
| 0:05-0:12 | Le releve se fait sur un carnet. Le lendemain, personne ne sait a quelle journee rattacher la recette. | Deux ecritures a cheval sur minuit, en vertical. | Minuit, et personne ne sait. |
| 0:12-0:20 | Leopardo suit les postes et les volumes, et rattache chaque ecriture a la bonne journee. | Postes et volumes sur une ligne de temps verticale. | La bonne journee. |
| 0:20-0:28 | Les equipes en decalage pointent sur le kiosque, meme quand le reseau tombe. | Kiosque hors-ligne, badge qui resynchronise. | Meme sans reseau. |
| 0:28-0:35 | Station-service : du litre a la paie de nuit. Le film complet est en bio. | Retour station de nuit, plan vertical. Carton. | Film complet en bio. |

**CTA :** Film complet (16:9) en bio — activer le pack FuelStation, sans frais de pack

**Son :** Basse continue, ambiance nocturne, aucun effet de sirene.

**Notes :** Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-11 : reutiliser les rushes de station de nuit et les captures d'ecran, ne pas re-tourner. Ne jamais afficher de prix de carburant : ils varient par pays et par jour. Verticale pilote terrain (BC-15 FUEL) : ne pas presenter le pack comme disponible partout.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-30 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-30 - "Station-service 9:16 — la recette de minuit"
- Format 9:16, duree cible 35 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Basse continue, ambiance nocturne, aucun effet de sirene. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Gerants de stations-service, reseaux de distribution carburant - TikTok, Reels, Shorts
OBJECTIF : Decliner la verticale Station-service en format vertical natif : la nuit, le poste et la marge, sans demonstration produit longue. Renvoi vers le film 16:9 VID-11 pour la version complete.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le releve de nuit est fait. A quelle journee l'avez-vous rattache ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le releve de nuit est fait. A quelle journee l'avez-vous rattache ? | Station de nuit, neons, carnet de releve. Plan vertical. | Quelle journee ? |
| 0:05-0:12 | Le releve se fait sur un carnet. Le lendemain, personne ne sait a quelle journee rattacher la recette. | Deux ecritures a cheval sur minuit, en vertical. | Minuit, et personne ne sait. |
| 0:12-0:20 | Leopardo suit les postes et les volumes, et rattache chaque ecriture a la bonne journee. | Postes et volumes sur une ligne de temps verticale. | La bonne journee. |
| 0:20-0:28 | Les equipes en decalage pointent sur le kiosque, meme quand le reseau tombe. | Kiosque hors-ligne, badge qui resynchronise. | Meme sans reseau. |
| 0:28-0:35 | Station-service : du litre a la paie de nuit. Le film complet est en bio. | Retour station de nuit, plan vertical. Carton. | Film complet en bio. |

CTA FINAL : Film complet (16:9) en bio — activer le pack FuelStation, sans frais de pack

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-11 : reutiliser les rushes de station de nuit et les captures d'ecran, ne pas re-tourner. Ne jamais afficher de prix de carburant : ils varient par pays et par jour. Verticale pilote terrain (BC-15 FUEL) : ne pas presenter le pack comme disponible partout.

SORTIES ATTENDUES :
- leopardo_vid30_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid30_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 35 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-30 "Station-service 9:16 — la recette de minuit".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le releve de nuit est fait. A quelle journee l'avez-vous rattache ? »"
Plan prevu : Station de nuit, neons, carnet de releve. Plan vertical.
Texte a l'ecran : Quelle journee ?
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-30 "Station-service 9:16 — la recette de minuit".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : Le releve de nuit est fait. A quelle journee l'avez-vous rattache ?
- 0:05-0:12 : Le releve se fait sur un carnet. Le lendemain, personne ne sait a quelle journee rattacher la recette.
- 0:12-0:20 : Leopardo suit les postes et les volumes, et rattache chaque ecriture a la bonne journee.
- 0:20-0:28 : Les equipes en decalage pointent sur le kiosque, meme quand le reseau tombe.
- 0:28-0:35 : Station-service : du litre a la paie de nuit. Le film complet est en bio.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-30.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Station de nuit, neons, carnet de releve. Plan vertical.
- 0:05-0:12 : Deux ecritures a cheval sur minuit, en vertical.
- 0:12-0:20 : Postes et volumes sur une ligne de temps verticale.
- 0:20-0:28 : Kiosque hors-ligne, badge qui resynchronise.
- 0:28-0:35 : Retour station de nuit, plan vertical. Carton.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-30.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : Quelle journee ?
- 0:05-0:12 : Minuit, et personne ne sait.
- 0:12-0:20 : La bonne journee.
- 0:20-0:28 : Meme sans reseau.
- 0:28-0:35 : Film complet en bio.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-30 "Station-service 9:16 — la recette de minuit".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : Le releve de nuit est fait. A quelle journee l'avez-vous rattache ?
- 0:05-0:12 : Le releve se fait sur un carnet. Le lendemain, personne ne sait a quelle journee rattacher la recette.
- 0:12-0:20 : Leopardo suit les postes et les volumes, et rattache chaque ecriture a la bonne journee.
- 0:20-0:28 : Les equipes en decalage pointent sur le kiosque, meme quand le reseau tombe.
- 0:28-0:35 : Station-service : du litre a la paie de nuit. Le film complet est en bio.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-30 "Station-service 9:16 — la recette de minuit".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le releve de nuit est fait. A quelle journee l'avez-vous rattache ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-30 "Station-service 9:16 — la recette de minuit" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Film complet (16:9) en bio — activer le pack FuelStation, sans frais de pack
Sortie : leopardo_vid30_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-31 — Sante 9:16 — la facture en retard sur le soin

[Ouvrir l’animatique VID-31](ANIMATIQUES_VIDEOS.html?film=VID-31)

- **Format :** 9:16 · **Duree :** 35 s · **Audience :** Cliniques privees, centres de soins, cabinets de groupe - TikTok, Reels, Shorts
- **Statut de production :** Redige
- **Objectif :** Decliner la verticale Sante en format vertical natif : le dossier patient, le rendez-vous et la facture des soins, sans demonstration produit longue. Renvoi vers le film 16:9 VID-09 pour la version complete.
- **Hook :** « « Le soin est fait. Combien de temps avant que la facture le sache ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le soin est fait. Combien de temps avant que la facture le sache ? | Couloir de soins, un dossier pose sur un chariot. Plan vertical. | Combien de temps ? |
| 0:05-0:12 | L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire. | Trois mains, trois supports, en vertical. | Trois versions. |
| 0:12-0:20 | Leopardo ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation. | Un dossier, trois onglets, en vertical. | Un seul dossier. |
| 0:20-0:28 | Le rendez-vous se replanifie sans rappeler le patient trois fois. La facture suit le soin. | Agenda qui se replanifie, puis facture rattachee au soin. | La facture suit le soin. |
| 0:28-0:35 | Sante : du couloir a la facture. Le film complet est en bio. | Retour couloir, plan vertical. Carton. | Film complet en bio. |

**CTA :** Film complet (16:9) en bio — activer le pack HealthManager, sans frais de pack

**Son :** Nappe douce, aucune urgence sonore. Percussion discrete sur les cuts.

**Notes :** Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-09 : reutiliser les rushes de couloir et les captures d'ecran, ne pas re-tourner. Ne jamais montrer de donnee patient reelle, de nom lisible ni de visage identifiable : donnees de demonstration uniquement, tout nom propre floute. Aucune allegation de conformite reglementaire (RGPD, certification, agrement) que le produit ne certifie pas.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-31 a partir du script ci-dessous, sans rien inventer.

LIVRABLE : VID-31 - "Sante 9:16 — la facture en retard sur le soin"
- Format 9:16, duree cible 35 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Nappe douce, aucune urgence sonore. Percussion discrete sur les cuts. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Cliniques privees, centres de soins, cabinets de groupe - TikTok, Reels, Shorts
OBJECTIF : Decliner la verticale Sante en format vertical natif : le dossier patient, le rendez-vous et la facture des soins, sans demonstration produit longue. Renvoi vers le film 16:9 VID-09 pour la version complete.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le soin est fait. Combien de temps avant que la facture le sache ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le soin est fait. Combien de temps avant que la facture le sache ? | Couloir de soins, un dossier pose sur un chariot. Plan vertical. | Combien de temps ? |
| 0:05-0:12 | L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire. | Trois mains, trois supports, en vertical. | Trois versions. |
| 0:12-0:20 | Leopardo ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation. | Un dossier, trois onglets, en vertical. | Un seul dossier. |
| 0:20-0:28 | Le rendez-vous se replanifie sans rappeler le patient trois fois. La facture suit le soin. | Agenda qui se replanifie, puis facture rattachee au soin. | La facture suit le soin. |
| 0:28-0:35 | Sante : du couloir a la facture. Le film complet est en bio. | Retour couloir, plan vertical. Carton. | Film complet en bio. |

CTA FINAL : Film complet (16:9) en bio — activer le pack HealthManager, sans frais de pack

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-09 : reutiliser les rushes de couloir et les captures d'ecran, ne pas re-tourner. Ne jamais montrer de donnee patient reelle, de nom lisible ni de visage identifiable : donnees de demonstration uniquement, tout nom propre floute. Aucune allegation de conformite reglementaire (RGPD, certification, agrement) que le produit ne certifie pas.

SORTIES ATTENDUES :
- leopardo_vid31_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid31_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 35 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-31 "Sante 9:16 — la facture en retard sur le soin".
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le soin est fait. Combien de temps avant que la facture le sache ? »"
Plan prevu : Couloir de soins, un dossier pose sur un chariot. Plan vertical.
Texte a l'ecran : Combien de temps ?
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-31 "Sante 9:16 — la facture en retard sur le soin".
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : Le soin est fait. Combien de temps avant que la facture le sache ?
- 0:05-0:12 : L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire.
- 0:12-0:20 : Leopardo ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation.
- 0:20-0:28 : Le rendez-vous se replanifie sans rappeler le patient trois fois. La facture suit le soin.
- 0:28-0:35 : Sante : du couloir a la facture. Le film complet est en bio.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-31.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Couloir de soins, un dossier pose sur un chariot. Plan vertical.
- 0:05-0:12 : Trois mains, trois supports, en vertical.
- 0:12-0:20 : Un dossier, trois onglets, en vertical.
- 0:20-0:28 : Agenda qui se replanifie, puis facture rattachee au soin.
- 0:28-0:35 : Retour couloir, plan vertical. Carton.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-31.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : Combien de temps ?
- 0:05-0:12 : Trois versions.
- 0:12-0:20 : Un seul dossier.
- 0:20-0:28 : La facture suit le soin.
- 0:28-0:35 : Film complet en bio.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-31 "Sante 9:16 — la facture en retard sur le soin".
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : Le soin est fait. Combien de temps avant que la facture le sache ?
- 0:05-0:12 : L'accueil note l'heure. Le soignant note le soin. La facturation recompose tout de memoire.
- 0:12-0:20 : Leopardo ouvre un dossier patient unique, partage entre l'accueil, le soin et la facturation.
- 0:20-0:28 : Le rendez-vous se replanifie sans rappeler le patient trois fois. La facture suit le soin.
- 0:28-0:35 : Sante : du couloir a la facture. Le film complet est en bio.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-31 "Sante 9:16 — la facture en retard sur le soin".
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le soin est fait. Combien de temps avant que la facture le sache ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-31 "Sante 9:16 — la facture en retard sur le soin" en formats sociaux.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Film complet (16:9) en bio — activer le pack HealthManager, sans frais de pack
Sortie : leopardo_vid31_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

### VID-32 — VTC 9:16 — le chauffeur d'a cote

[Ouvrir l’animatique VID-32](ANIMATIQUES_VIDEOS.html?film=VID-32)

- **Format :** 9:16 · **Duree :** 35 s · **Audience :** Flottes VTC et taxi, plateformes locales de mobilite - TikTok, Reels, Shorts
- **Statut de production :** Redige
- **Objectif :** Decliner la verticale VTC en format vertical natif : la reservation, le dispatch au plus proche et le suivi de course, sans demonstration produit longue. Renvoi vers le film 16:9 VID-12 pour la version complete.
- **Hook :** « « Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ? » »

| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ? | Standard, trois telephones, une carte murale. Plan vertical. | Combien de minutes ? |
| 0:05-0:12 | Trois appels pour une course. Et le chauffeur d'a cote attend toujours. | Trois appels, puis un chauffeur immobile a deux rues. | Il attend. |
| 0:12-0:20 | Leopardo prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial. | Carte verticale, positions, designation du plus proche. | Le plus proche. |
| 0:20-0:28 | Le tarif s'applique selon la course, et le suivi reste visible jusqu'a la fin. | Tarif affiche, suivi de course jusqu'a l'arrivee. | Tarif fixe. Suivi continu. |
| 0:28-0:35 | VTC : de l'appel a la course. Le film complet est en bio. | Retour standard, plan vertical. Carton. | Film complet en bio. |

**CTA :** Film complet (16:9) en bio — activer le pack VTC, sans frais de pack

**Son :** Rythme urbain, 120 BPM, coupe nette sur le CTA.

**Notes :** Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-12 : reutiliser les rushes de standard et les captures d'ecran, ne pas re-tourner. Le pack VTC requiert le core geospatial `geo` (PostGIS) : ne pas promettre de dispatch temps reel si l'environnement de demonstration ne l'a pas active. Aucun nom de chauffeur ni plaque d'immatriculation reelle a l'ecran.

#### Prompt complet pour agent IA de production

A coller tel quel dans un agent de production video. Le script est deja ecrit : l'agent produit, il n'improvise pas.

```text
ROLE : tu es realisateur-monteur video IA pour Leopardo, la suite metier des entreprises de terrain. Tu produis la video VID-32 a partir du script ci-dessous, sans rien inventer.

IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.

LIVRABLE : VID-32 - "VTC 9:16 — le chauffeur d'a cote"
- Format 9:16, duree cible 35 s, 25 fps, master 3840x2160 ; declinaisons 1920x1080, 1080x1920 (9:16), 1080x1080 (1:1)
- Voix off FR, debit 150-165 mots/min, ton pose, jamais publicitaire criard
- Sous-titres .srt + .vtt (brules en version sociale, fichiers separes en version web)
- Palette : fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan
- Musique : Rythme urbain, 120 BPM, coupe nette sur le CTA. ; lit a -18 dB sous la voix, montee a -12 dB sur le CTA

PUBLIC : Flottes VTC et taxi, plateformes locales de mobilite - TikTok, Reels, Shorts
OBJECTIF : Decliner la verticale VTC en format vertical natif : la reservation, le dispatch au plus proche et le suivi de course, sans demonstration produit longue. Renvoi vers le film 16:9 VID-12 pour la version complete.
ACCROCHE (0-3 s, doit tenir sans son) : "« Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ? »"

DECOUPAGE A PRODUIRE (respecte les timecodes a la seconde) :
| Temps | Voix off | Plan | Texte a l'ecran |
|---|---|---|---|
| 0:00-0:05 | Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ? | Standard, trois telephones, une carte murale. Plan vertical. | Combien de minutes ? |
| 0:05-0:12 | Trois appels pour une course. Et le chauffeur d'a cote attend toujours. | Trois appels, puis un chauffeur immobile a deux rues. | Il attend. |
| 0:12-0:20 | Leopardo prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial. | Carte verticale, positions, designation du plus proche. | Le plus proche. |
| 0:20-0:28 | Le tarif s'applique selon la course, et le suivi reste visible jusqu'a la fin. | Tarif affiche, suivi de course jusqu'a l'arrivee. | Tarif fixe. Suivi continu. |
| 0:28-0:35 | VTC : de l'appel a la course. Le film complet est en bio. | Retour standard, plan vertical. Carton. | Film complet en bio. |

CTA FINAL : Film complet (16:9) en bio — activer le pack VTC, sans frais de pack

CONTRAINTES NON NEGOCIABLES :
1. Categorie = "suite metier des entreprises de terrain". Jamais "logiciel RH", "SaaS RH", "HR software", ni "Business OS".
2. Chaque plan produit est une captation de l'application reellement livree, sur des donnees de demonstration fictives. Aucune maquette inventee, aucune fonction non livree.
3. Aucun chiffre non mesure et non date. Tout chiffre affiche doit exister dans docs/REFERENTIEL_PRODUIT/METRIQUES_VITRINE.md avec sa date de mesure.
4. Aucun client reel, aucun logo, aucun temoignage sans autorisation ecrite. Les entreprises des scripts (TechCorp DZ, Riad Atlas, Pharmacie Ennour...) sont fictives et le restent a l'ecran.
5. Aucune allegation de conformite legale, de certification ou de label non obtenu. Les referentiels de paie sont en statut pilote ; seul OIDC est implemente (jamais "SSO SAML", "SCIM", "certifie").
6. Le film doit rester comprehensible sans son : chaque plan porte son texte a l'ecran.
7. Consignes de tournage du script : Format vertical natif : sous-titres brules obligatoires, texte dans les 60 % centraux (zone sure TikTok), aucun chiffre invente. Derive du film 16:9 VID-12 : reutiliser les rushes de standard et les captures d'ecran, ne pas re-tourner. Le pack VTC requiert le core geospatial `geo` (PostGIS) : ne pas promettre de dispatch temps reel si l'environnement de demonstration ne l'a pas active. Aucun nom de chauffeur ni plaque d'immatriculation reelle a l'ecran.

SORTIES ATTENDUES :
- leopardo_vid32_{lang}_16x9_v1.mp4 (H.264 High, AAC 320 kbps)
- leopardo_vid32_{lang}_16x9_v1.srt et .vtt
- miniature 1280x720 et 1080x1920
- shot-list.csv (timecode, plan, source de la capture, statut)

AUTO-CONTROLE AVANT LIVRAISON :
- duree reelle = 35 s a +/- 2 %
- 0 occurrence de "logiciel RH", "SaaS RH", "Business OS"
- chaque chiffre a l'ecran retrouve dans METRIQUES_VITRINE.md avec sa date
- sous-titres relus, CTA et URL testes sur deux telephones
- versions 16:9 / 9:16 / 1:1 exportees
```

#### Prompts IA par tache

Un prompt autonome par tache de production. Collez celui dont vous avez besoin.

**Accroche (0-3 s)**

```text
Genere le plan d'accroche de la video VID-32 "VTC 9:16 — le chauffeur d'a cote".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le plan doit tenir SANS SON : il se comprend image + texte seul.
Accroche a mettre a l'ecran : "« Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ? »"
Plan prevu : Standard, trois telephones, une carte murale. Plan vertical.
Texte a l'ecran : Combien de minutes ?
Format 9:16, 25 fps, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
Contrainte : aucune promesse interdite, aucun chiffre non date.
```

**Voix off (FR)**

```text
Genere la voix off FR de la video VID-32 "VTC 9:16 — le chauffeur d'a cote".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Debit 150-165 mots/min, ton pose, jamais publicitaire criard.
Texte a lire, dans l'ordre des timecodes :
- 0:00-0:05 : Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ?
- 0:05-0:12 : Trois appels pour une course. Et le chauffeur d'a cote attend toujours.
- 0:12-0:20 : Leopardo prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial.
- 0:20-0:28 : Le tarif s'applique selon la course, et le suivi reste visible jusqu'a la fin.
- 0:28-0:35 : VTC : de l'appel a la course. Le film complet est en bio.
Sortie : piste voix off separee + .srt et .vtt alignes sur les timecodes.
```

**Plans produit (captations)**

```text
Genere la shot-list des plans produit de la video VID-32.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Chaque plan est une captation de l'application REELLEMENT livree, sur des donnees de demonstration fictives. Aucune maquette inventee.
Plans a couvrir :
- 0:00-0:05 : Standard, trois telephones, une carte murale. Plan vertical.
- 0:05-0:12 : Trois appels, puis un chauffeur immobile a deux rues.
- 0:12-0:20 : Carte verticale, positions, designation du plus proche.
- 0:20-0:28 : Tarif affiche, suivi de course jusqu'a l'arrivee.
- 0:28-0:35 : Retour standard, plan vertical. Carton.
Sortie : shot-list.csv (timecode, plan, source de la capture, statut).
```

**Textes a l'ecran**

```text
Genere les incrustations texte de la video VID-32.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Le film doit rester comprehensible sans son : chaque plan porte son texte.
Textes prevus :
- 0:00-0:05 : Combien de minutes ?
- 0:05-0:12 : Il attend.
- 0:12-0:20 : Le plus proche.
- 0:20-0:28 : Tarif fixe. Suivi continu.
- 0:28-0:35 : Film complet en bio.
Typographie Inter, 2 graisses maximum par plan, palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan.
```

**Sous-titres (.srt / .vtt)**

```text
Genere les sous-titres de la video VID-32 "VTC 9:16 — le chauffeur d'a cote".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux fichiers : .srt et .vtt, alignes a la seconde sur les timecodes.
Version sociale : sous-titres brules. Version web : fichiers separes.
Texte source :
- 0:00-0:05 : Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ?
- 0:05-0:12 : Trois appels pour une course. Et le chauffeur d'a cote attend toujours.
- 0:12-0:20 : Leopardo prend la reservation et dispatche au chauffeur le plus proche, calcule par le core geospatial.
- 0:20-0:28 : Le tarif s'applique selon la course, et le suivi reste visible jusqu'a la fin.
- 0:28-0:35 : VTC : de l'appel a la course. Le film complet est en bio.
```

**Miniature (1280x720 + 1080x1920)**

```text
Genere la miniature de la video VID-32 "VTC 9:16 — le chauffeur d'a cote".
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Deux formats : 1280x720 (16:9) et 1080x1920 (9:16).
Accroche lisible en petit : "« Le client appelle. Combien de minutes avant qu'un chauffeur soit designe ? »"
Palette fond nuit #0B1220, accent #2563EB, validation #16A34A, alerte #DC2626, neutre #94A3B8 ; typographie Inter, 2 graisses maximum par plan. Aucun logo client reel, aucun chiffre non date.
```

**Declinaisons sociales (9:16, 1:1)**

```text
Decline la video VID-32 "VTC 9:16 — le chauffeur d'a cote" en formats sociaux.
IDENTITÉS DE MARQUE : Leopardo est la plateforme professionnelle. Pour les écrans et parcours grand public de cette vidéo, utiliser uniquement la identité publique retenue Rimaya (mobilite.leopardo.app, domaine cible non publié) et les ressources officielles de cette identité. Ne pas présenter le domaine comme actif, ne pas inventer de logo, de palette ou de fonction. Le CTA de pilote reste sur le domaine professionnel déjà indiqué dans le script.
Depuis le master 16:9, produis 1080x1920 (9:16) et 1080x1080 (1:1).
Recadrage qui garde le texte a l'ecran lisible et le CTA visible.
CTA : Film complet (16:9) en bio — activer le pack VTC, sans frais de pack
Sortie : leopardo_vid32_{lang}_9x16_v1.mp4 et _1x1_v1.mp4.
```

