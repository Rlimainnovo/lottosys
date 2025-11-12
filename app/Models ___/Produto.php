<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Produto extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'produtos';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'id_tipo_item',
        'id_origem_tributo',
        'id_unidade',
        'id_status',
        'id_fornecedor',
        'nome_descricao',
        'sku',
        'apelido',
        'cod_forn_nota',
        'preco',        
        'ncm',
        'cest',
        'valor_ad',
        'icms',
        'ipi',
        'pis',
        'cofins',
        'icms_st',
        'pisco_monofasico',        
        'distrito',        
        'estoque_minimo',
        'estoque_maximo',
        'prazo_reposicao',        
        'anexo',
        'obs',
        'vendedor',
        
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
