<?php

namespace App\Models;

use App\Models\Concerns\PerteneceAUnParticipante;
use Database\Factories\ContactoEmergenciaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;

/**
 * A quién avisar si a un participante le pasa algo (RF-M2-04). Solo lo ven el Administrador y el Organizador
 * (RNF-32).
 */
#[Fillable(['nombre_contacto', 'parentesco', 'telefono'])]
class ContactoEmergencia extends ModelBase
{
    /** @use HasFactory<ContactoEmergenciaFactory> */
    use HasFactory, PerteneceAUnParticipante;

    protected $table = 'contactos_emergencia';

    protected $primaryKey = 'id_contacto';
}
