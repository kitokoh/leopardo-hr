import 'dart:io';

import 'package:flutter_test/flutter_test.dart';

/// #10314 — les 8 apps dédiées ne peuvent pas partager la même icône de
/// lancement.
///
/// ## Pourquoi ce test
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
/// ## Ce que le test refuse
///
/// 1. Deux apps dédiées avec des octets d'icône identiques (comparaison par
///    hash, jamais par nom de fichier — un renommage ne doit pas suffire).
/// 2. Une app dédiée dont l'icône de lancement est introuvable.
///
/// La liste des apps est celle de
/// `docs/architecture/IDENTITES_PARTIES_INDEPENDANTES.md` §4.
void main() {
  /// Les 8 apps dédiées, une par verticale (doc §4).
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

  /// Densités Android où l'icône de lancement doit exister. `xxhdpi` est la
  /// référence de comparaison (celle que le doc cite) ; les autres sont
  /// vérifiées pour qu'une app ne puisse pas n'avoir qu'une seule densité.
  const densities = <String>[
    'mipmap-mdpi',
    'mipmap-hdpi',
    'mipmap-xhdpi',
    'mipmap-xxhdpi',
    'mipmap-xxxhdpi',
  ];

  /// Racine `front/mobile_apps` — ce test vit dans `leopardo_surface/test/`.
  final appsRoot = Directory('../');

  File launcherIcon(String app, String density) => File(
        '${appsRoot.path}/$app/android/app/src/main/res/$density/ic_launcher.png',
      );

  test('les 8 apps dédiées sont présentes sur le disque', () {
    final missing = dedicatedApps
        .where((app) => !Directory('${appsRoot.path}/$app').existsSync())
        .toList();

    expect(
      missing,
      isEmpty,
      reason:
          'Apps dédiées absentes de front/mobile_apps : ${missing.join(', ')}. '
          'La liste de ce test doit rester alignée sur '
          'docs/architecture/IDENTITES_PARTIES_INDEPENDANTES.md §4.',
    );
  });

  test('chaque app dédiée a une icône de lancement à chaque densité', () {
    final missing = <String>[];

    for (final app in dedicatedApps) {
      for (final density in densities) {
        final icon = launcherIcon(app, density);
        if (!icon.existsSync() || icon.lengthSync() == 0) {
          missing.add('$app/$density/ic_launcher.png');
        }
      }
    }

    expect(
      missing,
      isEmpty,
      reason: 'Icônes de lancement introuvables ou vides :\n - '
          '${missing.join('\n - ')}',
    );
  });

  test('deux apps dédiées ne partagent jamais la même icône de lancement', () {
    // Comparaison par contenu (octets), pas par nom de fichier : un
    // renommage ne doit pas suffire à faire passer deux apps pour distinctes.
    final byContent = <String, List<String>>{};

    for (final app in dedicatedApps) {
      final icon = launcherIcon(app, 'mipmap-xxhdpi');
      if (!icon.existsSync()) {
        continue; // déjà signalé par le test précédent
      }
      final key = _contentKey(icon);
      byContent.putIfAbsent(key, () => <String>[]).add(app);
    }

    final collisions = byContent.entries
        .where((entry) => entry.value.length > 1)
        .map((entry) => entry.value.join(' == '))
        .toList();

    expect(
      collisions,
      isEmpty,
      reason: 'Apps dédiées partageant la même icône de lancement '
          '(huit identités de store, une seule icône) :\n - '
          '${collisions.join('\n - ')}',
    );
  });

  test('les icônes de lancement sont distinctes à toutes les densités', () {
    for (final density in densities) {
      final byContent = <String, List<String>>{};

      for (final app in dedicatedApps) {
        final icon = launcherIcon(app, density);
        if (!icon.existsSync()) {
          continue;
        }
        final key = _contentKey(icon);
        byContent.putIfAbsent(key, () => <String>[]).add(app);
      }

      final collisions = byContent.entries
          .where((entry) => entry.value.length > 1)
          .map((entry) => entry.value.join(' == '))
          .toList();

      expect(
        collisions,
        isEmpty,
        reason:
            'Icônes identiques en $density :\n - ${collisions.join('\n - ')}',
      );
    }
  });
}

/// Clé d'identité du CONTENU d'une icône.
///
/// On compare les octets eux-mêmes, jamais le nom de fichier : un renommage ne
/// doit pas suffire à faire passer deux apps pour distinctes. `String` porte
/// l'égalité par valeur en Dart, contrairement à `List<int>` — d'où la
/// conversion, qui reste exacte (chaque octet devient un code unit).
String _contentKey(File icon) => String.fromCharCodes(icon.readAsBytesSync());
