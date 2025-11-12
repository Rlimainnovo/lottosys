<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class NcmSeeder extends Seeder
{
    private function parseDate(?string $v): ?string
    {
        if (!$v) return null;
        $v = trim($v);

        // 31/12/9999 (vigência “sem fim”)
        if ($v === '31/12/9999') return '9999-12-31';

        // dd/mm/yyyy -> yyyy-mm-dd
        if (preg_match('/^\d{2}\/\d{2}\/\d{4}$/', $v)) {
            [$d, $m, $y] = explode('/', $v);
            return sprintf('%04d-%02d-%02d', (int)$y, (int)$m, (int)$d);
        }

        // já está no formato correto
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $v)) return $v;

        // qualquer outra coisa: tenta via DateTime; se não der, retorna null
        try {
            $dt = new \DateTime($v);
            return $dt->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }

    public function run(): void
    {
        // Se você já confirmou o caminho, pode usar file_get_contents
        $path = storage_path('app/ncm.json'); // ajuste o nome se diferente
        $json = @file_get_contents($path);
        if ($json === false) {
            dd("Arquivo não encontrado em:", $path);
        }

        $data  = json_decode($json, true);
        if (!is_array($data)) {
            dd("JSON inválido", substr($json, 0, 200));
        }

        $lista = $data['Nomenclaturas'] ?? $data['ncm'] ?? null;
        if (!$lista || !is_array($lista)) {
            dd("Estrutura inesperada. Chaves não encontradas: 'Nomenclaturas' ou 'ncm'.", array_keys($data));
        }

        DB::beginTransaction();
        try {
            foreach ($lista as $item) {
                // Alguns dumps oficiais vêm com chaves Maiúsculas
                $codigo   = $item['Codigo']         ?? $item['codigo']         ?? null;
                $desc     = $item['Descricao']      ?? $item['descricao']      ?? null;
                $dtIni    = $this->parseDate($item['Data_Inicio']    ?? $item['data_inicio'] ?? null);
                $dtFim    = $this->parseDate($item['Data_Fim']       ?? $item['data_fim']    ?? null);
                $atoTipo  = $item['Tipo_Ato_Ini']   ?? $item['tipo_ato_ini']   ?? null;
                $atoNum   = $item['Numero_Ato_Ini'] ?? $item['numero_ato_ini'] ?? null;
                $atoAno   = $item['Ano_Ato_Ini']    ?? $item['ano_ato_ini']    ?? null;

                if (!$codigo || !$desc) continue; // pula registros quebrados

                DB::table('ncm')->updateOrInsert(
                    ['codigo' => $codigo],
                    [
                        'descricao'      => $desc,
                        'data_inicio'    => $dtIni,   // pode ser null se veio inválida
                        'data_fim'       => $dtFim,   // idem
                        'tipo_ato_ini'   => $atoTipo,
                        'numero_ato_ini' => $atoNum,
                        'ano_ato_ini'    => $atoAno,
                        'updated_at'     => now(),
                    ]
                );
            }

            DB::commit();
        } catch (\Throwable $e) {
            DB::rollBack();
            throw $e;
        }
    }
}
