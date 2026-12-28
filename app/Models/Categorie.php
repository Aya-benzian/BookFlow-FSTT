<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Categorie extends Model
{
    protected $fillable = ['nom'];

    // La recherche (BIB-10) lit la colonne genre : on la garde à jour
    protected static function booted(): void
    {
        static::updated(function (Categorie $categorie) {
            Livre::where('categorie_id', $categorie->id)->update(['genre' => $categorie->nom]);
        });
    }
}
