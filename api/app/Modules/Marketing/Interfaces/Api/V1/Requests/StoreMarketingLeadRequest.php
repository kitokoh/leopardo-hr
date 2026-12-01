<?php

declare(strict_types=1);

namespace App\Modules\Marketing\Interfaces\Api\V1\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMarketingLeadRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'external_id' => ['required', 'string', 'max:80'],
            'type' => ['required', 'string', 'in:signup,demo_request,newsletter,contact,solution_survey,equity_interest'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'locale' => ['sometimes', 'string', 'max:5'],
            'country' => ['sometimes', 'nullable', 'string', 'max:2'],
            'page' => ['sometimes', 'nullable', 'string', 'max:300'],
            'source' => ['sometimes', 'nullable', 'string', 'max:120'],
            'campaign' => ['sometimes', 'nullable', 'string', 'max:120'],
            'ip' => ['sometimes', 'nullable', 'string', 'max:64'],
            'referrer' => ['sometimes', 'nullable', 'string', 'max:500'],
            'payload' => ['sometimes', 'nullable', 'array'],
            // #10066 — champs de qualification, validés ici pour que le score
            // ne soit jamais calculé sur une valeur hors barème. Les tranches
            // d'effectif vont au-delà de `500+` : sans `1001-5000` et
            // `5000+`, un groupe de 5 000 salariés était indistinguable d'une
            // PME de 600, donc la cible entreprise était invisible.
            'payload.employees' => ['sometimes', 'nullable', 'string', 'in:1-10,11-50,51-200,201-500,501-1000,1001-5000,5000+'],
            'payload.legal_entities' => ['sometimes', 'nullable', 'string', 'in:1,2-5,6-20,20+'],
            // `cfo` / `daf` : la stratégie dit « on entre par le DAF, jamais
            // par la DRH » (REPOSITIONNEMENT_2026.md l. 124) — sans ces deux
            // valeurs, le contact déclencheur n'était pas capturable.
            'payload.role' => ['sometimes', 'nullable', 'string', 'in:founder,manager,hr,operations,cfo,daf,other'],
            'payload.sector' => ['sometimes', 'nullable', 'string', 'in:travel,restaurant,retail,hospitality,trade,pharmacy,mobility,education,healthcare,construction,logistics,other'],
            'payload.current_tool' => ['sometimes', 'nullable', 'string', 'in:legacy_onprem,competitor_ending,competitor,spreadsheets,none'],
            'payload.deadline' => ['sometimes', 'nullable', 'string', 'in:immediate,quarter,year,none'],
            'crm_forwarded' => ['sometimes', 'boolean'],
            'email_forwarded' => ['sometimes', 'boolean'],
            'captured_at' => ['sometimes', 'nullable', 'date'],
        ];
    }

    /**
     * #10102 — `validated()` ne rend QUE les clés qui portent une règle.
     *
     * Depuis #10066, `payload` a des sous-règles (`payload.employees`,
     * `payload.role`…) pour que le score ne soit jamais calculé sur une
     * valeur hors barème. Effet de bord : Laravel remplace `payload` par le
     * sous-ensemble validé, donc `name`, `phone`, `amount_bracket`,
     * `message` et `consent` — les champs métier du formulaire « prendre des
     * parts » (#8440) — étaient **silencieusement supprimés** avant d'être
     * persistés. Le lead arrivait en base amputé de tout son contenu.
     *
     * On garde les sous-règles (elles rejettent bien une valeur hors barème)
     * mais on restitue le payload BRUT : la validation sert à refuser, pas à
     * filtrer la donnée métier.
     *
     * @return array<string, mixed>
     */
    public function validated($key = null, $default = null): mixed
    {
        /** @var array<string, mixed> $validated */
        $validated = parent::validated();

        if ($this->has('payload')) {
            // `input()` rend `mixed` : on ne peut pas se fier au type déclaré
            // par la PHPDoc de `validated()`, qui ne décrit que le cas
            // nominal. Un `payload` scalaire (formulaire malformé) doit
            // rester `null` plutôt que d'être persisté tel quel.
            $raw = $this->input('payload');
            $validated['payload'] = is_array($raw) ? $raw : null;
        }

        return $validated;
    }
}
