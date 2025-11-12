<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Fornecedores extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'fornecedor';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'cnpj',
        'cpf',
        'inscricao_estadual',
        'id_estrangeiro',
        'rg',
        'orgao_emissor',
        'nome',
        'nome_fantasia',
        'id_login',
        'status',
        'tipo_fornecedor_id',
        'faturamento_fornecedor_id',
        'indicador_ie_fornecedor_id',
        'contato_adicional_fornecedor_id',
        'contato_fornecedor_id',
        'endereco_id',
        'atuacao',
        'obs',
        'atua_cliente',
        'atua_forn',
        'atua_transp',
        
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
