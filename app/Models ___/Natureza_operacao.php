<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Natureza_operacao extends Model
{
    use HasFactory;
    protected $table = 'Natureza_operacao';
    protected $fillable = ['id','grupo_cfop', 'cfop','descricao_cfop']; // Campos preenchíveis
}
