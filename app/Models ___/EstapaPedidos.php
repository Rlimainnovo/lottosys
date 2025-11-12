<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class EtapaPedidos extends Model
{
    use HasFactory;

    protected $table = 'etapa_pedidos';
    protected $fillable = ['descricao', 'id'];
}
