<x-layouts::app :title="'Tableau de bord'">

@php
    $fmt = fn($v) => number_format($v, 2, ',', ' ');
    $fmtN = fn($v) => number_format($v, 0, ',', ' ');
@endphp

<style>
.kpi-card { border-left: 4px solid; }
.kpi-blue   { border-color: #4680ff; }
.kpi-green  { border-color: #2ed8b6; }
.kpi-orange { border-color: #ffb64d; }
.kpi-red    { border-color: #ff5370; }
.kpi-purple { border-color: #a389d4; }
.kpi-teal   { border-color: #00bcd4; }
.kpi-icon { width:50px;height:50px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:1.3rem; }
.section-title { font-size:1rem;font-weight:700;color:#37474f;border-bottom:2px solid #4680ff;padding-bottom:6px;margin-bottom:16px; }
.badge-count { display:inline-block;min-width:22px;padding:2px 6px;border-radius:10px;font-size:.75rem;font-weight:700;text-align:center; }
</style>

{{-- ═══════════════════════════════════════════════════ --}}
{{-- ROW 1 : KPI Ventes                                   --}}
{{-- ═══════════════════════════════════════════════════ --}}
<div class="row">
    {{-- CA du mois --}}
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-blue">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">CA DU MOIS (TTC)</p>
                        <h4 class="mb-0 font-weight-bold">{{ $fmt($caMois) }} €</h4>
                        @if($evolutionMois !== null)
                            <small class="{{ $evolutionMois >= 0 ? 'text-success' : 'text-danger' }}">
                                <i class="feather {{ $evolutionMois >= 0 ? 'icon-trending-up' : 'icon-trending-down' }}"></i>
                                {{ $evolutionMois >= 0 ? '+' : '' }}{{ $evolutionMois }}% vs mois préc.
                            </small>
                        @endif
                    </div>
                    <div class="kpi-icon bg-primary text-white"><i class="feather icon-trending-up"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- CA de l'année --}}
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-green">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">CA ANNÉE {{ now()->year }} (TTC)</p>
                        <h4 class="mb-0 font-weight-bold">{{ $fmt($caAnnee) }} €</h4>
                        <small class="text-muted">Encaissé ce mois : {{ $fmt($encaissementsMois) }} €</small>
                    </div>
                    <div class="kpi-icon bg-success text-white"><i class="feather icon-bar-chart-2"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Créances clients --}}
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-orange">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">CRÉANCES CLIENTS</p>
                        <h4 class="mb-0 font-weight-bold">{{ $fmt($creancesClients) }} €</h4>
                        @if($creancesEnRetard > 0)
                            <small class="text-danger"><i class="feather icon-alert-circle"></i> {{ $fmt($creancesEnRetard) }} € en retard</small>
                        @else
                            <small class="text-success">Aucun retard</small>
                        @endif
                    </div>
                    <div class="kpi-icon bg-warning text-white"><i class="feather icon-users"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Dettes fournisseurs --}}
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-red">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">DETTES FOURNISSEURS</p>
                        <h4 class="mb-0 font-weight-bold">{{ $fmt($dettesFournisseurs) }} €</h4>
                        <small class="text-muted">À régler aux fournisseurs</small>
                    </div>
                    <div class="kpi-icon bg-danger text-white"><i class="feather icon-home"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════ --}}
{{-- ROW 2 : Trésorerie + Stock + Rentabilité             --}}
{{-- ═══════════════════════════════════════════════════ --}}
<div class="row">
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-teal">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">MONTANT EN CAISSE</p>
                        <h4 class="mb-0 font-weight-bold">{{ $fmt($montantCaisses) }} €</h4>
                        <small class="text-muted">Toutes caisses actives</small>
                    </div>
                    <div class="kpi-icon bg-info text-white"><i class="feather icon-briefcase"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-purple">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">MONTANT EN BANQUE</p>
                        <h4 class="mb-0 font-weight-bold">{{ $fmt($montantBanques) }} €</h4>
                        <small class="text-muted">Tous comptes actifs</small>
                    </div>
                    <div class="kpi-icon bg-secondary text-white"><i class="feather icon-credit-card"></i></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-blue">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">VALEUR DU STOCK</p>
                        <h4 class="mb-0 font-weight-bold">{{ $fmt($valeurStock) }} €</h4>
                        @if($nbArticlesStockCritique > 0)
                            <small class="text-danger"><i class="feather icon-alert-triangle"></i> {{ $nbArticlesStockCritique }} article(s) critique(s)</small>
                        @else
                            <small class="text-success">Stock OK</small>
                        @endif
                    </div>
                    <div class="kpi-icon bg-primary text-white"><i class="feather icon-layers"></i></div>
                </div>
            </div>
        </div>
    </div>

    {{-- Rentabilité --}}
    <div class="col-xl-3 col-md-6">
        <div class="card kpi-card kpi-green">
            <div class="card-body">
                <div class="d-flex align-items-center justify-content-between">
                    <div>
                        <p class="text-muted mb-1" style="font-size:.8rem">MARGE BRUTE {{ now()->year }}</p>
                        <h4 class="mb-0 font-weight-bold {{ $margebrute >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $fmt($margebrute) }} €
                        </h4>
                        <small class="text-muted">Taux : <strong>{{ $tauxMarge }}%</strong></small>
                    </div>
                    <div class="kpi-icon bg-success text-white"><i class="feather icon-percent"></i></div>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════ --}}
{{-- ROW 3 : Graphique CA 12 mois + Documents en attente  --}}
{{-- ═══════════════════════════════════════════════════ --}}
<div class="row">
    <div class="col-xl-8">
        <div class="card">
            <div class="card-header">
                <p class="section-title mb-0">Évolution CA vs Achats — 12 derniers mois</p>
            </div>
            <div class="card-body">
                <canvas id="chartCaMois" height="100"></canvas>
            </div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card h-100">
            <div class="card-header">
                <p class="section-title mb-0">Documents en attente
                    <span class="badge badge-danger ml-2">{{ $totalDocsEnAttente }}</span>
                </p>
            </div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush">
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="feather icon-file-text text-primary mr-2"></i>
                            <a href="{{ route('ventes.devis.index') }}">Devis envoyés</a></span>
                        <span class="badge-count bg-primary text-white">{{ $devisEnAttente }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="feather icon-shopping-cart text-info mr-2"></i>
                            <a href="{{ route('ventes.commandes.index') }}">Commandes en cours</a></span>
                        <span class="badge-count bg-info text-white">{{ $commandesEnCours }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="feather icon-truck text-warning mr-2"></i>
                            <a href="{{ route('ventes.bons-livraison.index') }}">BL à valider</a></span>
                        <span class="badge-count bg-warning text-white">{{ $blAValider }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="feather icon-credit-card text-danger mr-2"></i>
                            <a href="{{ route('ventes.factures.index') }}">Factures clients impayées</a></span>
                        <span class="badge-count bg-danger text-white">{{ $facturesNonPayees }}</span>
                    </li>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <span><i class="feather icon-clipboard text-secondary mr-2"></i>
                            <a href="{{ route('achats.commandes.index') }}">Cmd fournisseurs en cours</a></span>
                        <span class="badge-count bg-secondary text-white">{{ $cmdFournEnAttente }}</span>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════ --}}
{{-- ROW 4 : CA par client + CA par article               --}}
{{-- ═══════════════════════════════════════════════════ --}}
<div class="row">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <p class="section-title mb-0">Ventes par client — Top 8 {{ now()->year }}</p>
            </div>
            <div class="card-body">
                <canvas id="chartCaClient" height="150"></canvas>
            </div>
        </div>
    </div>
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <p class="section-title mb-0">Ventes par article — Top 8 {{ now()->year }}</p>
            </div>
            <div class="card-body">
                <canvas id="chartCaArticle" height="150"></canvas>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════ --}}
{{-- ROW 5 : Top Clients + Top Produits                   --}}
{{-- ═══════════════════════════════════════════════════ --}}
<div class="row">
    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <p class="section-title mb-0">Top 10 Clients {{ now()->year }}</p>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Client</th>
                                <th class="text-center">Factures</th>
                                <th class="text-right">CA TTC</th>
                                <th class="text-right">Restant</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topClients as $i => $c)
                            <tr>
                                <td><span class="badge {{ $i < 3 ? 'badge-warning' : 'badge-light' }}">{{ $i+1 }}</span></td>
                                <td><a href="{{ route('referentiels.clients.show', $c->id) }}">{{ $c->nom }}</a></td>
                                <td class="text-center">{{ $c->nb_factures }}</td>
                                <td class="text-right font-weight-bold">{{ $fmt($c->ca_ttc) }} €</td>
                                <td class="text-right {{ $c->restant > 0 ? 'text-danger' : 'text-success' }}">
                                    {{ $c->restant > 0 ? $fmt($c->restant).' €' : '✓' }}
                                </td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Aucune donnée</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-6">
        <div class="card">
            <div class="card-header">
                <p class="section-title mb-0">Top 10 Produits {{ now()->year }}</p>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>#</th>
                                <th>Article</th>
                                <th class="text-right">Qté vendue</th>
                                <th class="text-right">CA TTC</th>
                                <th class="text-right">Px moy HT</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($topProduits as $i => $p)
                            <tr>
                                <td><span class="badge {{ $i < 3 ? 'badge-warning' : 'badge-light' }}">{{ $i+1 }}</span></td>
                                <td>
                                    <small class="text-muted">{{ $p->reference }}</small><br>
                                    {{ Str::limit($p->designation, 30) }}
                                </td>
                                <td class="text-right">{{ $fmtN($p->qte_vendue) }}</td>
                                <td class="text-right font-weight-bold">{{ $fmt($p->ca_ttc) }} €</td>
                                <td class="text-right">{{ $fmt($p->prix_moyen) }} €</td>
                            </tr>
                            @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Aucune donnée</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════ --}}
{{-- ROW 6 : Rentabilité détail + Stock critique           --}}
{{-- ═══════════════════════════════════════════════════ --}}
<div class="row">
    <div class="col-xl-5">
        <div class="card">
            <div class="card-header">
                <p class="section-title mb-0">Rentabilité commerciale {{ now()->year }}</p>
            </div>
            <div class="card-body">
                <canvas id="chartRentabilite" height="160"></canvas>
                <div class="mt-3">
                    <table class="table table-sm table-bordered mb-0">
                        <tbody>
                            <tr>
                                <td class="text-muted">CA HT</td>
                                <td class="text-right font-weight-bold">{{ $fmt($caHtAnnee) }} €</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Achats HT</td>
                                <td class="text-right text-danger">{{ $fmt($achatsHtAnnee) }} €</td>
                            </tr>
                            <tr>
                                <td class="text-muted">Coût des ventes</td>
                                <td class="text-right text-danger">{{ $fmt($coutVentes) }} €</td>
                            </tr>
                            <tr class="table-success">
                                <td class="font-weight-bold">Marge brute</td>
                                <td class="text-right font-weight-bold">{{ $fmt($margebrute) }} € ({{ $tauxMarge }}%)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center">
                <p class="section-title mb-0">Stock critique
                    @if($nbArticlesStockCritique > 0)
                        <span class="badge badge-danger ml-2">{{ $nbArticlesStockCritique }}</span>
                    @endif
                </p>
                <a href="{{ route('stock.index') }}" class="btn btn-sm btn-outline-primary">Voir tout le stock</a>
            </div>
            <div class="card-body p-0">
                @if($stockCritique->isEmpty())
                    <div class="text-center py-4 text-success">
                        <i class="feather icon-check-circle" style="font-size:2rem"></i>
                        <p class="mt-2 mb-0">Tous les stocks sont suffisants</p>
                    </div>
                @else
                <div class="table-responsive">
                    <table class="table table-hover table-sm mb-0">
                        <thead class="thead-light">
                            <tr>
                                <th>Référence</th>
                                <th>Désignation</th>
                                <th class="text-right">Stock actuel</th>
                                <th class="text-right">Seuil alerte</th>
                                <th class="text-center">État</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($stockCritique as $s)
                            <tr>
                                <td><small class="font-weight-bold">{{ $s->reference }}</small></td>
                                <td>{{ Str::limit($s->designation, 35) }}</td>
                                <td class="text-right text-danger font-weight-bold">{{ $fmtN($s->quantite) }}</td>
                                <td class="text-right text-muted">{{ $fmtN($s->stock_alerte) }}</td>
                                <td class="text-center">
                                    @if($s->quantite <= 0)
                                        <span class="badge badge-danger">Rupture</span>
                                    @else
                                        <span class="badge badge-warning">Critique</span>
                                    @endif
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

