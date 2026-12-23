<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlayerReport extends Model
{
    /** Motifs fermés : aucun texte libre n'est demandé aux enfants. */
    public const REASONS = ['bad_name', 'bad_tournament', 'cheating'];

    protected $fillable = ['reporter_id', 'player_id', 'reason', 'resolved'];

    protected $attributes = ['resolved' => false];

    protected function casts(): array
    {
        return ['resolved' => 'boolean'];
    }
}
