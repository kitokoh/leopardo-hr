<?php

declare(strict_types=1);

namespace App\Modules\Production\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Profil « producteur » d'un collaborateur (BC-42, issue #10057).
 *
 * Le besoin dit : « si un collaborateur se declare producteur, il doit
 * pouvoir gerer la production de ses differentes commandes ».
 *
 * On ne cree PAS un role global : le depot a deja `EmployeeResourceAssignment`
 * (#7598) qui donne un acces NOMME a une ressource, a un niveau ordonne.
 * Ce profil est la DECLARATION d'appartenance a la fonction ; le PERIMETRE
 * reel (quels ateliers) reste porte par les assignations de ressource.
 *
 * Separer les deux permet a un producteur de changer d'atelier sans perdre
 * son statut, et a un responsable de lui retirer un atelier sans le
 * radier de la fonction.
 *
 * @property int $id
 * @property string $company_id
 * @property int $employee_id
 * @property bool $is_active
 * @property Carbon|null $declared_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static> query()
 *
 * @mixin Builder<static>
 */
class ProductionProducerProfile extends Model
{
    use BelongsToCompany;

    protected $table = 'production_producer_profiles';

    protected $fillable = [
        'company_id',
        'employee_id',
        'is_active',
        'declared_at',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'declared_at' => 'datetime',
        ];
    }
}
