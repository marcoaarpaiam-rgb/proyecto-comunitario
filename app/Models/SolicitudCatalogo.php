<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudCatalogo extends Model
{
    protected $table = 'solicitud_catalogo';
    protected $primaryKey = 'sol_id';
    public $timestamps = false;

    protected $fillable = [
        'sol_tipo',
        'sol_nombre',
        'sol_ubicacion',
        'sol_id_tor',
        'sol_estado',
        'sol_observacion_revision',
        'sol_id_equ',
        'sol_id_usu_solicitante',
        'sol_id_usu_revisor',
    ];

    public function tipoOrganizacion()
    {
        return $this->belongsTo(TipoOrganizacion::class, 'sol_id_tor', 'tor_id');
    }

    public function equipo()
    {
        return $this->belongsTo(Equipo::class, 'sol_id_equ', 'equ_id');
    }

    public function solicitante()
    {
        return $this->belongsTo(Usuario::class, 'sol_id_usu_solicitante', 'usu_id');
    }

    public function revisor()
    {
        return $this->belongsTo(Usuario::class, 'sol_id_usu_revisor', 'usu_id');
    }
}
