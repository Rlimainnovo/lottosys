<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Gestao_PDV extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'gestao_pdv';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'nome_operador',
        'nome_gerente',
        'nome_adm',
        'nome_adm_rua'

    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();;
        // Chain fluent methods for configuration options
    }
}
