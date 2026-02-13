<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class MovSelectsController extends Controller
{
    public function depositos(): JsonResponse
    {
        $list = DB::table('depositos')->select('id','nome')->orderBy('nome')->get();
        return response()->json($list);
    }

    public function galpoesPorDeposito(int $id): JsonResponse
    {
        $list = DB::table('galpoes')->where('deposito_id',$id)->orderBy('nome')->get(['id','nome']);
        return response()->json($list);
    }

    public function locaisPorGalpao(int $id): JsonResponse
    {
        $list = DB::table('locais as lc')
            ->where('lc.galpao_id',$id)
            ->selectRaw("lc.id, COALESCE(lc.codigo, lc.local, CONCAT('Local #', lc.id)) as nome")
            ->orderBy('nome')->get();
        return response()->json($list);
    }

    public function resolveGalpao(int $id): JsonResponse
    {
        $g = DB::table('galpoes')->where('id',$id)->first(['id','deposito_id']);
        if (!$g) return response()->json(['message'=>'Galpão não encontrado'],404);
        return response()->json($g);
    }

    public function resolveLocal(int $id): JsonResponse
    {
        $row = DB::table('locais as lc')
            ->join('galpoes as g','g.id','=','lc.galpao_id')
            ->where('lc.id',$id)
            ->first(['lc.id','lc.galpao_id','g.deposito_id']);
        if (!$row) return response()->json(['message'=>'Local não encontrado'],404);
        return response()->json($row);
    }

    /** LISTAR TODOS OS GALPÕES (com deposito_id) */
    public function galpoesAll(): JsonResponse
    {
        $list = DB::table('galpoes')->select('id','nome','deposito_id')->orderBy('nome')->get();
        return response()->json($list);
    }

    /** LISTAR TODOS OS LOCAIS (com galpao_id e deposito_id) */
    public function locaisAll(): JsonResponse
    {
        $list = DB::table('locais as lc')
            ->join('galpoes as g','g.id','=','lc.galpao_id')
            ->selectRaw("
                lc.id,
                lc.galpao_id,
                g.deposito_id,
                COALESCE(lc.codigo, lc.local, CONCAT('Local #', lc.id)) as nome
            ")
            ->orderBy('nome')
            ->get();
        return response()->json($list);
    }
}
