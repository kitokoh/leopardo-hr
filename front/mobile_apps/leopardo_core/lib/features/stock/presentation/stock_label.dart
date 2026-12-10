import 'package:material_ui/material_ui.dart';
import 'package:qr_flutter/qr_flutter.dart';

import 'package:leopardo_core/core/theme/app_colors.dart';
import 'package:leopardo_core/core/theme/app_typography.dart';
import 'package:leopardo_core/core/widgets/mobile_surface.dart';

/// Etiquette d'un article : ce qui est imprime et colle sur le produit.
///
/// Le code porte est le **code-barres** quand il existe (c'est ce que lit une
/// douchette de caisse), sinon le **SKU** (identifiant interne stable). Le QR
/// encode la meme valeur : un telephone peut donc scanner l'etiquette avec
/// l'ecran de reception, sans douchette dediee.
///
/// Pourquoi c'est necessaire : un article produit en interne n'a souvent
/// aucun code-barres fournisseur. Sans generation d'etiquette, il reste
/// impossible a scanner — le scan ne sert alors qu'aux articles achetes tout
/// faits.
class StockLabel {
  const StockLabel({
    required this.productName,
    this.sku,
    this.barcode,
    this.priceMinor,
    this.currency,
    this.unit,
  });

  final String productName;
  final String? sku;
  final String? barcode;
  final int? priceMinor;
  final String? currency;
  final String? unit;

  /// Valeur encodee dans le QR et imprimee sous forme lisible.
  ///
  /// Le code-barres prime : c'est la valeur que la caisse et la reception
  /// resolvent par `by-barcode`. Le SKU n'est qu'un repli quand l'article
  /// n'a pas encore de code.
  String get code {
    final b = barcode?.trim();
    if (b != null && b.isNotEmpty) {
      return b;
    }

    return sku?.trim() ?? '';
  }

  /// Un article sans code ne peut pas etre etiquete de facon scannable.
  bool get isScannable => code.isNotEmpty;

  /// Prix formate pour l'etiquette (« 1 250 FCFA »), null si inconnu.
  String? get priceLabel {
    if (priceMinor == null) {
      return null;
    }

    final units = priceMinor! ~/ 100;
    final cents = priceMinor! % 100;
    final suffix = currency == null ? '' : ' $currency';

    return cents == 0
        ? '$units$suffix'
        : '$units,${cents.toString().padLeft(2, '0')}$suffix';
  }
}

/// Generateur ESC/POS d'une etiquette QR + texte.
///
/// Reutilise le meme canal d'impression que les tickets (imprimante Bluetooth
/// 58 mm deja appairee) : aucune dependance nouvelle, aucun service a
/// configurer. Le QR est emis par la commande native `GS ( k`, donc
/// l'imprimante le rend elle-meme — pas besoin d'envoyer une image bitmap,
/// qui serait illisible sur du papier thermique 58 mm.
class StockLabelEscPos {
  const StockLabelEscPos({this.moduleSize = 6});

  /// Taille d'un module du QR (1-16). 6 reste lisible a ~10 cm.
  final int moduleSize;

  /// Rend l'etiquette complete en octets ESC/POS.
  List<int> render(StockLabel label) {
    final bytes = <int>[];

    // Init imprimante.
    bytes.addAll(const [0x1B, 0x40]);

    // Nom de l'article, centre et gras.
    bytes.addAll(const [0x1B, 0x61, 0x01]); // alignement centre
    bytes.addAll(const [0x1B, 0x45, 0x01]); // gras
    bytes.addAll(_encodeText(label.productName));
    bytes.add(0x0A);
    bytes.addAll(const [0x1B, 0x45, 0x00]); // gras off

    if (label.priceLabel != null) {
      bytes.addAll(_encodeText(label.priceLabel!));
      bytes.add(0x0A);
    }

    if (label.isScannable) {
      bytes.add(0x0A);
      bytes.addAll(_qrCommand(label.code));
      bytes.add(0x0A);
    }

    // Code en clair sous le QR : si le scan echoue, la saisie manuelle reste
    // possible — une etiquette illisible ne doit pas bloquer une reception.
    bytes.addAll(_encodeText(label.code));
    bytes.add(0x0A);

    if (label.sku != null &&
        label.sku!.trim().isNotEmpty &&
        label.sku != label.code) {
      bytes.addAll(_encodeText('SKU ${label.sku!.trim()}'));
      bytes.add(0x0A);
    }

    // Avance papier + coupe.
    bytes.addAll(const [0x0A, 0x0A, 0x0A]);
    bytes.addAll(const [0x1D, 0x56, 0x01]);

    return bytes;
  }

