import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// Garde d'identité — chaque app dédiée a sa **propre** icône de lancement.
///
/// ## Le défaut que ce test ferme
///
/// La mission « identités propres par partie indépendante » (#10269) a généré
/// une icône de lancement par verticale, à partir de l'icône SVG de cette
/// verticale. Avant ce correctif, les huit `ic_launcher.png` des apps dédiées
/// étaient **le même fichier** (`md5 d616acd6…`) : huit identités de store,
/// une seule icône. Un utilisateur qui installait Leopardo Restaurants et
/// Leopardo Pharmacies voyait deux fois la même vignette sur son écran
/// d'accueil.
///
/// ## Pourquoi un test et pas une convention
///
/// Rien n'empêche mécaniquement la régression : `flutter_launcher_icons` se
/// configure dans chaque `pubspec.yaml`, et un copier-coller de ce bloc d'une
/// app à l'autre réintroduit l'icône partagée sans qu'aucun build n'échoue.
/// Une règle d'architecture qu'aucun test ne vérifie est un commentaire.
///
/// ## Ce que la garde vérifie
///
/// 1. Chacune des huit apps dédiées **a** une icône de lancement trouvable.
/// 2. Deux apps dédiées n'ont **jamais** la même icône (comparaison par
///    contenu, pas par nom de fichier : deux fichiers de même nom dans deux
///    apps sont normaux, deux fichiers de même contenu ne le sont pas).
///
/// La comparaison porte sur les octets, pas sur le chemin : renommer un
/// fichier ne doit pas suffire à faire passer le test.
///
/// ## Portée
///
/// `leopardo_public` est **exclue** : elle est multi-verticales par conception
/// (ADR-0039, `IDENTITES_PARTIES_INDEPENDANTES.md` §5) et applique l'identité
/// de la verticale au niveau de la fiche, pas de l'app. Les apps internes
/// (`leopardo_employee`, `leopardo_manager`, …) ne sont pas des identités de
/// store grand public et ne sont donc pas opposées ici.
void main() {
  /// Les huit apps dédiées, telles que déclarées dans
  /// `docs/architecture/IDENTITES_PARTIES_INDEPENDANTES.md` §4.
  ///
  /// La liste est écrite en dur volontairement : la lire depuis le document
  /// ferait dépendre le test du document, et une app retirée du document
  /// disparaîtrait silencieusement de la garde.
  const dedicatedApps = <String>[
    'leopardo_restaurant_app',
    'leopardo_retail_app',
    'leopardo_hospitality_app',
    'leopardo_trade_app',
    'leopardo_travel_app',
    'leopardo_pharmacy_app',
    'leopardo_mobility_app',
    'leopardo_careers_app',
  ];

  /// Densités Android, de la plus haute à la plus basse. On prend la première
  /// trouvée : `xxxhdpi` est la source de vérité visuelle, mais une app qui ne
  /// déclarerait que `xxhdpi` doit être mesurée, pas ignorée.
  const densities = <String>['xxxhdpi', 'xxhdpi', 'xhdpi', 'hdpi', 'mdpi'];

  /// Racine des apps : ce test vit dans `leopardo_surface/test/architecture/`,
  /// donc la racine des apps est deux niveaux au-dessus de `test/`.
  final appsRoot = Directory('../');

  File? launcherIcon(String app) {
    for (final density in densities) {
      final candidate = File(
        '${appsRoot.path}$app/android/app/src/main/res/mipmap-$density/ic_launcher.png',
      );
      if (candidate.existsSync()) {
        return candidate;
      }
    }
    return null;
  }

  test('chaque app dédiée a une icône de lancement trouvable', () {
    final missing = <String>[];

    for (final app in dedicatedApps) {
      if (launcherIcon(app) == null) {
        missing.add(app);
      }
    }

    expect(
      missing,
      isEmpty,
      reason:
          'Icône de lancement introuvable pour : ${missing.join(', ')}. '
          'Une app dédiée sans icône propre ne peut pas être publiée sur un '
          'store — et si le fichier a été renommé, la garde doit être mise à '
          'jour, pas contournée.',
    );
  });

  test('deux apps dédiées ne partagent jamais la même icône de lancement', () {
    // Contenu -> apps qui le portent. Une entrée à plus d'un élément est
    // exactement le défaut #10269 : plusieurs identités de store, une icône.
    final byContent = <String, List<String>>{};

    for (final app in dedicatedApps) {
      final icon = launcherIcon(app);
      if (icon == null) {
        // Couvert par le test précédent ; on ne duplique pas l'échec ici.
        continue;
      }
      final digest = _sha256Of(icon.readAsBytesSync());
      byContent.putIfAbsent(digest, () => <String>[]).add(app);
    }

    final shared = byContent.entries
        .where((entry) => entry.value.length > 1)
        .map((entry) => entry.value.join(' == '))
        .toList();

    expect(
      shared,
      isEmpty,
      reason:
          'Ces apps dédiées partagent la même icône de lancement : '
          '${shared.join(' | ')}. Chaque verticale doit générer son icône '
          'depuis son propre SVG (voir #10269) — deux apps qui installent la '
          'même vignette sur l\'écran d\'accueil n\'ont pas d\'identité propre.',
    );
  });

  test('la garde détecte réellement une duplication (auto-test)', () {
    // Un test qui ne peut pas échouer ne protège rien. On vérifie ici que la
    // comparaison par contenu discrimine bien : deux octets identiques
    // produisent le même digest, deux octets différents non.
    final a = _sha256Of(<int>[1, 2, 3, 4]);
    final b = _sha256Of(<int>[1, 2, 3, 4]);
    final c = _sha256Of(<int>[1, 2, 3, 5]);

    expect(a, equals(b), reason: 'même contenu doit donner le même digest');
    expect(a, isNot(equals(c)), reason: 'contenu différent doit différer');
  });
}

