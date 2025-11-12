<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;


class Dispositivo extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'dispositivos';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'id_dispositivo',
        'dispositivo',
        'id_jogo',
        'jogo',
        'data_vinculo',
        'status',
        'id_pdv'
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
