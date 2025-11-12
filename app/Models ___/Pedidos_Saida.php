<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Pedidos_Saida extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'pedido_saida';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'ped_dt_entrada',
        'ped_dt_saida',
        'ped_dt_prevista',
        'ped_tipo_pedido_id',
        'ped_etapa_id',
        'ped_natureza_ope',
        'ped_vendedor_id',
        'ped_produtos_id',
        'ped_calculos_pedido_id',
        'ped_pagamento_id',
        'ped_transporte_id',
        'ped_observacoes',
        'ped_observacoes_internas',        
        'ped_destinatario_id', 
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
