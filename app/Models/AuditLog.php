<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Journal des actions de l'administration. Il ne se modifie et ne s'efface pas depuis le site. */
class AuditLog extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['user_id', 'username', 'action', 'target', 'changes'];

    protected function casts(): array
    {
        return ['changes' => 'array'];
    }
}
