<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OrigemTributos extends Model
{
    use HasFactory;
    
    protected $table = 'origem_tributo';
    protected $fillable = ['descricao', 'id']; // Campos preenchíveis
}
