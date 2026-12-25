<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Le reste de la progression : lecture du Coran, noms d'Allah, arabe, chapelet… */
#[Fillable(['data'])]
class Extra extends Model
{
    protected function casts(): array
    {
        return [
            // `object` et non `array` : une table vide doit rester `{}` pour l'application.
            'data' => 'object',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
