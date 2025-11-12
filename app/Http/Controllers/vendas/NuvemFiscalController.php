<?php

namespace App\Http\Controllers\vendas;

use App\Services\NuvemFiscalClient;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NuvemFiscalController extends Controller
{
    public function __construct(private NuvemFiscalClient $client) {}

    /**
     * Consulta CEP (teste simples).
     */
    public function consultarCep(string $cep)
    {
        $res = $this->client->get("cep/{$cep}");
        NuvemFiscalClient::throwIfFailed($res, 'Erro consultando CEP');
        return response()->json($res->json());
    }

    /**
     * Consulta CNPJ (dados cadastrais).
     */
    public function consultarCnpj(string $cnpj)
    {
        $res = $this->client->get("cnpj/{$cnpj}");
        NuvemFiscalClient::throwIfFailed($res, 'Erro consultando CNPJ');
        return response()->json($res->json());
    }

    /**
     * Emissão de NF-e (payload deve ser enviado no body da request).
     */
    public function emitirNfe(Request $request)
    {
        $payload = $request->all();

        $res = $this->client->post("nfe", $payload);
        NuvemFiscalClient::throwIfFailed($res, 'Erro emitindo NF-e');

        return response()->json($res->json(), 201);
    }

    /**
     * Consulta status de uma NF-e pelo ID.
     */
    public function consultarNfe(string $id)
    {
        $res = $this->client->get("nfe/{$id}");
        NuvemFiscalClient::throwIfFailed($res, 'Erro consultando NF-e');
        return response()->json($res->json());
    }

    /**
     * Download do XML de uma NF-e.
     */
    public function baixarXmlNfe(string $id)
    {
        $path = storage_path("app/nfe-{$id}.xml");
        $this->client->download("nfe/{$id}/xml", $path);

        return response()->download($path)->deleteFileAfterSend(true);
    }

    /**
     * Download do PDF de uma NF-e.
     */
    public function baixarPdfNfe(string $id)
    {
        $path = storage_path("app/nfe-{$id}.pdf");
        $this->client->download("nfe/{$id}/pdf", $path);

        return response()->download($path)->deleteFileAfterSend(true);
    }
}
