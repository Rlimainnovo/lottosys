<div class="container-fluid mt-4">
    <h4 class="fw-bold text-primary">CONTROLE DE ESTOQUES</h4>

    {{-- Categorias por Grupo --}}
    <div class="row g-3">

        @php
            $categorias = [
                ['titulo' => 'Estoque Interno', 'cor' => 'bg-success', 'quantidade' => 124, 'percentual' => 30, 'valor' => '25M'],
                ['titulo' => 'Estoque Terceiros', 'cor' => 'bg-warning', 'quantidade' => 103, 'percentual' => 20, 'valor' => '56M'],
                ['titulo' => 'Estoque Lojas Próprias', 'cor' => 'bg-warning', 'quantidade' => 836, 'percentual' => 50, 'valor' => '79M'],
                ['titulo' => 'Estoque Matéria-Prima', 'cor' => 'bg-danger', 'quantidade' => 15, 'percentual' => 30, 'valor' => '25M'],
                ['titulo' => 'Estoque em Produção', 'cor' => 'bg-warning', 'quantidade' => 8, 'percentual' => 20, 'valor' => '56M'],
                ['titulo' => 'Estoque Produtos Acabados', 'cor' => 'bg-warning', 'quantidade' => 12, 'percentual' => 50, 'valor' => '79M']
            ];
        @endphp

        @foreach ($categorias as $categoria)
            <div class="col-md-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h6 class="fw-bold">{{ $categoria['titulo'] }}</h6>
                        <h3>{{ $categoria['quantidade'] }}</h3>
                        <div class="progress mb-2" style="height: 10px;">
                            <div class="progress-bar {{ $categoria['cor'] }}" style="width: {{ $categoria['percentual'] }}%"></div>
                        </div>
                        <p class="mb-0">Valor Custo: <strong>R$ {{ $categoria['valor'] }}</strong></p>
                    </div>
                </div>
            </div>
        @endforeach

    </div>

    {{-- Tabelas de Produtos por Categoria --}}
    <div class="row mt-4">
        @foreach ($categorias as $categoria)
            <div class="col-md-4">
                <div class="card">
                    <div class="card-header bg-light">{{ $categoria['titulo'] }}</div>
                    <div class="card-body p-0">
                        <table class="table table-sm table-striped mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produto</th>
                                    <th>VLT</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr><td>Happy Tinker</td><td>5879</td><td>Ativo</td></tr>
                                <tr><td>Eye Of Ra</td><td>3336</td><td>Ativo</td></tr>
                                <tr><td>Frutilla - Bravo</td><td>2682</td><td>Manutenção</td></tr>
                                <tr><td>Call Of Jungle</td><td>3333</td><td>Manutenção</td></tr>
                                <tr><td>Magic Troll</td><td>2842</td><td>Ativo</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Previsão de Estoques e Projeção --}}
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header fw-bold text-white bg-dark">Provisão de Estoques</div>
                <div class="card-body">
                    <select class="form-select mb-3">
                        <option>Bravo Game</option>
                        <option>Eye Of Ra</option>
                        <option>Flaming Hot</option>
                    </select>
                    <table class="table table-bordered table-sm">
                        <thead class="table-light">
                            <tr>
                                <th>Produto</th><th>Inicial</th><th>(+)Entrada</th><th>(-)Saída</th><th>(=)Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr><td>Call Of Jungle</td><td>25</td><td>5</td><td>7</td><td>23</td></tr>
                            <tr><td>Flaming Hot</td><td>18</td><td>2</td><td>5</td><td>15</td></tr>
                            <tr><td>Eye Of Ra</td><td>12</td><td>0</td><td>1</td><td>17</td></tr>
                            <tr><td>Frutilla</td><td>6</td><td>1</td><td>0</td><td>7</td></tr>
                            <tr><th>Total</th><th>61</th><th>8</th><th>13</th><th>56</th></tr>
                        </tbody>
                    </table>
                    <p class="mt-2"><strong>Giro:</strong> 1.5 | 1.2 | 0.5 | 0.7</p>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="card">
                <div class="card-header fw-bold text-white bg-dark">Projeção de Produção</div>
                <div class="card-body">
                    <div class="mb-2">
                        <label class="form-label">Data atual a:</label>
                        <input type="date" class="form-control" value="2025-08-30">
                    </div>
                    <table class="table table-sm table-bordered">
                        <thead class="table-light">
                            <tr><th>Terminais e Jogos</th><th>Modelo</th><th>Qtd</th><th>Dt. Previsão</th></tr>
                        </thead>
                        <tbody>
                            <tr><td>Call Of Jungle</td><td>Slam Top</td><td>10</td><td>06/08/2025</td></tr>
                            <tr><td>Flaming Hot</td><td>Baby</td><td>5</td><td>15/08/2025</td></tr>
                            <tr><td>Eye Of Ra</td><td>Lotep</td><td>2</td><td>20/08/2025</td></tr>
                            <tr><td>Frutilla</td><td>Preto</td><td>9</td><td>30/08/2025</td></tr>
                        </tbody>
                    </table>
                    <p><strong>Estoque Mínimo:</strong> 23<br><strong>Estoque Segurança:</strong> 15</p>
                </div>
            </div>
        </div>
    </div>
</div>
