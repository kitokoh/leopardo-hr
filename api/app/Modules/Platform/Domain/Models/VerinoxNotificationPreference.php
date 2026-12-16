<?php

declare(strict_types=1);

namespace App\Modules\Platform\Domain\Models;

use Illuminate\Database\Eloquent\Model;

/** @property int $user_id @property bool $support_email_enabled */
final class VerinoxNotificationPreference extends Model
{
    protected $table = 'verinox_notification_preferences';

    protected $primaryKey = 'user_id';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = ['user_id', 'support_email_enabled'];

    protected function casts(): array
    {
        return ['support_email_enabled' => 'boolean'];
    }
}
