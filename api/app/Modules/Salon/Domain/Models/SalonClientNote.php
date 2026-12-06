<?php

declare(strict_types=1);

namespace App\Modules\Salon\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Note interne du salon sur un client.
 *
 * PRIVÉ : jamais renvoyée à l'espace client. Elle sert au coiffeur (formule
 * de couleur, préférences, historique de conversation) et n'est lisible que
 * par l'équipe du salon.
 *
 * @property int $id
 * @property string $company_id
 * @property int $client_user_id
 * @property int $author_user_id
 * @property string $body
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @mixin Builder<static>
 */
class SalonClientNote extends Model
{
    use BelongsToCompany;

    protected $table = 'salon_client_notes';

    protected $fillable = [
        'company_id',
        'client_user_id',
        'author_user_id',
        'body',
    ];

    protected $casts = [
        'id' => 'integer',
        'client_user_id' => 'integer',
        'author_user_id' => 'integer',
    ];
}
