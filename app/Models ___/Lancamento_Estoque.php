<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Lancamento_Estoque extends Model
{
    use HasFactory, LogsActivity;

    protected $table = 'lancamento_estoque';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'lanc_produto_id',
        'lanc_data_hora',
        'lanc_quantidade',
        'lanc_preco_uni',
        'lanc_obs',
        'lanc_tipo',
        'lanc_pedido_id',
        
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
