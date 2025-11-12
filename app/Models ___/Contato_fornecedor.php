<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Contato_fornecedor extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'contato_fornecedor';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'telefone',
        'celular',
        'email',
        'informacao_contato',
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
