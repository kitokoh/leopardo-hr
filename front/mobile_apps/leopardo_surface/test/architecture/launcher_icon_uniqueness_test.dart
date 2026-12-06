import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// #10314 — Garde : les 8 apps mobiles dédiées n'ont PAS la même icône de
/// lancement.
///
/// ## Pourquoi un test et pas une convention
///
/// La mission « identités propres par partie indépendante » (#10269) a généré
/// une icône de lancement propre à chacune des 8 apps dédiées, à partir de
/// l'icône SVG de sa verticale. Avant ce correctif, les 8 `ic_launcher.png`
/// étaient **le même fichier** (`md5 d616acd6…`) : huit identités de store,
/// une seule icône — l'utilisateur ne pouvait pas distinguer les apps sur son
/// écran d'accueil.
///
/// Rien ne verrouillait ce résultat : une régénération, un copier-coller de
/// `pubspec.yaml` ou un `flutter_launcher_icons` mal configuré pouvait
/// réintroduire l'icône partagée sans qu'aucun check ne s'en aperçoive.
///
/// ## Ce que la garde refuse
///
/// 1. deux apps dédiées dont l'`ic_launcher.png` a le **même contenu**
///    (comparaison octet par octet, jamais par nom de fichier) ;
/// 2. une app dédiée dont l'icône de lancement est **introuvable** (le test
///    échoue au lieu de passer silencieusement) ;
/// 3. une icône qui est encore un **pointeur Git LFS** (130 octets de texte
///    `version https://git-lfs…`) : ce n'est pas une image, et un checkout CI
///    sans LFS ne pourrait pas la rendre.
///
/// La liste des apps est celle de
/// `docs/architecture/IDENTITES_PARTIES_INDEPENDANTES.md` §4.
void main() {
  /// Les 8 applications mobiles dédiées, une par verticale (§4 du document).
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

  /// Chemin de l'icône de lancement Android (densité xxxhdpi, la plus grande).
  File launcherIcon(String app) => File(
        '../$app/android/app/src/main/res/mipmap-xxxhdpi/ic_launcher.png',
      );

  test('chaque app dédiée a une icône de lancement trouvable et réelle', () {
    final missing = <String>[];
    final lfsPointers = <String>[];

    for (final app in dedicatedApps) {
      final file = launcherIcon(app);

      if (!file.existsSync()) {
        missing.add(app);
        continue;
      }

      final bytes = file.readAsBytesSync();

      // Un pointeur LFS fait ~130 octets et commence par « version https:// ».
      final head = String.fromCharCodes(bytes.take(20));
      if (head.startsWith('version https://git-lfs')) {
        lfsPointers.add(app);
      }
    }

    expect(
      missing,
      isEmpty,
      reason: 'Apps dédiées sans icône de lancement '
          '(mipmap-xxxhdpi/ic_launcher.png) : ${missing.join(', ')}',
    );
    expect(
      lfsPointers,
      isEmpty,
      reason: 'Icônes encore en pointeur Git LFS (pas une image) : '
          '${lfsPointers.join(', ')}',
    );
  });

  test('deux apps dédiées ne partagent jamais la même icône de lancement', () {
    // Comparaison OCTET PAR OCTET (aucune dépendance de hachage) : deux
    // fichiers identiques au bit près sont la même icône, quel que soit leur
    // nom ou leur chemin.
    final icons = <String, List<int>>{};

    for (final app in dedicatedApps) {
      final file = launcherIcon(app);
      if (!file.existsSync()) {
        // Couvert par le test précédent : on ne duplique pas l'échec ici.
        continue;
      }

      icons[app] = file.readAsBytesSync();
    }

    final duplicates = <String>[];
    final apps = icons.keys.toList();

    for (var i = 0; i < apps.length; i++) {
      for (var j = i + 1; j < apps.length; j++) {
        final a = icons[apps[i]]!;
        final b = icons[apps[j]]!;

        if (a.length != b.length) continue;

        var identical = true;
        for (var k = 0; k < a.length; k++) {
          if (a[k] != b[k]) {
            identical = false;
            break;
          }
        }

        if (identical) {
          duplicates.add('${apps[i]} == ${apps[j]} (${a.length} octets)');
        }
      }
    }

    expect(
      duplicates,
      isEmpty,
      reason: 'Apps dédiées partageant la même icône de lancement :\n'
          '${duplicates.join('\n')}',
    );
  });
}
