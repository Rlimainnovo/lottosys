<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Gestao_PDV extends Model
{
    use HasFactory;
    protected $table = 'gestao_pdv';
    // Definir os campos que podem ser preenchidos
    protected $fillable = [
        'id',
        'nome_operador',
        'nome_gerente',
        'nome_adm',
        'nome_adm_rua'

    ];

    
}
