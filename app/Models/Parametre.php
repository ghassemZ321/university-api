<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parametre extends Model
{
    public $timestamps  = false;
    protected $table    = 'parametres';
    protected $fillable = ['cle', 'valeur'];

    public static function get(string $cle, string $defaut = null): ?string
    {
        return static::where('cle', $cle)->value('valeur') ?? $defaut;
    }

    public static function set(string $cle, string $valeur): void
    {
        static::updateOrCreate(['cle' => $cle], ['valeur' => $valeur]);
    }
}