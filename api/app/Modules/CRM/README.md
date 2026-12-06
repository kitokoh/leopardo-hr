# Module CRM (client)

Module borné du CRM interne/client, créé par l'issue #5707 (CRM-V0-03) et
spécifié dans `docs/specifications/MODULE_CRM_INTERNE_CLIENT.md`.

> **Note — ce README remplace les quatre `README.md` de couche**
> (`Application/`, `Domain/`, `Infrastructure/`, `Interfaces/`). Ceux-ci
> annonçaient encore « squelette DDD, les classes arrivent avec CRM-V0-04+ »
> alors que les couches sont désormais peuplées : quatre copies d'un même
> paragraphe devenu faux, qui ne décrivaient plus le code. Le budget
> documentaire (`dev-hub/governance/docs-budget.json`) interdit d'ajouter un
> document sans en consolider un ; les quatre ont donc été fusionnés ici.

## Couches

| Couche | Contenu réel |
| :--- | :--- |
| `Domain/` | Modèles Eloquent du domaine (`CrmAccount`, `CrmActivity`, `CrmCampaign`, `CrmChannel`, `CrmAutomation`…), `Contracts/`, `DTOs/`, `Enums/`, `Events/`, `Exceptions/`, `Support/`. |
| `Application/` | Services d'orchestration (`CampaignService`, `SegmentService`, `CrmEmailService`, `CrmOverdueReminderService`, `CommunicationConsentService`), `CrmDashboardReadModel`, `Actions/`, `Queries/`, `Listeners/`, `DTOs/`. |
| `Infrastructure/` | Dépôts (`CrmLeadRepository`, `CrmChannelMessageRepository`, `CrmImportRepository`), `Integrations/`, `Jobs/`, `Services/`. |
| `Interfaces/` | Contrôleurs HTTP `Api/V1/Controllers/` (`CrmActivityController`, `CrmCampaignController`, `CrmChannelController`, `CrmConsentController`, `CrmAutomationController`…). |

`Console/`, `Policies/` et `Providers/` complètent le module.

## Règles de dépendance

Les imports inter-modules depuis `Modules/CRM` sont contrôlés par
`dev-hub/tools/check-crm-boundary-imports.sh` : `Modules/CRM/**` ne peut jamais
importer un autre module métier, et la garde inverse interdit à un autre module
d'importer `Modules/CRM`.
