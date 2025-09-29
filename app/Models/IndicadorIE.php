<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class IndicadorIE extends Model
{
    use HasFactory;

    protected $table = 'indicador_ie_fornecedor';
    protected $fillable = ['descricao', 'id'];

    
}
