<?php

namespace App\Http\Controllers\Supplychain;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ProdutosController extends Controller
{
    /* =========================================================
     * Helpers de “partial”
     * ========================================================= */

    private function isPartial(Request $request): bool
    {
        // seu JS envia ?partial=1
        return $request->boolean('partial');
    }

    private function viewIndex(array $data, Request $request)
    {
        return view('supplyChain.cadastros.produtos.index_produtos', $data);
    }

    private function viewCadastro(array $data, Request $request)
    {
        if ($this->isPartial($request)) {
            return view('supplyChain.cadastros.produtos.partials.cad', $data);
        }

        return view('supplyChain.cadastros.produtos.cad_produtos', $data);
    }

    /* =========================================================
     * INDEX
     * ========================================================= */

    public function indexProdutos(Request $request)
    {
        $produtos = DB::table('produtos as p')
            ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
            ->leftJoin('tipo_item as ti', 'ti.id', '=', 'p.id_tipo_item')
            ->leftJoin('origem_tributo as ot', 'ot.id', '=', 'p.id_origem_tributo')
            ->leftJoin('status as st', 'st.id', '=', 'p.id_status')

            // fornecedor preferencial (prioridade=1, ativo=1)
            ->leftJoin('produto_fornecedor as pf', function ($j) {
                $j->on('pf.produto_id', '=', 'p.id')
                    ->where('pf.prioridade', 1)
                    ->where('pf.ativo', 1);
            })
            ->leftJoin('fornecedor as f', 'f.id', '=', 'pf.fornecedor_id')
            ->leftJoin('endereco as e', 'e.id', '=', 'f.endereco_id')
            ->leftJoin('contato_fornecedor as cf', 'cf.id', '=', 'f.contato_fornecedor_id')

            // mostrar apenas ativos
            ->where('p.id_status', 1)

            ->select([
                'p.id',
                'p.sku',
                'p.nome_descricao',
                'p.apelido',
                'p.cod_forn_nota',
                'p.preco',
                'p.id_unidade',
                'p.id_tipo_item',
                'p.id_origem_tributo',
                'p.id_status',
                'p.ncm_id',
                'p.cest',
                'p.valor_ad',
                'p.icms',
                'p.ipi',
                'p.pis',
                'p.cofins',
                'p.icms_st',
                'p.pisco_monofasico',
                'p.distrito',
                'p.vendedor',
                'p.estoque_minimo',
                'p.estoque_maximo',
                'p.prazo_reposicao',
                'p.obs',
                'p.anexo',

                DB::raw('COALESCE(um.sigla,"") as unidade_descricao'),
                DB::raw('COALESCE(ti.descricao,"") as tipo_item_descricao'),
                DB::raw('COALESCE(ot.descricao,"") as origem'),
                DB::raw('COALESCE(st.descricao,"") as status_descricao'),

                'f.id as fornecedor_id',
                'f.nome_fantasia',
                'f.nome',
                'f.cnpj',
                'f.cpf',
                'e.cep',
                'e.endereco',
                'e.numero',
                'e.bairro',
                'cf.telefone',
                'pf.prioridade as fornecedor_prioridade',

                DB::raw('(SELECT pi.caminho
                      FROM produto_imagens pi
                      WHERE pi.produto_id = p.id
                      ORDER BY pi.principal DESC, pi.id ASC
                      LIMIT 1) as img_nome'),
            ])
            ->orderBy('p.id', 'desc')
            ->get()
            ->map(function ($p) {
                $foto = null;

                if (!empty($p->img_nome)) {
                    $raw = $p->img_nome;
                    if (Str::startsWith($raw, ['http://', 'https://']))      $foto = $raw;
                    elseif (Str::startsWith($raw, ['/storage/']))            $foto = url($raw);
                    elseif (Str::contains($raw, '/'))                        $foto = asset('storage/' . ltrim($raw, '/'));
                    else                                                     $foto = asset('storage/produtos/' . $p->id . '/' . $raw);
                } elseif (!empty($p->anexo)) {
                    $raw = $p->anexo;
                    if (Str::startsWith($raw, ['http://', 'https://']))      $foto = $raw;
                    elseif (Str::startsWith($raw, ['/storage/']))            $foto = url($raw);
                    else {
                        $path = ltrim($raw, '/');
                        if (!Str::startsWith($path, 'produtos/')) $path = 'produtos/' . $p->id . '/' . $path;
                        try {
                            $foto = Storage::url($path);
                        } catch (\Throwable $e) {
                            $foto = asset('storage/' . $path);
                        }
                    }
                }

                $p->foto_url = $foto;
                return $p;
            });

        return $this->viewIndex(['produtos' => $produtos], $request);
    }

    /* =========================================================
     * IMAGENS
     * ========================================================= */

    public function tornarImagemPrincipal(int $imagemId)
    {
        $table = 'produto_imagens';
        $pk = Schema::hasColumn($table, 'id') ? 'id'
            : (Schema::hasColumn($table, 'id_imagem') ? 'id_imagem' : 'id');

        $img = DB::table($table)->where($pk, $imagemId)->first();
        if (!$img) {
            return response()->json(['ok' => false, 'message' => 'Imagem não encontrada.'], 404);
        }

        DB::transaction(function () use ($table, $pk, $img, $imagemId) {
            DB::table($table)->where('produto_id', $img->produto_id)->update(['principal' => 0]);
            DB::table($table)->where($pk, $imagemId)->update(['principal' => 1, 'updated_at' => now()]);
        });

        return response()->json(['ok' => true]);
    }

    public function removerImagem(int $imagemId)
    {
        $table = 'produto_imagens';

        $pk = Schema::hasColumn($table, 'id')
            ? 'id'
            : (Schema::hasColumn($table, 'id_imagem') ? 'id_imagem' : 'id');

        $img = DB::table($table)->where($pk, $imagemId)->first();
        if (!$img) {
            return response()->json(['ok' => false, 'message' => 'Imagem não encontrada.'], 404);
        }

        DB::transaction(function () use ($table, $pk, $img, $imagemId) {
            if ((int)($img->principal ?? 0) === 1) {
                DB::table($table)
                    ->where('produto_id', $img->produto_id)
                    ->where($pk, '!=', $imagemId)
                    ->orderBy($pk)
                    ->limit(1)
                    ->update(['principal' => 1, 'updated_at' => now()]);
            }

            $path = $img->caminho ?? $img->path ?? null;
            if ($path) {
                try {
                    if (!Str::contains($path, '/')) {
                        $path = 'produtos/' . $img->produto_id . '/' . $path;
                    }
                    Storage::disk('public')->delete($path);
                } catch (\Throwable $e) {
                }
            }

            DB::table($table)->where($pk, $imagemId)->delete();
        });

        return response()->json(['ok' => true]);
    }

