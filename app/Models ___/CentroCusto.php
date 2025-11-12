<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class CentroCusto extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'centro_custo';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'codigo',
        'nome_centro_custo',
        'tipo',
        'business',
        'responsavel',
        'status'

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
