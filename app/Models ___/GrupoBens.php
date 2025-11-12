<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class GrupoBens extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'grupo_de_bens_imobilizados';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'grupo',
        'codigo_centro_custo',
        'nome_centro_custo',
        'tipo',
        'business',
        'vida_util',
        'T_depr_Anual',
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