    public function galeriaImagens(int $produto, Request $request)
    {
        $produtoId = (int)$produto;
        if ($produtoId <= 0) {
            return response()->json(['ok' => false, 'message' => 'Informe produto válido.'], 422);
        }

        $imagens = DB::table('produto_imagens')
            ->where('produto_id', $produtoId)
            ->orderByDesc('principal')
            ->orderBy('id')
            ->get()
            ->map(function ($img) use ($produtoId) {
                $raw = $img->caminho ?? $img->path ?? '';
                if (Str::startsWith($raw, ['http://', 'https://'])) {
                    $img->url = $raw;
                } elseif (Str::startsWith($raw, ['/storage/'])) {
                    $img->url = url($raw);
                } elseif (Str::contains($raw, '/')) {
                    $img->url = asset('storage/' . ltrim($raw, '/'));
                } else {
                    $img->url = asset('storage/produtos/' . $produtoId . '/' . $raw);
                }
                return $img;
            });

        return view('supplyChain.cadastros.produtos._galeria_imagens', [
            'produtoId' => $produtoId,
            'imagens'   => $imagens,
        ]);
    }

    /* =========================================================
     * CADASTRO
     * ========================================================= */

    public function cadProdutos(Request $request)
    {
        $sku = null;
        for ($i = 0; $i < 30; $i++) {
            $cand = (string) random_int(1000, 9999);
            if (!DB::table('produtos')->where('sku', $cand)->exists()) {
                $sku = $cand;
                break;
            }
        }
        if (!$sku) $sku = (string) random_int(1000, 9999);

        $conteudoTootip = "O conteúdo deste campo será copiado para o item da venda que por sua vez será usado nos documentos fiscais e nas impressão de rascunho de vendas. Apesar do campo não possuir um limite de tamanho, somente os primeiros 500 caracteres serão utilizados na NF-e / NFC-e. Os demais serão ignorados.";

        $tiposProduto  = Schema::hasTable('tipo_produto') ? DB::table('tipo_produto')->where('id_status', 1)->get() : collect();
        $tiposMedida   = Schema::hasTable('unidade_medidas') ? DB::table('unidade_medidas')->where('id_status', 1)->get() : collect();
        $origemTributo = Schema::hasTable('origem_tributo') ? DB::table('origem_tributo')->where('id_status', 1)->get() : collect();
        $tipoItem      = Schema::hasTable('tipo_item') ? DB::table('tipo_item')->where('id_status', 1)->get() : collect();

        $fornecedores  = Schema::hasTable('fornecedor')
            ? DB::table('fornecedor')->where('status', 1)->get()
            : collect();

        $status = Schema::hasTable('status') ? DB::table('status')->get() : collect();

        $data = [
            'status'            => $status,
            'fornecedores_prod' => $fornecedores,
            'sku'               => $sku,
            'tiposProduto'      => $tiposProduto,
            'tiposMedida'       => $tiposMedida,
            'origemTributo'     => $origemTributo,
            'tipoItem'          => $tipoItem,
            'maisInformacao'    => $conteudoTootip,
            'ncmSelecionado'    => null,
            'fornPreset'        => [],
        ];

        return $this->viewCadastro($data, $request);
    }

    public function listarNcm(Request $request)
    {
        $term = $request->get('q', '');

        $query = DB::table('ncm')
            ->select('id', 'codigo', 'descricao')
            ->where(function ($w) use ($term) {
                $w->where('descricao', 'like', "%{$term}%")
                    ->orWhere('codigo', 'like', "%{$term}%");
            })
            ->orderBy('codigo')
            ->limit(50)
            ->get();

        return response()->json($query);
    }

    /* =========================================================
     * CREATE
     * ========================================================= */

