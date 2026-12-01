<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicationMember extends Model
{
    protected $fillable = [
        'application_id',
        'name',
        'email',
        'school',
        'major',
    ];

    public function application(): BelongsTo
    {
        return $this->belongsTo(Application::class);
    }
}
