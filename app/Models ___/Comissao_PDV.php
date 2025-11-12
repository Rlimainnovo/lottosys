<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Comissao_PDV extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'comissao_pdv';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'pdv',
        'operador',
        'gerente'       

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