/// SHA-256 d'un contenu binaire, sans dépendance externe.
///
/// `crypto` n'est pas une dépendance de `leopardo_surface` et l'ajouter pour
/// un test d'architecture serait disproportionné. Une implémentation locale
/// de SHA-256 est courte, déterministe et suffit : on ne cherche pas une
/// propriété cryptographique, seulement une empreinte stable et discriminante.
String _sha256Of(List<int> bytes) {
  const k = <int>[
    0x428a2f98,
    0x71374491,
    0xb5c0fbcf,
    0xe9b5dba5,
    0x3956c25b,
    0x59f111f1,
    0x923f82a4,
    0xab1c5ed5,
    0xd807aa98,
    0x12835b01,
    0x243185be,
    0x550c7dc3,
    0x72be5d74,
    0x80deb1fe,
    0x9bdc06a7,
    0xc19bf174,
    0xe49b69c1,
    0xefbe4786,
    0x0fc19dc6,
    0x240ca1cc,
    0x2de92c6f,
    0x4a7484aa,
    0x5cb0a9dc,
    0x76f988da,
    0x983e5152,
    0xa831c66d,
    0xb00327c8,
    0xbf597fc7,
    0xc6e00bf3,
    0xd5a79147,
    0x06ca6351,
    0x14292967,
    0x27b70a85,
    0x2e1b2138,
    0x4d2c6dfc,
    0x53380d13,
    0x650a7354,
    0x766a0abb,
    0x81c2c92e,
    0x92722c85,
    0xa2bfe8a1,
    0xa81a664b,
    0xc24b8b70,
    0xc76c51a3,
    0xd192e819,
    0xd6990624,
    0xf40e3585,
    0x106aa070,
    0x19a4c116,
    0x1e376c08,
    0x2748774c,
    0x34b0bcb5,
    0x391c0cb3,
    0x4ed8aa4a,
    0x5b9cca4f,
    0x682e6ff3,
    0x748f82ee,
    0x78a5636f,
    0x84c87814,
    0x8cc70208,
    0x90befffa,
    0xa4506ceb,
    0xbef9a3f7,
    0xc67178f2,
  ];

  var h0 = 0x6a09e667, h1 = 0xbb67ae85, h2 = 0x3c6ef372, h3 = 0xa54ff53a;
  var h4 = 0x510e527f, h5 = 0x9b05688c, h6 = 0x1f83d9ab, h7 = 0x5be0cd19;

  final message = List<int>.from(bytes);
  final bitLength = message.length * 8;
  message.add(0x80);
  while (message.length % 64 != 56) {
    message.add(0);
  }
  for (var i = 7; i >= 0; i--) {
    message.add((bitLength >> (i * 8)) & 0xff);
  }

  int rotr(int x, int n) => ((x >> n) | (x << (32 - n))) & 0xffffffff;

  for (var chunk = 0; chunk < message.length; chunk += 64) {
    final w = List<int>.filled(64, 0);
    for (var i = 0; i < 16; i++) {
      final j = chunk + i * 4;
      w[i] =
          ((message[j] << 24) |
              (message[j + 1] << 16) |
              (message[j + 2] << 8) |
              message[j + 3]) &
          0xffffffff;
    }
    for (var i = 16; i < 64; i++) {
      final s0 = rotr(w[i - 15], 7) ^ rotr(w[i - 15], 18) ^ (w[i - 15] >> 3);
      final s1 = rotr(w[i - 2], 17) ^ rotr(w[i - 2], 19) ^ (w[i - 2] >> 10);
      w[i] = (w[i - 16] + s0 + w[i - 7] + s1) & 0xffffffff;
    }

    var a = h0, b = h1, c = h2, d = h3, e = h4, f = h5, g = h6, h = h7;

    for (var i = 0; i < 64; i++) {
      final s1 = rotr(e, 6) ^ rotr(e, 11) ^ rotr(e, 25);
      final ch = (e & f) ^ ((~e & 0xffffffff) & g);
      final temp1 = (h + s1 + ch + k[i] + w[i]) & 0xffffffff;
      final s0 = rotr(a, 2) ^ rotr(a, 13) ^ rotr(a, 22);
      final maj = (a & b) ^ (a & c) ^ (b & c);
      final temp2 = (s0 + maj) & 0xffffffff;

      h = g;
      g = f;
      f = e;
      e = (d + temp1) & 0xffffffff;
      d = c;
      c = b;
      b = a;
      a = (temp1 + temp2) & 0xffffffff;
    }

    h0 = (h0 + a) & 0xffffffff;
    h1 = (h1 + b) & 0xffffffff;
    h2 = (h2 + c) & 0xffffffff;
    h3 = (h3 + d) & 0xffffffff;
    h4 = (h4 + e) & 0xffffffff;
    h5 = (h5 + f) & 0xffffffff;
    h6 = (h6 + g) & 0xffffffff;
    h7 = (h7 + h) & 0xffffffff;
  }

  return [
    h0,
    h1,
    h2,
    h3,
    h4,
    h5,
    h6,
    h7,
  ].map((v) => v.toRadixString(16).padLeft(8, '0')).join();
}
