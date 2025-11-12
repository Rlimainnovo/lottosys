<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Contato_adicional_fornecedor extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'contato_adicional_fornecedor';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'nome',
        'email',
        'celular',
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