{{-- ═══════════════════════════════════════════════════ --}}
{{-- SCRIPTS Chart.js                                     --}}
{{-- ═══════════════════════════════════════════════════ --}}
@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
const COLORS = ['#4680ff','#2ed8b6','#ffb64d','#ff5370','#a389d4','#00bcd4','#f44236','#e91e63','#9c27b0','#3f51b5','#009688','#8bc34a'];

// ── Graphique CA vs Achats 12 mois
const caData = @json($caParMois);
new Chart(document.getElementById('chartCaMois'), {
    type: 'bar',
    data: {
        labels: caData.map(d => d.mois),
        datasets: [
            {
                label: 'CA TTC (€)',
                data: caData.map(d => d.ca),
                backgroundColor: 'rgba(70,128,255,0.7)',
                borderColor: '#4680ff',
                borderWidth: 1,
                order: 2,
            },
            {
                label: 'Achats TTC (€)',
                data: caData.map(d => d.achats),
                backgroundColor: 'rgba(255,83,112,0.5)',
                borderColor: '#ff5370',
                borderWidth: 1,
                order: 2,
            },
            {
                label: 'Marge (€)',
                data: caData.map(d => Math.round((d.ca - d.achats) * 100) / 100),
                type: 'line',
                borderColor: '#2ed8b6',
                backgroundColor: 'rgba(46,216,182,0.1)',
                borderWidth: 2,
                pointRadius: 4,
                fill: true,
                order: 1,
                yAxisID: 'y',
            }
        ]
    },
    options: {
        responsive: true,
        plugins: { legend: { position: 'top' } },
        scales: {
            y: { beginAtZero: true, ticks: { callback: v => v.toLocaleString('fr-FR') + ' €' } }
        }
    }
});

