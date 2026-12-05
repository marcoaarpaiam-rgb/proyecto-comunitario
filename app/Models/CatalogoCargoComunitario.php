<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CatalogoCargoComunitario extends Model
{
    protected $table = 'catalogo_cargo_comunitario';
    protected $primaryKey = 'ccc_id';
    public $timestamps = false;

    protected $fillable = [
        'ccc_nombre',
        'ccc_status',
        'ccc_id_usu_created',
    ];

    protected $casts = [
        'ccc_status' => 'boolean',
    ];
}