    public function createProdutos(Request $request)
    {
        $rules = [
            'codigosku_prod'       => ['required', 'string', 'max:50'],
            'desc_prod'            => ['required', 'string', 'max:200'],
            'apelido_prod'         => ['required', 'string', 'max:50'],
            'id_tipo_itemprod'     => ['nullable', 'integer'],
            'id_unidadeprod'       => ['required', 'integer'],
            'status_prod'          => ['nullable', 'integer'],
            'valor_prod'           => ['nullable', 'string', 'max:50'],

            'ncmprod'              => ['nullable'],
            'cestprod'             => ['nullable', 'string', 'max:7'],
            'icms_prod'            => ['nullable', 'string', 'max:50'],
            'ipi_prod'             => ['nullable', 'string', 'max:50'],
            'pis_prod'             => ['nullable', 'string', 'max:50'],
            'cofins_prod'          => ['nullable', 'string', 'max:50'],
            'icmsst_prod'          => ['nullable', 'string', 'max:50'],
            'piscoMonofasico_prod' => ['nullable', 'string', 'max:50'],
            'distrito_prod'        => ['nullable', 'string', 'max:50'],

            'estoque_min'          => ['nullable', 'string', 'max:50'],
            'estoque_max'          => ['nullable', 'string', 'max:50'],
            'prazo_rep'            => ['nullable', 'string', 'max:50'],
            'obs_prod'             => ['nullable', 'string', 'max:200'],

            'imagens'              => ['nullable', 'array'],
            'imagens.*'            => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],

            // ✅ AGORA FORNECEDORES É OPCIONAL
            'fornecedores'                        => ['nullable', 'array', 'max:3'],
            'fornecedores.*.fornecedor_id'        => ['nullable', 'integer', Rule::exists('fornecedor', 'id')],
            'fornecedores.*.valor'                => ['nullable', 'string', 'max:50'],
            'fornecedores.*.moeda'                => ['nullable', 'string', 'max:3'],
            'fornecedores.*.vendedor'             => ['nullable', 'string', 'max:100'],
            'fornecedores.*.prioridade'           => ['nullable', 'integer'],
            'fornecedores.*.prazo_reposicao_dias' => ['nullable', 'integer'],
            'fornecedores.*.sku_fornecedor'       => ['nullable', 'string', 'max:60'],
            'fornecedores.*.cod_forn_nota'        => ['nullable', 'string', 'max:60'],
            'fornecedores.*.lote_minimo'          => ['nullable', 'integer'],
            'fornecedores.*.multiplo_compra'      => ['nullable', 'integer'],
            'fornecedores.*.ativo'                => ['nullable', 'integer', 'in:0,1'],
            'fornecedores.*.validade_preco'       => ['nullable', 'date'],
            'fornecedores.*.observacoes'          => ['nullable', 'string', 'max:255'],
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $valorProduto = $this->toDecimal($validated['valor_prod'] ?? null);

        // ✅ protege quando não vier fornecedores
        $fornecedoresInput = $validated['fornecedores'] ?? [];

        // filtra: remove vazios / deduplica / limita 3
        $seen = [];
        $fornecedores = array_values(array_filter($fornecedoresInput, function ($f) use (&$seen) {
            if (!is_array($f)) return false;
            if (!isset($f['fornecedor_id']) || $f['fornecedor_id'] === '' || $f['fornecedor_id'] === null) return false;
            $id = (int)$f['fornecedor_id'];
            if ($id <= 0) return false;
            if (isset($seen[$id])) return false;
            $seen[$id] = true;
            return true;
        }));
        $fornecedores = array_slice($fornecedores, 0, 3);

        foreach ($fornecedores as $i => &$f) {
            $f['valor'] = $this->toDecimal($f['valor'] ?? null);
            $f['moeda'] = strtoupper($f['moeda'] ?? 'BRL');
            $f['prioridade'] = isset($f['prioridade']) && $f['prioridade'] !== null ? (int)$f['prioridade'] : ($i + 1);
            if (!isset($f['ativo'])) $f['ativo'] = 1;
            if (!empty($f['vendedor'])) {
                $f['observacoes'] = trim(($f['observacoes'] ?? '') . (empty($f['observacoes']) ? '' : ' ') . 'Vendedor: ' . $f['vendedor']);
            }
        }
        unset($f);

        $uploadedFiles = [];

        try {
            $produtoId = DB::transaction(function () use ($validated, $valorProduto, $fornecedores, $request, &$uploadedFiles) {
                $ncmId = $this->resolveNcmId($validated['ncmprod'] ?? null);

                $payload = [
                    'id_tipo_item'      => $validated['id_tipo_itemprod'] ?? null,
                    'id_unidade'        => $validated['id_unidadeprod'],
                    'id_status'         => 1,
                    'nome_descricao'    => $validated['desc_prod'],
                    'sku'               => $validated['codigosku_prod'],
                    'apelido'           => $validated['apelido_prod'] ?? '',
                    'cod_forn_nota'     => '',
                    'preco'             => $valorProduto,
                    'ncm_id'            => $ncmId,
                    'cest'              => $validated['cestprod'] ?? null,
                    'icms'              => $validated['icms_prod'] ?? '',
                    'ipi'               => $validated['ipi_prod'] ?? '',
                    'pis'               => $validated['pis_prod'] ?? '',
                    'cofins'            => $validated['cofins_prod'] ?? '',
                    'icms_st'           => $validated['icmsst_prod'] ?? '',
                    'pisco_monofasico'  => $validated['piscoMonofasico_prod'] ?? '',
                    'distrito'          => $validated['distrito_prod'] ?? '',
                    'estoque_minimo'    => $validated['estoque_min'] ?? '',
                    'estoque_maximo'    => $validated['estoque_max'] ?? '',
                    'anexo'             => '',
                    'obs'               => $validated['obs_prod'] ?? '',
                    'vendedor'          => '',
                    'prazo_reposicao'   => $validated['prazo_rep'] ?? '',
                    'created_at'        => now(),
                    'updated_at'        => now(),
                ];

                $colsTabela = Schema::getColumnListing('produtos');
                $payload    = array_intersect_key($payload, array_flip($colsTabela));

                $produtoId = DB::table('produtos')->insertGetId($payload);

                // fornecedores (opcional)
                if (!empty($fornecedores)) {
                    $pivotTable = Schema::hasTable('produto_fornecedor') ? 'produto_fornecedor' : 'produtos_fornecedor';

                    $rows = [];
                    foreach ($fornecedores as $f) {
                        $rows[] = [
                            'produto_id'           => $produtoId,
                            'fornecedor_id'        => (int)$f['fornecedor_id'],
                            'prioridade'           => (int)$f['prioridade'],
                            'preco'                => $f['valor'] ?? null,
                            'moeda'                => $f['moeda'] ?? 'BRL',
                            'prazo_reposicao_dias' => $f['prazo_reposicao_dias'] ?? null,
                            'sku_fornecedor'       => $f['sku_fornecedor'] ?? null,
                            'cod_forn_nota'        => $f['cod_forn_nota'] ?? null,
                            'lote_minimo'          => $f['lote_minimo'] ?? null,
                            'multiplo_compra'      => $f['multiplo_compra'] ?? null,
                            'ativo'                => isset($f['ativo']) ? (int)$f['ativo'] : 1,
                            'validade_preco'       => $f['validade_preco'] ?? null,
                            'observacoes'          => $f['observacoes'] ?? null,
                            'created_at'           => now(),
                            'updated_at'           => now(),
                        ];
                    }
                    DB::table($pivotTable)->insert($rows);
                }

                // imagens
                $arquivos = $request->file('imagens', []);
                if (!empty($arquivos)) {
                    $jaTemImagens = DB::table('produto_imagens')->where('produto_id', $produtoId)->exists();
                    $primeiraSeraPrincipal = !$jaTemImagens;

                    $rowsImgs = [];
                    foreach ($arquivos as $idx => $file) {
                        if (!$file || !$file->isValid()) continue;

                        $ext   = strtolower($file->getClientOriginalExtension() ?: $file->extension());
                        $name  = uniqid('', true) . ($ext ? '.' . $ext : '');
                        $dir   = 'produtos/' . $produtoId;
                        $path  = $dir . '/' . $name;

                        $file->storeAs($dir, $name, 'public');
                        $uploadedFiles[] = ['stored_path' => $path];

                        $rowsImgs[] = [
                            'produto_id' => $produtoId,
                            'caminho'    => $name,
                            'principal'  => ($primeiraSeraPrincipal && $idx === 0) ? 1 : 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    if (!empty($rowsImgs)) {
                        DB::table('produto_imagens')->insert($rowsImgs);
                    }
                }

                return $produtoId;
            });

            return response()->json(['ok' => true, 'produto_id' => $produtoId], 201);
        } catch (\Throwable $e) {
            Log::error('Erro ao cadastrar produto', ['e' => $e]);

            foreach ($uploadedFiles as $u) {
                if (!empty($u['stored_path'])) {
                    try {
                        Storage::disk('public')->delete($u['stored_path']);
                    } catch (\Throwable $ee) {
                    }
                }
            }

            return response()->json([
                'ok'      => false,
                'message' => 'Erro ao cadastrar produto.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /* =========================================================
     * UPDATE
     * ========================================================= */

    public function updateProdutos(Request $request, int $id)
    {
        $produto = DB::table('produtos')->where('id', $id)->first();
        if (!$produto) {
            return response()->json(['ok' => false, 'message' => 'Produto não encontrado.'], 404);
        }

        $rules = [
            'codigosku_prod'       => ['required', 'string', 'max:50'],
            'desc_prod'            => ['required', 'string', 'max:200'],
            'apelido_prod'         => ['required', 'string', 'max:50'],
            'id_tipo_itemprod'     => ['nullable', 'integer'],
            'id_unidadeprod'       => ['required', 'integer'],
            'status_prod'          => ['nullable', 'integer'],
            'valor_prod'           => ['nullable', 'string', 'max:50'],

            'ncmprod'              => ['nullable'],
            'cestprod'             => ['nullable', 'string', 'max:7'],
            'icms_prod'            => ['nullable', 'string', 'max:50'],
            'ipi_prod'             => ['nullable', 'string', 'max:50'],
            'pis_prod'             => ['nullable', 'string', 'max:50'],
            'cofins_prod'          => ['nullable', 'string', 'max:50'],
            'icmsst_prod'          => ['nullable', 'string', 'max:50'],
            'piscoMonofasico_prod' => ['nullable', 'string', 'max:50'],
            'distrito_prod'        => ['nullable', 'string', 'max:50'],

            'estoque_min'          => ['nullable', 'string', 'max:50'],
            'estoque_max'          => ['nullable', 'string', 'max:50'],
            'prazo_rep'            => ['nullable', 'string', 'max:50'],
            'obs_prod'             => ['nullable', 'string', 'max:200'],

            'imagens'              => ['nullable', 'array'],
            'imagens.*'            => ['image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],

            // ✅ AGORA FORNECEDORES É OPCIONAL NO UPDATE
            'fornecedores'                 => ['nullable', 'array', 'max:3'],
            'fornecedores.*.fornecedor_id' => ['nullable', 'integer', Rule::exists('fornecedor', 'id')],
            'fornecedores.*.valor'         => ['nullable', 'string', 'max:50'],
            'fornecedores.*.vendedor'      => ['nullable', 'string', 'max:100'],
            'fornecedores.*.prioridade'    => ['nullable', 'integer'],
            'fornecedores.*.moeda'         => ['nullable', 'string', 'max:3'],
        ];

        $validator = Validator::make($request->all(), $rules);
        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $validated = $validator->validated();
        $uploadedFiles = [];

        // ✅ Só vamos mexer nos fornecedores se o request trouxe a chave "fornecedores"
        $shouldUpdateFornecedores = $request->has('fornecedores');
        $fornecedores = [];

        if ($shouldUpdateFornecedores) {
            $fornecedoresInput = $validated['fornecedores'] ?? [];

            $seen = [];
            $fornecedores = array_values(array_filter($fornecedoresInput, function ($f) use (&$seen) {
                if (!is_array($f)) return false;
                if (!isset($f['fornecedor_id']) || $f['fornecedor_id'] === '' || $f['fornecedor_id'] === null) return false;
                $id = (int)$f['fornecedor_id'];
                if ($id <= 0) return false;
                if (isset($seen[$id])) return false;
                $seen[$id] = true;
                return true;
            }));
            $fornecedores = array_slice($fornecedores, 0, 3);

            foreach ($fornecedores as $i => &$f) {
                $f['valor']      = $this->toDecimal($f['valor'] ?? null);
                $f['prioridade'] = isset($f['prioridade']) && $f['prioridade'] !== null ? (int)$f['prioridade'] : ($i + 1);
                $f['moeda']      = strtoupper($f['moeda'] ?? 'BRL');
                if (!empty($f['vendedor'])) {
                    $f['observacoes'] = 'Vendedor: ' . $f['vendedor'];
                }
            }
            unset($f);
        }

        try {
            DB::transaction(function () use ($id, $validated, $fornecedores, $shouldUpdateFornecedores, $request, &$uploadedFiles) {
                $ncmId = $this->resolveNcmId($validated['ncmprod'] ?? null);

                $payload = [
                    'id_tipo_item'     => $validated['id_tipo_itemprod'] ?? null,
                    'id_unidade'       => $validated['id_unidadeprod'],
                    'id_status'        => $validated['status_prod'] ?? 1,
                    'nome_descricao'   => $validated['desc_prod'],
                    'sku'              => $validated['codigosku_prod'],
                    'apelido'          => $validated['apelido_prod'] ?? '',
                    'preco'            => $this->toDecimal($validated['valor_prod'] ?? null),
                    'ncm_id'           => $ncmId,
                    'cest'             => $validated['cestprod'] ?? null,
                    'icms'             => $validated['icms_prod'] ?? '',
                    'ipi'              => $validated['ipi_prod'] ?? '',
                    'pis'              => $validated['pis_prod'] ?? '',
                    'cofins'           => $validated['cofins_prod'] ?? '',
                    'icms_st'          => $validated['icmsst_prod'] ?? '',
                    'pisco_monofasico' => $validated['piscoMonofasico_prod'] ?? '',
                    'distrito'         => $validated['distrito_prod'] ?? '',
                    'estoque_minimo'   => $validated['estoque_min'] ?? '',
                    'estoque_maximo'   => $validated['estoque_max'] ?? '',
                    'obs'              => $validated['obs_prod'] ?? '',
                    'prazo_reposicao'  => $validated['prazo_rep'] ?? '',
                    'updated_at'       => now(),
                ];

                $colsTabela = Schema::getColumnListing('produtos');
                $payload    = array_intersect_key($payload, array_flip($colsTabela));

                DB::table('produtos')->where('id', $id)->update($payload);

                // ✅ Fornecedores: só atualiza se a chave veio no request
                $pivotTable = Schema::hasTable('produto_fornecedor') ? 'produto_fornecedor' : 'produtos_fornecedor';

                if ($shouldUpdateFornecedores) {
                    // remove os atuais e reinsere (pode ficar sem fornecedores, se o usuário quiser)
                    DB::table($pivotTable)->where('produto_id', $id)->delete();

                    $rows = [];
                    foreach ($fornecedores as $f) {
                        $rows[] = [
                            'produto_id'    => $id,
                            'fornecedor_id' => (int)$f['fornecedor_id'],
                            'prioridade'    => (int)$f['prioridade'],
                            'preco'         => $f['valor'] ?? null,
                            'moeda'         => strtoupper($f['moeda'] ?? 'BRL'),
                            'ativo'         => 1,
                            'observacoes'   => $f['observacoes'] ?? null,
                            'created_at'    => now(),
                            'updated_at'    => now(),
                        ];
                    }
                    if (!empty($rows)) {
                        DB::table($pivotTable)->insert($rows);
                    }
                }

                // Novas imagens (adiciona sem remover as existentes)
                $arquivos = $request->file('imagens', []);
                if (!empty($arquivos)) {
                    $jaTemPrincipal = DB::table('produto_imagens')
                        ->where('produto_id', $id)
                        ->where('principal', 1)
                        ->exists();

                    $rowsImgs = [];
                    foreach ($arquivos as $idx => $file) {
                        if (!$file || !$file->isValid()) continue;

                        $ext  = strtolower($file->getClientOriginalExtension() ?: $file->extension());
                        $name = uniqid('', true) . ($ext ? '.' . $ext : '');
                        $dir  = 'produtos/' . $id;
                        $path = $dir . '/' . $name;

                        $file->storeAs($dir, $name, 'public');
                        $uploadedFiles[] = ['stored_path' => $path];

                        $rowsImgs[] = [
                            'produto_id' => $id,
                            'caminho'    => $name,
                            'principal'  => (!$jaTemPrincipal && $idx === 0) ? 1 : 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }

                    if (!empty($rowsImgs)) {
                        DB::table('produto_imagens')->insert($rowsImgs);
                    }
                }
            });

            return response()->json(['ok' => true, 'message' => 'Produto atualizado com sucesso.']);
        } catch (\Throwable $e) {
            Log::error('Erro ao atualizar produto', ['id' => $id, 'e' => $e]);

            foreach ($uploadedFiles as $u) {
                if (!empty($u['stored_path'])) {
                    try {
                        Storage::disk('public')->delete($u['stored_path']);
                    } catch (\Throwable $ee) {
                    }
                }
            }

            return response()->json([
                'ok'      => false,
                'message' => 'Erro ao atualizar produto.',
                'error'   => $e->getMessage(),
            ], 500);
        }
    }

    /* =========================================================
     * Detalhes (mantido)
     * ========================================================= */

    public function DetalhesProdutos(Request $request)
    {
        $item_produto = $request->input('item_produto');

        $produtos = DB::table('produtos')
            ->leftJoin('unidade_medidas', 'unidade_medidas.id', '=', 'produtos.id_unidade')
            ->leftJoin('tipo_item', 'tipo_item.id', '=', 'produtos.id_tipo_item')
            ->leftJoin('origem_tributo', 'origem_tributo.id', '=', 'produtos.id_origem_tributo')
            ->select(
                'produtos.id',
                'produtos.nome_descricao',
                'produtos.sku',
                'produtos.apelido',
                'produtos.cod_forn_nota',
                'produtos.preco',
                'produtos.ncm',
                'produtos.cest',
                'produtos.valor_ad',
                'produtos.icms',
                'produtos.ipi',
                'produtos.pis',
                'produtos.cofins',
                'produtos.icms_st',
                'produtos.pisco_monofasico',
                'produtos.distrito',
                'produtos.estoque_minimo',
                'produtos.estoque_maximo',
                'unidade_medidas.sigla as unidade_descricao',
                'tipo_item.descricao as tipo_item_descricao',
                'origem_tributo.descricao as origem'
            )
            ->where('produtos.sku', $item_produto)
            ->first();

        return response()->json($produtos);
    }

    /* =========================================================
     * EDIT
     * ========================================================= */

    public function editProdutos(Request $request, int $id)
    {
        $produto = DB::table('produtos')->where('id', $id)->first();
        abort_if(!$produto, 404);

        $ncmSelecionado = null;
        if (!empty($produto->ncm_id)) {
            $ncm = DB::table('ncm')->select('id', 'codigo', 'descricao')->where('id', $produto->ncm_id)->first();
            if ($ncm) {
                $ncmSelecionado = ['id' => $ncm->id, 'text' => $ncm->codigo . ' - ' . $ncm->descricao];
            }
        }

        $tipoItem    = DB::table('tipo_item')->select('id', 'descricao')->orderBy('descricao')->get();
        $tiposMedida = DB::table('unidade_medidas')->select('id', 'sigla')->orderBy('sigla')->get();
        $status      = DB::table('status')->select('id', 'descricao')->orderBy('descricao')->get();

        $fornecedores_prod = DB::table('fornecedor')->select('id', 'nome', 'cnpj')->orderBy('nome')->get();

        $pivotTable = Schema::hasTable('produto_fornecedor') ? 'produto_fornecedor' : 'produtos_fornecedor';

        $fornPivot = DB::table($pivotTable)
            ->where('produto_id', $id)
            ->orderBy('prioridade')
            ->limit(3)
            ->get();

        $fornPreset = collect($fornPivot)->map(function ($pf) {
            $f = DB::table('fornecedor')->where('id', $pf->fornecedor_id)->first();

            $end = $f ? DB::table('endereco')->where('id', $f->endereco_id ?? 0)->first() : null;

            $cont = ($f && !empty($f->contato_fornecedor_id))
                ? DB::table('contato_fornecedor')->where('id', $f->contato_fornecedor_id)->first()
                : null;

            return [
                'fornecedor_id' => $pf->fornecedor_id,
                'valor'         => $pf->preco ?? null,
                'vendedor'      => null,
                'nome'          => $f->nome  ?? null,
                'cnpj'          => $f->cnpj  ?? null,
                'endereco'      => $end->endereco ?? null,
                'bairro'        => $end->bairro   ?? null,
                'telefone'      => $cont->telefone ?? null,
            ];
        })->values()->all();

        $sku = $produto->sku ?? null;

        $data = [
            'produto'           => $produto,
            'ncmSelecionado'    => $ncmSelecionado,
            'tipoItem'          => $tipoItem,
            'tiposMedida'       => $tiposMedida,
            'status'            => $status,
            'fornecedores_prod' => $fornecedores_prod,
            'fornPivot'         => $fornPivot,
            'fornPreset'        => $fornPreset,
            'sku'               => $sku,
        ];

        return $this->viewCadastro($data, $request);
    }

    /* =========================================================
     * VIEW (offcanvas)
     * ========================================================= */

    public function viewProdutos(int $id)
    {
        /* --------------------------- PRODUTO --------------------------- */
        $produto = DB::table('produtos as p')
            ->leftJoin('ncm as n', 'n.id', '=', 'p.ncm_id')
            ->leftJoin('unidade_medidas as um', 'um.id', '=', 'p.id_unidade')
            ->leftJoin('tipo_item as ti', 'ti.id', '=', 'p.id_tipo_item')
            ->where('p.id', $id)
            ->select([
                'p.*',
                'n.codigo as ncm_codigo',
                'n.descricao as ncm_descricao',
                'um.descricao as unidade_descricao',
                'ti.descricao as categoria_descricao',
            ])
            ->first();
        abort_if(!$produto, 404, 'Produto não encontrado.');

        $produto->ncm_label = ($produto->ncm_codigo && $produto->ncm_descricao)
            ? ($produto->ncm_codigo . ' - ' . $produto->ncm_descricao)
            : ($produto->ncm_codigo ?? null);
        $produto->unidade   = $produto->unidade_descricao;
        $produto->categoria = $produto->categoria_descricao;

        $produto->foto_url = null;
        if (!empty($produto->anexo)) {
            if (Str::startsWith($produto->anexo, ['http://', 'https://'])) {
                $produto->foto_url = $produto->anexo;
            } elseif (Str::startsWith($produto->anexo, ['/storage/'])) {
                $produto->foto_url = url($produto->anexo);
            } else {
                $path = ltrim($produto->anexo, '/');
                if (!Str::startsWith($path, 'produtos/')) {
                    $path = 'produtos/' . $path;
                }
                try {
                    $produto->foto_url = Storage::disk('public')->url($path);
                } catch (\Throwable $e) {
                    $produto->foto_url = asset('storage/' . $path);
                }
            }
        }

        /* ------------------------ FORNECEDORES ------------------------- */
        $fornecedores = DB::table('produto_fornecedor as pf')
            ->join('fornecedor as f', 'f.id', '=', 'pf.fornecedor_id')
            ->where('pf.produto_id', $id)
            ->select([
                'f.id',
                'f.nome',
                'f.cnpj',
                'pf.preco as valor',
                'pf.moeda',
                'pf.observacoes',
                DB::raw('COALESCE(pf.prioridade, 1) as prioridade'),
                DB::raw('COALESCE(pf.ativo, 1) as ativo'),
            ])
            ->orderBy('pf.prioridade')
            ->limit(3)
            ->get()
            ->map(function ($r) {
                $r->vendedor = null;
                if (!empty($r->observacoes) && preg_match('/vendedor\s*:\s*([^\r\n]+)/i', $r->observacoes, $m)) {
                    $r->vendedor = trim($m[1]);
                }
                return $r;
            });

        /* ---------------------- ESTOQUE POR LOCAL ---------------------- */
        $LE  = 'lancamento_estoque_nv';
        $RES = 'reservas_estoque';

        $has  = fn(string $table, string $col) => Schema::hasColumn($table, $col);
        $pick = function (string $table, array $cands, $fallback = null) use ($has) {
            foreach ($cands as $c) if ($has($table, $c)) return $c;
            return $fallback;
        };

        $leDep  = $pick($LE,  ['deposito_id', 'id_deposito']);
        $leGal  = $pick($LE,  ['galpao_id', 'id_galpao']);
        $leLoc  = $pick($LE,  ['local_id', 'id_local']);
        $leProd = $pick($LE,  ['produto_id', 'id_produto']);
        $leTipo = $pick($LE,  ['tipo']);
        $leQtd  = $pick($LE,  ['qtd', 'quantidade', 'qtd_mov', 'qtde']);

        if (!$leDep || !$leLoc || !$leProd || !$leTipo || !$leQtd) {
            abort(500, 'Esquema de lançamentos de estoque não reconhecido.');
        }

        $rDep   = $pick($RES, ['id_deposito', 'deposito_id']);
        $rGal   = $pick($RES, ['id_galpao', 'galpao_id']);
        $rLoc   = $pick($RES, ['local_id', 'id_local']);
        $rProd  = $pick($RES, ['id_produto', 'produto_id']);
        $rQtd   = $pick($RES, ['qtd_reservada', 'qtd']);
        $rStat  = $pick($RES, ['status']);
        $rCons  = $pick($RES, ['consumido_em']);

        if (!$rDep || !$rLoc || !$rProd || !$rQtd) {
            abort(500, 'Esquema de reservas de estoque não reconhecido.');
        }

        $selDepLe = "le.$leDep as deposito";
        $selGalLe = $leGal ? "le.$leGal as galpao" : "NULL as galpao";
        $selLocLe = "le.$leLoc as local";

        $movFisico = DB::table("$LE as le")
            ->selectRaw("$selDepLe, $selGalLe, $selLocLe")
            ->selectRaw("SUM(CASE WHEN le.$leTipo = 'E' THEN le.$leQtd ELSE -le.$leQtd END) as saldo_fisico")
            ->selectRaw("0 as saldo_reservado")
            ->where("le.$leProd", $id)
            ->groupBy("le.$leDep")
            ->when($leGal, fn($q) => $q->groupBy("le.$leGal"))
            ->groupBy("le.$leLoc");

        $selDepR = "r.$rDep as deposito";
        $selGalR = $rGal ? "r.$rGal as galpao" : "NULL as galpao";
        $selLocR = "r.$rLoc as local";

        $movReservado = DB::table("$RES as r")
            ->selectRaw("$selDepR, $selGalR, $selLocR")
            ->selectRaw("0 as saldo_fisico")
            ->selectRaw("SUM(r.$rQtd) as saldo_reservado")
            ->where("r.$rProd", $id)
            ->when($rCons || $rStat, function ($q) use ($rCons, $rStat) {
                $q->where(function ($qq) use ($rCons, $rStat) {
                    if ($rCons) $qq->whereNull("r.$rCons");
                    if ($rStat) $qq->orWhereIn("r.$rStat", ['reservado', 'ativo', 'pendente']);
                });
            })
            ->groupBy("r.$rDep")
            ->when($rGal, fn($q) => $q->groupBy("r.$rGal"))
            ->groupBy("r.$rLoc");

        $union = $movFisico->unionAll($movReservado);

        $estoqueAgg = DB::query()
            ->fromSub($union, 'x')
            ->selectRaw('x.deposito, x.galpao, x.local')
            ->selectRaw('SUM(x.saldo_fisico) as saldo_fisico')
            ->selectRaw('SUM(x.saldo_reservado) as saldo_reservado')
            ->selectRaw('(SUM(x.saldo_fisico) - SUM(x.saldo_reservado)) as saldo_disponivel')
            ->groupBy('x.deposito', 'x.galpao', 'x.local');

        $nameCol = function (string $table, array $cands) {
            if (!Schema::hasTable($table)) return null;
            foreach ($cands as $c) if (Schema::hasColumn($table, $c)) return $c;
            return null;
        };

        $depName = $nameCol('depositos', ['nome', 'descricao', 'titulo', 'nome_deposito', 'ds_deposito']);
        $galName = $nameCol('galpoes',   ['nome', 'descricao', 'titulo', 'nome_galpao', 'ds_galpao']);
        $locName = $nameCol('locais',    ['local', 'nome', 'descricao', 'titulo', 'nome_local', 'ds_local']);

        $estoqueQuery = $estoqueAgg;
        if ($depName) $estoqueQuery = $estoqueQuery->leftJoin('depositos as d', 'd.id', '=', 'x.deposito');
        if ($galName) $estoqueQuery = $estoqueQuery->leftJoin('galpoes as g',   'g.id', '=', 'x.galpao');
        if ($locName) $estoqueQuery = $estoqueQuery->leftJoin('locais as l',    'l.id', '=', 'x.local');

        $estoqueQuery = $estoqueQuery
            ->selectRaw($depName ? "COALESCE(d.$depName, x.deposito) as deposito_nome" : "x.deposito as deposito_nome")
            ->selectRaw($galName ? "COALESCE(g.$galName, x.galpao)   as galpao_nome"   : "x.galpao   as galpao_nome")
            ->selectRaw($locName ? "COALESCE(l.$locName, x.local)    as local_nome"    : "x.local    as local_nome");

        $estoque = $estoqueQuery
            ->orderBy('deposito_nome')->orderBy('galpao_nome')->orderBy('local_nome')
            ->get()
            ->map(function ($r) {
                $r->deposito = $r->deposito_nome;
                $r->galpao   = $r->galpao_nome;
                $r->local    = $r->local_nome;
                return $r;
            });

        $saldoDisponivelHeader = $estoque->sum('saldo_disponivel');

        /* ----------------- MOVIMENTAÇÕES (histórico curto) ---------------- */
        $hasCol  = fn($c) => Schema::hasColumn($LE, $c);
        $qtyCol  = $hasCol('qtd') ? 'qtd' : ($hasCol('quantidade') ? 'quantidade' : 'qtd');
        $dateCol = $hasCol('created_at') ? 'created_at' : ($hasCol('data_lanc') ? 'data_lanc' : 'created_at');
        $tipoCol = $hasCol('tipo') ? 'tipo' : ($hasCol('mov_tipo') ? 'mov_tipo' : 'tipo');

        $docCol  = collect(['documento', 'doc', 'referencia', 'ref_doc', 'nota'])->first($hasCol) ?: null;
        $userCol = collect(['usuario', 'user', 'username', 'criado_por', 'created_by'])->first($hasCol) ?: null;

        $qMov = DB::table("$LE as le")
            ->selectRaw("le.$dateCol as data_lanc")
            ->selectRaw("le.$tipoCol as tipo")
            ->selectRaw("le.$qtyCol  as quantidade")
            ->where("le.$leProd", $id)
            ->orderByDesc("le.$dateCol")
            ->limit(10);

        if ($docCol)  $qMov->selectRaw("le.$docCol  as documento");
        if ($userCol) $qMov->selectRaw("le.$userCol as usuario");

        $movs = $qMov->get()->map(function ($r) {
            if (!property_exists($r, 'documento')) $r->documento = null;
            if (!property_exists($r, 'usuario'))   $r->usuario   = null;
            return $r;
        });

        /* --------------------------- IMAGENS --------------------------- */
        $imagens = Schema::hasTable('produto_imagens')
            ? DB::table('produto_imagens')
                ->where('produto_id', $id)
                ->orderByDesc('principal')
                ->orderBy('id')
                ->get()
            : collect();

        $imagens = $imagens->map(function ($img) use ($id) {
            $raw = $img->path ?? $img->caminho ?? '';

            if (Str::startsWith($raw, ['http://', 'https://'])) {
                $rel = $raw;
            } elseif (Str::startsWith($raw, ['/storage/'])) {
                $rel = url($raw);
            } elseif (Str::contains($raw, '/')) {
                $rel = asset('storage/' . ltrim($raw, '/'));
            } else {
                $rel = asset('storage/produtos/' . $id . '/' . $raw);
            }

            $img->url   = $rel;
            $img->id    = $img->id ?? ($img->id_imagem ?? null);
            $img->is_db = !empty($img->id);

            return $img;
        });

        if ($produto->foto_url) {
            $jaTem = $imagens->contains(fn($i) => ($i->url ?? null) === $produto->foto_url);
            if (!$jaTem) {
                $imagens->prepend((object)[
                    'id'         => null,
                    'produto_id' => $id,
                    'url'        => $produto->foto_url,
                    'principal'  => 1,
                    'is_db'      => false,
                ]);
            }
        }

        $data = [
            'produto'               => $produto,
            'fornecedores'          => $fornecedores,
            'estoque'               => $estoque,
            'movs'                  => $movs,
            'imagens'               => $imagens,
            'saldoDisponivelHeader' => $saldoDisponivelHeader,
        ];

        if (request()->boolean('partial')) {
            return view('supplyChain.cadastros.produtos._view_offcanvas', $data);
        }

        return view('supplyChain.produtos.view', $data);
    }

    /* =========================================================
     * DESATIVAR / DELETE (lógico)
     * ========================================================= */

    public function desativar(int $id)
    {
        try {
            $ok = DB::table('produtos')
                ->where('id', $id)
                ->where('id_status', 1)
                ->update([
                    'id_status'  => 2,
                    'updated_at' => now(),
                ]);

            if (!$ok) {
                return response()->json(['ok' => false, 'message' => 'Produto não encontrado ou já inativo.'], 404);
            }

            return response()->json(['ok' => true, 'message' => 'Produto desativado (remoção lógica).']);
        } catch (\Throwable $e) {
            return response()->json(['ok' => false, 'message' => 'Falha ao desativar.', 'error' => $e->getMessage()], 500);
        }
    }

    public function deleteProdutos(Request $request)
    {
        $id = $request->get('id');
        if (!$id || !ctype_digit((string)$id)) {
            return response()->json(['ok' => false, 'message' => 'Informe um id válido.'], 422);
        }
        return $this->desativar((int)$id);
    }

    /* =========================================================
     * SELECT2
     * ========================================================= */

    public function produtosSelect2(Request $request)
    {
        $q = trim($request->get('q', ''));

        $rows = DB::table('produtos')
            ->where('id_status', 1)
            ->when($q, fn($w) => $w->where(function ($x) use ($q) {
                $x->where('nome_descricao', 'like', "%{$q}%")
                    ->orWhere('sku', 'like', "%{$q}%")
                    ->orWhere('id', $q);
            }))
            ->limit(50)
            ->get(['id', 'sku', 'nome_descricao']);

        return response()->json(
            $rows->map(fn($r) => ['id' => $r->id, 'text' => "#{$r->id} - {$r->sku} - {$r->nome_descricao}"])
        );
    }

    /* =========================================================
     * FORNECEDOR
     * ========================================================= */

    public function pegarFornecedor(Request $request)
    {
        $id = $request->input('idforn_prod', $request->input('id'));

        if (!$id || !ctype_digit((string) $id)) {
            return response()->json(['message' => 'Parâmetro inválido: informe o ID do fornecedor.'], 422);
        }

        try {
            $row = DB::table('fornecedor')
                ->leftJoin('endereco', 'endereco.id', '=', 'fornecedor.endereco_id')
                ->leftJoin('contato_fornecedor', 'contato_fornecedor.id', '=', 'fornecedor.contato_fornecedor_id')
                ->leftJoin('contato_adicional_fornecedor', 'contato_adicional_fornecedor.id', '=', 'fornecedor.contato_adicional_fornecedor_id')
                ->select(
                    'fornecedor.id as id_fornecedor',
                    'fornecedor.nome',
                    'fornecedor.nome_fantasia',
                    'fornecedor.cnpj',
                    'fornecedor.cpf',
                    'fornecedor.inscricao_estadual as inscricao_estadual',
                    'endereco.endereco',
                    'endereco.bairro',
                    'endereco.cep',
                    'contato_fornecedor.telefone',
                    'contato_fornecedor.celular'
                )
                ->where('fornecedor.id', $id)
                ->first();

            if (!$row) {
                return response()->json(['message' => 'Fornecedor não encontrado.'], 404);
            }

            $documento = $row->cpf ?: $row->cnpj;
            $docFmt    = $documento ? $this->formatCnpjCpf($documento) : null;

            $telefone  = $row->telefone ?: $row->celular;

            $payload = [
                'id'                 => $row->id_fornecedor,
                'nome'               => $row->nome ?: $row->nome_fantasia,
                'cnpj'               => $docFmt,
                'endereco'           => $row->endereco,
                'bairro'             => $row->bairro,
                'telefone'           => $telefone,
                'inscricao_estadual' => $row->inscricao_estadual ?? null,
                'cep'                => $row->cep ?? null,
            ];

            return response()->json(['dadosFornecedor' => $payload], 200);
        } catch (\Throwable $e) {
            Log::error('Erro em pegarFornecedor', ['id' => $id, 'e' => $e]);
            return response()->json(['message' => 'Erro ao consultar fornecedor.'], 500);
        }
    }

    public function pegarUfEstado(Request $request)
    {
        $resultcid = DB::table('cidades')->where('estados_cod_estados', '=', $request->uf)->get();
        return response()->json(['resultcid' => $resultcid]);
    }

    /* =========================================================
     * HELPERS
     * ========================================================= */

    private function resolveNcmId($ncmInput): ?int
    {
        if ($ncmInput === null || $ncmInput === '') return null;

        if (is_numeric($ncmInput)) {
            $id = (int)$ncmInput;
            return DB::table('ncm')->where('id', $id)->exists() ? $id : null;
        }

        $codigo = strtok((string)$ncmInput, ' -');
        if (!$codigo) return null;

        return DB::table('ncm')->where('codigo', $codigo)->value('id');
    }

    private function toDecimal(?string $masked): ?float
    {
        if ($masked === null || $masked === '') return null;

        $s = preg_replace('/[^\d\.,-]/', '', $masked);

        if (strpos($s, ',') !== false) {
            $s = str_replace('.', '', $s);
            $s = str_replace(',', '.', $s);
        }

        if (!is_numeric($s)) return null;
        return round((float)$s, 2);
    }

    private function formatCnpjCpf(?string $value): ?string
    {
        if ($value === null || $value === '') return null;

        $digits = preg_replace('/\D+/', '', $value);
        if (!$digits) return null;

        if (strlen($digits) === 11) {
            return substr($digits, 0, 3) . '.' . substr($digits, 3, 3) . '.' . substr($digits, 6, 3) . '-' . substr($digits, 9, 2);
        }
        if (strlen($digits) === 14) {
            return substr($digits, 0, 2) . '.' . substr($digits, 2, 3) . '.' . substr($digits, 5, 3) . '/' . substr($digits, 8, 4) . '-' . substr($digits, 12, 2);
        }

        return $value;
    }
}