// ── Graphique CA par client (horizontal bars)
const clientData = @json($caParClient);
new Chart(document.getElementById('chartCaClient'), {
    type: 'bar',
    data: {
        labels: clientData.map(d => d.nom.length > 20 ? d.nom.substring(0,20)+'…' : d.nom),
        datasets: [{
            label: 'CA TTC (€)',
            data: clientData.map(d => d.ca),
            backgroundColor: COLORS.slice(0, clientData.length),
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { x: { ticks: { callback: v => v.toLocaleString('fr-FR') + ' €' } } }
    }
});

// ── Graphique CA par article (horizontal bars)
const articleData = @json($caParArticle);
new Chart(document.getElementById('chartCaArticle'), {
    type: 'bar',
    data: {
        labels: articleData.map(d => d.designation.length > 22 ? d.designation.substring(0,22)+'…' : d.designation),
        datasets: [{
            label: 'CA TTC (€)',
            data: articleData.map(d => d.ca),
            backgroundColor: COLORS.slice(0, articleData.length).map(c => c + 'cc'),
        }]
    },
    options: {
        indexAxis: 'y',
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { x: { ticks: { callback: v => v.toLocaleString('fr-FR') + ' €' } } }
    }
});

// ── Graphique Rentabilité (doughnut)
new Chart(document.getElementById('chartRentabilite'), {
    type: 'doughnut',
    data: {
        labels: ['Marge brute', 'Coût des ventes'],
        datasets: [{
            data: [Math.max(0, {{ $margebrute }}), {{ $coutVentes }}],
            backgroundColor: ['#2ed8b6', '#ff5370'],
            borderWidth: 2,
        }]
    },
    options: {
        responsive: true,
        cutout: '65%',
        plugins: {
            legend: { position: 'bottom' },
            tooltip: { callbacks: { label: ctx => ctx.label + ' : ' + ctx.parsed.toLocaleString('fr-FR') + ' €' } }
        }
    }
});
</script>
@endpush

</x-layouts::app>
