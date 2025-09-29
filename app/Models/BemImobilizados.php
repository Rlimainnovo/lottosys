<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
//use Spatie\Activitylog\Traits\LogsActivity;
//use Spatie\Activitylog\LogOptions;

class BemImobilizados extends Model
{
    use HasFactory;

    protected $table = 'bens_imobilizado';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'num_patrimonio',
        'desc_produto',
        'tipo_produto',
        'medida',
        'qtd_pcs',
        'valo_unid',
        'valor_total',
        'data_aquisicao',
        'data_ativacao',
        'doc_fiscal',
        'xml_fiscal',
        'uso_do_bem',
        'centro_custo',
        'local_inicial',
        'local_atual',
        'obs',
        'anexo'

    ];

   /* public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logFillable()
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs();;
        // Chain fluent methods for configuration options
    }*/
}
