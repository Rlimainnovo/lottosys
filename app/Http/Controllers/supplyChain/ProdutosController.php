<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ProdutosController extends Controller
{
    protected function isPjax(Request $r): bool
    {
        return (bool) $r->header('X-PJAX') || $r->boolean('_pjax');
    }

    /** Helper: normaliza número em string pt-BR (ex.: "1.234,56" -> 1234.56) */
    protected function normalizeDecimal(null|string|float $v, int $scale = 2): ?float
    {
        if ($v === null || $v === '') return null;
        if (is_numeric($v)) return round((float)$v, $scale);
        // remove tudo que não seja dígito/coma/ponto
        $s = preg_replace('/[^0-9,.\-]/', '', (string)$v);
        // se tiver vírgula, troca por ponto (tratando "1.234,56")
        if (str_contains($s, ',')) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        }
        if ($s === '' || $s === '-' || $s === '.')
            return null;
        return round((float)$s, $scale);
    }

    /**
     * Gera o próximo SKU numérico livre.
     * - ignora SKUs não numéricos
     * - pega o maior valor numérico e soma 1
     * - preenche com zeros à esquerda (6 dígitos, ajuste se quiser)
     */
    protected function generateNextSku(int $pad = 6): string
    {
        $max = DB::table('produtos')
            ->selectRaw("MAX(CASE WHEN sku REGEXP '^[0-9]+$' THEN CAST(sku AS UNSIGNED) ELSE 0 END) as m")
            ->value('m');

        $next = ((int) $max) + 1;

        return str_pad((string) $next, $pad, '0', STR_PAD_LEFT);
    }

    /** INDEX: Lista de produtos (usa agregações p/ estoque) */
    public function indexProdutos(Request $request)
    {
        // filtros simples (podemos expandir depois)
        $q    = trim((string)$request->input('q', ''));
        $ncm  = trim((string)$request->input('ncm', ''));
        $ativo = $request->input('ativo', null); // 1/0/null

        $produtosQ = DB::table('produtos as p')
            ->leftJoin('produto_fiscal as pf', 'pf.produto_id', '=', 'p.id')
            ->leftJoin('produto_deposito_saldo as s', 's.produto_id', '=', 'p.id')
            ->selectRaw("
                p.id,
                p.sku,
                p.nome_descricao,
                p.apelido,
                COALESCE(p.u_com, p.u_trib, 'UN') as unidade,
                p.preco,
                COALESCE(SUM(s.qtd_fisica),0)       as estoque_fisico,
                COALESCE(SUM(s.qtd_reservada),0)    as estoque_reservado,
                COALESCE(SUM(s.qtd_fisica - s.qtd_reservada),0) as estoque_disponivel
            ")
            ->groupBy('p.id', 'p.sku', 'p.nome_descricao', 'p.apelido', 'p.u_com', 'p.u_trib', 'p.preco');

        if ($q !== '') {
            $produtosQ->where(function ($w) use ($q) {
                $w->where('p.sku', 'like', "%{$q}%")
                    ->orWhere('p.nome_descricao', 'like', "%{$q}%")
                    ->orWhere('p.apelido', 'like', "%{$q}%");
            });
        }
        if ($ncm !== '') {
            $produtosQ->where('p.ncm', 'like', "%{$ncm}%");
        }
        if ($ativo !== null && $ativo !== '') {
            $produtosQ->where('p.ativo', '=', (int)$ativo);
        }

        $produtos = $produtosQ->orderBy('p.id', 'asc')->get();

        $view = view('supplyChain.cadastros.produtos.index_produtos', compact('produtos'));
        return $this->isPjax($request) ? $view->render() : $view;
    }

    public function cadProdutos(Request $request)
    {
        // listas auxiliares (seu SQL direto, sem model)
        $fornecedores = DB::table('fornecedor')
            ->select('id', 'nome')
            ->where('ativo', 1)
            ->orderBy('nome')
            ->get();

        $depositos = DB::table('depositos')
            ->select('id', 'nome')
            ->orderBy('nome')
            ->get();

        $categorias = DB::table('tipo_item')
            ->select('id', 'descricao as nome')
            ->where('id_status', 1)
            ->orderBy('descricao')
            ->get();

        $ncms = DB::table('ncm')
            ->orderBy('codigo')
            ->select('id', 'codigo', 'descricao')
            ->get();

        $nextSku = $this->generateNextSku(); // <- AQUI

        $viewName = 'supplyChain.cadastros.produtos.cad_produtos';
        $data     = compact('fornecedores', 'depositos', 'categorias', 'nextSku', 'ncms');

        // Se for PJAX, devolve só o miolo do formulário (sem layout)
        if ($request->header('X-PJAX') || $request->boolean('_pjax')) {
            return view($viewName, $data);
        }

        // Acesso direto: renderiza a página principal e injeta o parcial na aba Produtos
        return view('supplyChain.index', [
            'activeTab'    => 'produtos-pill',                                  // deixa a aba Produtos ativa
            'initialProds' => view($viewName, $data)->render(),                 // conteúdo inicial do #retorno_prods
        ]);
    }

    public function fornecedorInfo(Request $request, $id)
    {
        $id = (int) $id;
        if ($id <= 0) {
            return response()->json(['ok' => false, 'message' => 'Fornecedor inválido'], 422);
        }

        $row = DB::table('fornecedor as f')
            ->leftJoin('endereco as e', 'e.id', '=', 'f.endereco_id')
            ->leftJoin('contato_fornecedor as cf', 'cf.id', '=', 'f.contato_fornecedor_id')
            ->leftJoin('contato_adicional_fornecedor as caf', 'caf.id', '=', 'f.contato_adicional_fornecedor_id')
            ->select(
                // básicos do fornecedor
                'f.id as id_fornecedor',
                'f.nome_fantasia',
                'f.cnpj',
                'f.inscricao_estadual',

                // endereço
                'e.endereco as e_endereco',
                'e.uf as e_uf',
                'e.cidade as e_cidade',
                'e.cep as e_cep',
                'e.bairro as e_bairro',
                'e.numero as e_numero',
                'e.distrito as e_distrito',
                'e.complemento as e_complemento',
                'e.pais as e_pais',
                'e.cod_pais as e_cod_pais',
                'e.cod_ibge_municipio as e_cod_ibge_municipio',

                // contato principal
                'cf.telefone as cf_telefone',
                'cf.celular as cf_celular',
                'cf.email as cf_email',
                'cf.informacao_contato as cf_info',

                // contato adicional
                'caf.nome as caf_nome',
                'caf.email as caf_email',
                'caf.celular as caf_celular'
            )
            ->where('f.id', $id)
            ->first();

        if (!$row) {
            return response()->json(['ok' => false, 'message' => 'Fornecedor não encontrado'], 404);
        }

        // monta resposta estruturada
        $payload = [
            'id_fornecedor'     => $row->id_fornecedor,
            'nome_fantasia'     => $row->nome_fantasia,
            'cnpj'              => $row->cnpj,
            'inscricao_estadual' => $row->inscricao_estadual,

            'endereco' => [
                'endereco'           => $row->e_endereco,
                'numero'             => $row->e_numero,
                'complemento'        => $row->e_complemento,
                'bairro'             => $row->e_bairro,
                'distrito'           => $row->e_distrito,
                'cidade'             => $row->e_cidade,
                'uf'                 => $row->e_uf,
                'cep'                => $row->e_cep,
                'pais'               => $row->e_pais,
                'cod_pais'           => $row->e_cod_pais,
                'cod_ibge_municipio' => $row->e_cod_ibge_municipio,
            ],

            'contato_fornecedor' => [
                'telefone'           => $row->cf_telefone,
                'celular'            => $row->cf_celular,
                'email'              => $row->cf_email,
                'informacao_contato' => $row->cf_info,
            ],

            'contato_adicional_fornecedor' => [
                'nome'   => $row->caf_nome,
                'email'  => $row->caf_email,
                'celular' => $row->caf_celular,
            ],
        ];

        return response()->json(['ok' => true, 'dadosFornecedor' => $payload]);
    }
}
