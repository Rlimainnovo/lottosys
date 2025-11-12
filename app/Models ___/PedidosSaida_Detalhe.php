<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class PedidosSaida_Detalhe extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'pedido_saida_detalhes';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'det_pedido_id',
        'det_produto_id',
        'det_quantidade',
        'det_valor_uni',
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
