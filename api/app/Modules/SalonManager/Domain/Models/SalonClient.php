<?php

declare(strict_types=1);

namespace App\Modules\SalonManager\Domain\Models;

use App\Shared\Traits\BelongsToCompany;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Fiche client du salon — SALON-001.
 *
 * Les données personnelles (téléphone, e-mail, date de naissance, notes) sont
 * chiffrées au repos par les casts `encrypted`. Un chiffré Laravel n'étant pas
 * déterministe, elles ne sont PAS interrogeables en SQL : la réservation en
 * ligne retrouve un client existant par `contact_hash` (HMAC-SHA256 du contact
 * normalisé, calculé côté serveur), jamais par déchiffrement de la table.
 *
 * Aucune suppression physique : `status = archived`.
 *
 * @property int $id
 * @property string $company_id
 * @property string $reference
 * @property string $full_name
 * @property string|null $phone_encrypted
 * @property string|null $email_encrypted
 * @property string|null $birth_date_encrypted
 * @property string|null $notes_encrypted
 * @property string|null $contact_hash
 * @property int|null $preferred_staff_id
 * @property string $status
 *
 * @mixin Builder<static>
 */
class SalonClient extends Model
{
    use BelongsToCompany;

    public const STATUS_ACTIVE = 'active';

    public const STATUS_ARCHIVED = 'archived';

    /** @var list<string> */
    public const STATUSES = [self::STATUS_ACTIVE, self::STATUS_ARCHIVED];

    protected $table = 'salon_clients';

    protected $fillable = [
        'company_id',
        'reference',
        'full_name',
        'phone_encrypted',
        'email_encrypted',
        'birth_date_encrypted',
        'notes_encrypted',
        'contact_hash',
        'preferred_staff_id',
        'status',
    ];

    protected $casts = [
        'phone_encrypted' => 'encrypted',
        'email_encrypted' => 'encrypted',
        'birth_date_encrypted' => 'encrypted',
        'notes_encrypted' => 'encrypted',
        'preferred_staff_id' => 'integer',
    ];

    protected $hidden = [
        'phone_encrypted',
        'email_encrypted',
        'birth_date_encrypted',
        'notes_encrypted',
        'contact_hash',
    ];
}