  /// Commande ESC/POS de QR code (`GS ( k`), modele 2.
  List<int> _qrCommand(String data) {
    final payload = data.codeUnits;
    final length = payload.length + 3;
    final pL = length & 0xFF;
    final pH = (length >> 8) & 0xFF;

    return <int>[
      // Modele 2.
      0x1D, 0x28, 0x6B, 0x04, 0x00, 0x31, 0x41, 0x32, 0x00,
      // Taille du module.
      0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x43, moduleSize,
      // Correction d'erreur niveau M.
      0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x45, 0x31,
      // Donnees.
      0x1D, 0x28, 0x6B, pL, pH, 0x31, 0x50, 0x30, ...payload,
      // Impression.
      0x1D, 0x28, 0x6B, 0x03, 0x00, 0x31, 0x51, 0x30,
    ];
  }

  /// Encodage texte : ASCII direct, repli `?` hors plage.
  ///
  /// Les imprimantes thermiques 58 mm n'ont pas de police Unicode : envoyer
  /// des octets UTF-8 multi-octets produirait des caracteres aleatoires.
  List<int> _encodeText(String text) {
    return text.codeUnits
        .map((unit) => unit >= 0x20 && unit <= 0x7E ? unit : 0x3F)
        .toList();
  }
}

/// Apercu a l'ecran d'une etiquette, avec son QR.
///
/// L'apercu montre exactement ce qui sera imprime : le gestionnaire verifie
/// le code avant de coller l'etiquette sur un carton.
class StockLabelPreview extends StatelessWidget {
  const StockLabelPreview({super.key, required this.label});

  final StockLabel label;

  @override
  Widget build(BuildContext context) {
    return MobilePanel(
      color: MobileSurface.chip,
      padding: const EdgeInsets.all(16),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(
            label.productName,
            textAlign: TextAlign.center,
            style: AppTypography.bodySmall.copyWith(
              color: MobileSurface.text,
              fontWeight: FontWeight.w700,
            ),
          ),
          if (label.priceLabel != null) ...[
            const SizedBox(height: 4),
            Text(
              label.priceLabel!,
              style: AppTypography.caption.copyWith(
                color: MobileSurface.secondary,
              ),
            ),
          ],
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(12),
            ),
            child: label.isScannable
                ? QrImageView(
                    data: label.code,
                    version: QrVersions.auto,
                    size: 150,
                    gapless: false,
                    backgroundColor: Colors.white,
                    eyeStyle: const QrEyeStyle(
                      eyeShape: QrEyeShape.square,
                      color: AppColors.mobileDarkBg,
                    ),
                    dataModuleStyle: const QrDataModuleStyle(
                      dataModuleShape: QrDataModuleShape.square,
                      color: AppColors.mobileDarkBg,
                    ),
                    errorCorrectionLevel: QrErrorCorrectLevel.M,
                  )
                : const SizedBox(
                    width: 150,
                    height: 150,
                    child: Center(
                      child: Icon(Icons.qr_code_2_rounded, size: 48),
                    ),
                  ),
          ),
          const SizedBox(height: 10),
          Text(
            label.isScannable
                ? label.code
                : 'Aucun code : renseignez un code-barres ou un SKU',
            textAlign: TextAlign.center,
            style: AppTypography.caption.copyWith(
              color: label.isScannable ? MobileSurface.text : AppColors.danger,
              fontWeight: FontWeight.w600,
            ),
          ),
        ],
      ),
    );
  }
}
