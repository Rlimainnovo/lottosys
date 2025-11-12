<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;


class Terminais extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'terminais';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'terminal',
        'gabinete',
        'data_vinculo',
        'id_maquina',
        'status',
        'id_pdv',
        'id_dispositivo',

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
