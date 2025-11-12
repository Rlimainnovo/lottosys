<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Endereco_PDV extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'endereco_pdv';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'cep',
        'logradouro',
        'numero',
        'bairro',
        'uf',
        'cidade',
        'referencia',
        'distrito'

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
