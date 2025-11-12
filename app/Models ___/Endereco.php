<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Endereco extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'endereco';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'endereco',
        'uf',
        'cidade',
        'cep',
        'bairro',
        'complemento',
        'numero',
        'distrito',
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
