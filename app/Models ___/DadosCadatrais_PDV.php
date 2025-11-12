<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class DadosCadatrais_PDV extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'dados_cadastrais_pdv';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'nome',
        'business',
        'tp_estabelecimento',
        'cnpj',
        'contribuinte',
        'i_estadual',
        'rg',
        'orgao_emissor',
        'endereco_id',
        'gestao_id',
        'contato_id',
        'comissao_id',
        'terminais_id',
        'tipo_pdv'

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
