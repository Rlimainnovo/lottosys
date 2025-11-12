<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class TipoItem extends Model
{
    use HasFactory;
    protected $table = 'tipo_item';
    protected $fillable = ['descricao', 'id']; // Campos preenchíveis
}
