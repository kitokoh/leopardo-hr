# Verinox : routes de compatibilité de l’ancien panel

Le site public (`www.verinox.com.tr`) et le portail client (`panel.verinox.com.tr`) sont deux applications séparées. Les anciennes URL sous `/panel` sont redirigées par le site public vers des routes de compatibilité du portail. Cette carte empêche les liens enregistrés et les favoris de tomber sur le site marketing.

| Ancienne route | Route interne | État dans le nouveau portail |
| --- | --- | --- |
| `/panel` | `/` puis `/giris` | Entrée du portail client |
| `/panel/giris` | `/giris` | Connexion |
| `/panel/hizmetler[/…]` | `/legacy/services[/…]` | Connexion requise ; écran indique que la fonction métier n’est pas encore migrée |
| `/panel/faturalar[/…]` | `/legacy/invoices[/…]` | Connexion requise ; aucune facture simulée |
| `/panel/alan-adlari[/…]` | `/legacy/domains[/…]` | Connexion requise ; aucune donnée de domaine simulée |
| `/panel/bakiye` | `/legacy/balance` | Connexion requise ; aucun solde ni paiement simulé |
| `/panel/bildirimler` | `/legacy/notifications` | Après connexion, ouvre `/hesap/bildirimler`, l’écran de notifications disponible |
| `/panel/destek`, `/panel/destek/yeni`, `/panel/destek/:id` | `/legacy/support[/…]` | Connexion requise ; la liaison à un compte client reste à faire |
| `/panel/yorumlar` | `/legacy/comments` | Connexion requise ; fonction non migrée |
| `/panel/yorum-odul` | `/legacy/comment-reward` | Connexion requise ; fonction non migrée |
| `/panel/carkifelek` | `/legacy/rewards-wheel` | Connexion requise ; fonction non migrée |
| `/panel/alan-adi-pazari` | `/legacy/domain-market` | Connexion requise ; fonction non migrée |

## Sécurité et continuité de session

- Les pages de compatibilité vérifient la session côté serveur avant d’afficher leur état.
- La connexion reprend uniquement une destination interne reconnue sous `/legacy/`. Les destinations absolues, les chemins ambigus et les fonctions inconnues sont rejetés.
- Seuls les paramètres `page`, `status`, `sort` et `tab` avec une valeur courte et simple sont conservés vers la connexion. Les autres paramètres ne sont pas recopiés.
- Les fonctions métier non disponibles affichent un état explicite. Aucune facture, aucun paiement, solde, service ou compte n’est créé ou présenté comme réel.
- Une route inconnue retourne une 404.

## Suite de migration

Cette compatibilité ne remplace pas la migration des écrans et API métier. La couverture des services, de la facturation, du support lié au compte, des domaines, des paiements et des fonctions marketing reste dans [l’issue de migration du panel](https://github.com/kitokoh/leopardo-hr/issues/10677). La configuration des domaines et le parcours complet entre les deux origines nécessitent aussi la mise en place DNS et une validation de production, hors de cette modification.
