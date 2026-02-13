<div class="col-sm-12">
    <div class="container-fluid product-report-wrapper">
        <h2 style="color:#1d4e9e; margin-bottom:20px;">Saída de Mercadorias</h2>

        <table style="width:100%; margin-bottom: 20px;">
            <tr>
                <td><strong>Nº Pedido de Saída:</strong> {{ $pdv->id ?? '___' }}</td>
                <td><strong>Nº Pedido de Retorno:</strong> </td>
            </tr>
        </table>

        <!-- Emitente -->
        <table style="width:100%; border:1px solid #ccc; margin-bottom:15px; padding:10px;">
            <tr>
                <td colspan="2"><strong>EMITENTE</strong></td>
            </tr>
            <tr>
                <td><strong>Razão Social:</strong> Onyx Aluguel de Aparelhos e Desenvolvimento de Software</td>
                <td><strong>CNPJ:</strong> 45.828.103/0001-52</td>
            </tr>
            <tr>
                <td><strong>Endereço:</strong> Rua Joaquim Pires Ferreira, nº 210 - Tambiá</td>
                <td><strong>CEP:</strong> 58040-000</td>
            </tr>
            <tr>
                <td><strong>Município:</strong> João Pessoa</td>
                <td><strong>UF:</strong> PB</td>
            </tr>
        </table>

        <!-- Destinatário -->
        <table style="width:100%; border:1px solid #ccc; margin-bottom:15px; padding:10px;">
            <tr>
                <td colspan="2"><strong>DESTINATÁRIO / REMETENTE</strong></td>
            </tr>
            <tr>
                <td><strong>Razão Social:</strong> {{ $pdv->nome ?? '___' }}</td>
                <td><strong>CNPJ:</strong> {{ $pdv->cnpj ?? '___' }}</td>
            </tr>
            <tr>
                <td><strong>Endereço:</strong> {{ $pdv->logradouro ?? '___' }} {{ $pdv->numero ?? '___' }}</td>
                <td><strong>Distrito:</strong> {{ $pdv->numero ?? '___' }}</td>
            </tr>
            <tr>
                <td><strong>Tipo de PDV:</strong> {{ $pdv->tipo_pdv ?? '___' }}</td>
            </tr>
            <tr>
                <td><strong>Data Emissão:</strong>{{ $pdv->dt_pedido_saida ?? '___' }}</td>
                <td><strong>Data Saída:</strong></td>
            </tr>
        </table>

        <!-- Transportadora -->
        <table style="width:100%; border:1px solid #ccc; margin-bottom:15px; padding:10px;">
            <tr>
                <td colspan="2"><strong>TRANSPORTADORA</strong></td>
            </tr>
            <tr>
                <td><strong>Razão Social:</strong> STANCANELLI TRANSPORTES E LOGÍSTICA LTDA</td>
                <td><strong>CNPJ:</strong> 07703052000173</td>
            </tr>
            <tr>
                <td><strong>Endereço:</strong> Rua Joaquim Pires Ferreira, nº 210</td>
                <td><strong>Município:</strong> João Pessoa</td>
            </tr>
            <tr>
                <td><strong>Frete:</strong> Por conta do Remetente</td>
                <td><strong>Cód. ANTT:</strong> 6109</td>
            </tr>
            <tr>
                <td><strong>Placa do Veículo:</strong> ABC-1354</td>
                <td><strong>UF:</strong> PB</td>
            </tr>
            <tr>
                <td><strong>Qtd.:</strong> 18</td>
            </tr>

        </table>

        <!-- Produtos -->
        <table style="width:100%; border-collapse: collapse; font-size:13px;">
            <thead style="background-color:#1d4e9e; color:white;">
                <tr>
                    <th style="border:1px solid #ccc; padding:4px;">SKU</th>
                    <th style="border:1px solid #ccc; padding:4px;">Descrição</th>
                    <th style="border:1px solid #ccc; padding:4px;">NCM</th>
                    <th style="border:1px solid #ccc; padding:4px;">CST</th>
                    <th style="border:1px solid #ccc; padding:4px;">CFOP</th>
                    <th style="border:1px solid #ccc; padding:4px;">Qtd</th>
                    <th style="border:1px solid #ccc; padding:4px;">Unid</th>
                    <th style="border:1px solid #ccc; padding:4px;">Vlr Unit</th>
                    <th style="border:1px solid #ccc; padding:4px;">Vlr Total Produtos</th>
                    <th style="border:1px solid #ccc; padding:4px;">ICMS %</th>
                    <th style="border:1px solid #ccc; padding:4px;">ICMS R$</th>
                    <th style="border:1px solid #ccc; padding:4px;">IPI %</th>
                    <th style="border:1px solid #ccc; padding:4px;">IPI R$</th>
                    <th style="border:1px solid #ccc; padding:4px;">PIS %</th>
                    <th style="border:1px solid #ccc; padding:4px;">PIS R$</th>
                    <th style="border:1px solid #ccc; padding:4px;">COFINS %</th>
                    <th style="border:1px solid #ccc; padding:4px;">COFINS R$</th>
                    <th style="border:1px solid #ccc; padding:4px;">Total Tributos</th>
                    <th style="border:1px solid #ccc; padding:4px;">Total Pedido</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($pedido as $item)
                    <tr>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->terminal_sku }}</td>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->terminal_nome }}</td>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->ncm }}</td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->quantidade_do_pedido }}</td>
                        <td style="border:1px solid #ccc; padding:4px;">UN</td>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->valor_unidade }}</td>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->valor_total_produtos }}</td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;"></td>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->total_tributos }}</td>
                        <td style="border:1px solid #ccc; padding:4px;">{{ $item->total_pedido }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>

        <div style="margin-top:15px; text-align:right;">
            <strong>Valor Total Pedido + Tributos (caso possua) = <u>R$ {{ $item->total_pedido }}</u></strong>
        </div>

        <div class="card-footer text-end">
            <button onclick="window.print()"
                style="padding:10px 25px; background:#1d4e9e; color:white; border:none; border-radius:5px;">Imprimir</button>
            <button onclick="aprovarLogistica({{ $pdv->id ?? 0 }})"
                style="padding:10px 25px; background:#28a745; color:white; border:none; border-radius:5px; margin-left: 10px;">
                <i class="fa-solid fa-check-circle" style="margin-right: 5px;"></i> Aprovar Logística
            </button>
             <button onclick="VoltarPedidoSaida()" class="btn button-light-primary">Voltar </button>
        </div>
    </div>
</div>
</div>
