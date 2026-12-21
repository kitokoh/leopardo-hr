# Zeat / Gvoyage : contrôle navigateur des liens professionnels (lecture seule)

Première étape de [#10645](https://github.com/kitokoh/leopardo-hr/issues/10645). Exécuter avec les deux apps autonomes, le portail commun et le Pro Dashboard démarrés depuis le candidat contre les services de test **locaux**. Exposer chaque application en HTTP sur un port propre de `127.0.0.1`. Les quatre origines doivent être distinctes. La suite n'utilise pas les valeurs par défaut du smoke prod et ne démarre pas l'API ou la boîte de test.

Depuis `front/web`, après installation des dépendances et de Chromium Playwright :

~~~bash
E2E_HANDOFF_RESTAURANT_ORIGIN=http://127.0.0.1:3010 \
E2E_HANDOFF_TRAVEL_ORIGIN=http://127.0.0.1:3014 \
E2E_HANDOFF_PORTAL_ORIGIN=http://127.0.0.1:3000 \
E2E_HANDOFF_DASHBOARD_ORIGIN=http://127.0.0.1:3003 \
npx playwright test --config=playwright.isolated-pro-handoff.config.ts
~~~

Configurer aussi PORTAL_APP_URL et DASHBOARD_APP_URL dans les deux apps de vitrine, avec les valeurs de E2E_HANDOFF_PORTAL_ORIGIN et E2E_HANDOFF_DASHBOARD_ORIGIN. En local, un lien restant dirigé vers un Worker ou un domaine public échoue, même si l'accueil répond. Ne pas ajouter de filtre `--grep` : le verdict est rouge si un métier ne passe pas. Rapport : `test-results/isolated-pro-handoff.json` ; traces conservées sur échec. Pour utiliser Edge déjà installé sur Windows, définir `E2E_HANDOFF_BROWSER_CHANNEL=msedge`.

Le contrôle vérifie le nom visible sur la vitrine, la navigation jusqu'aux vrais formulaires et les paramètres métier. Les requêtes navigateur sont limitées aux quatre origines locales en GET/HEAD et les redirections sont refusées. **Aucun formulaire n'est soumis**. Un succès ne valide ni la marque affichée une fois sur le formulaire commun, ni la réception d'un code, ni l'activation, la commande cuisine ou la réservation. La partie avec écritures et le job CI utilisant une base et une boîte isolées restent à livrer sous #10645. Ne pas utiliser le funnel de smoke prod pour ce travail.
