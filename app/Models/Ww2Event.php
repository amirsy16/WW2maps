<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ww2Event extends Model
{
    protected $table = 'ww2_events';

    protected $fillable = [
        'event_id',
        'title',
        'date',
        'lat',
        'lng',
        'type',
        'side',
        'importance',
        'description',
        'metadata',
    ];

    protected $casts = [
        'date'        => 'date',
        'lat'         => 'float',
        'lng'         => 'float',
        'importance'  => 'integer',
        // Multilingual fields stored as JSON: { "en": "...", "id": "..." }
        'title'       => 'array',
        'description' => 'array',
        'metadata'    => 'array',
    ];
}
