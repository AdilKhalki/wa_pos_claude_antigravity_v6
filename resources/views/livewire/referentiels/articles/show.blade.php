<?php

use App\Models\Article;
use App\Models\Depot;
use App\Models\Stock as StockArticle;
use App\Models\StockMouvement;
use Livewire\Volt\Component;

new class extends Component {

    public Article $article;
    public array $stockParDepot = [];

    public function mount(int $id): void
    {
        $this->article = Article::with(['categorie', 'unite', 'marque', 'taxe'])->findOrFail($id);
        $this->chargerStock();
    }

    private function chargerStock(): void
    {
        if (!$this->article->gestion_stock) return;
        $this->stockParDepot = StockArticle::where('article_id', $this->article->id)
            ->with('depot')
            ->get()
            ->map(fn ($s) => [
                'depot'     => $s->depot->nom,
                'quantite'  => (float) $s->quantite,
                'cout_moyen' => (float) $s->cout_moyen,
                'valeur'    => (float) ($s->quantite * $s->cout_moyen),
                'alerte'    => $s->quantite <= $this->article->stock_alerte,
                'rupture'   => $s->quantite <= 0,
            ])
            ->toArray();
    }

    public function with(): array
    {
        return [
            'article'      => $this->article,
            'stockParDepot' => $this->stockParDepot,
            'mouvements'   => StockMouvement::where('article_id', $this->article->id)
                ->with('depot')
                ->latest('date_mouvement')
                ->limit(10)
                ->get(),
        ];
    }
}; ?>

<x-layouts::app title="Fiche article">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('referentiels.articles.index')" wire:navigate variant="ghost" />
                <div>
                    <div class="flex items-center gap-2">
                        <flux:heading size="xl">{{ $article->designation }}</flux:heading>
                        @if($article->est_service)
                            <flux:badge color="blue">Service</flux:badge>
                        @endif
                    </div>
                    <div class="font-mono text-sm text-zinc-400">{{ $article->reference }}</div>
                </div>
                <flux:badge :color="$article->actif ? 'green' : 'zinc'">{{ $article->actif ? 'Actif' : 'Inactif' }}</flux:badge>
            </div>
            <flux:button icon="pencil" :href="route('referentiels.articles.form', $article->id)" wire:navigate variant="primary">Modifier</flux:button>
        </div>

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            {{-- Infos article --}}
            <flux:card class="p-4 lg:col-span-2">
                <flux:heading size="sm" class="mb-3">Informations</flux:heading>
                <div class="grid grid-cols-2 gap-x-6 gap-y-2 text-sm">
                    <div>
                        <dt class="text-zinc-500">Catégorie</dt>
                        <dd>{{ $article->categorie?->nom ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Marque</dt>
                        <dd>{{ $article->marque?->nom ?? '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Unité</dt>
                        <dd>{{ $article->unite?->nom ?? '—' }} ({{ $article->unite?->symbole }})</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">TVA</dt>
                        <dd>{{ $article->taxe ? $article->taxe->taux . ' %' : '—' }}</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Prix achat HT</dt>
                        <dd class="font-mono">{{ number_format($article->prix_achat_ht, 4, ',', ' ') }} €</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Prix vente HT</dt>
                        <dd class="font-mono">{{ number_format($article->prix_vente_ht, 4, ',', ' ') }} €</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Prix vente TTC</dt>
                        <dd class="font-mono font-semibold text-blue-700">{{ number_format($article->prix_vente_ttc, 2, ',', ' ') }} €</dd>
                    </div>
                    <div>
                        <dt class="text-zinc-500">Marge</dt>
                        @php
                            $marge = $article->prix_achat_ht > 0
                                ? round(($article->prix_vente_ht - $article->prix_achat_ht) / $article->prix_achat_ht * 100, 1)
                                : 0;
                        @endphp
                        <dd class="font-semibold {{ $marge >= 0 ? 'text-green-700' : 'text-red-600' }}">{{ $marge }} %</dd>
                    </div>
                    @if($article->description)
                        <div class="col-span-2">
                            <dt class="text-zinc-500">Description</dt>
                            <dd class="text-zinc-600 dark:text-zinc-400 mt-1">{{ $article->description }}</dd>
                        </div>
                    @endif
                </div>
            </flux:card>

            {{-- Stock par dépôt --}}
            <div class="space-y-4">
                @if($article->gestion_stock && !$article->est_service)
                    <flux:card class="p-4">
                        <flux:heading size="sm" class="mb-3">Stock par dépôt</flux:heading>
                        @if(!empty($stockParDepot))
                            <div class="space-y-3">
                                @foreach($stockParDepot as $s)
                                    <div>
                                        <div class="flex items-center justify-between text-sm">
                                            <span class="font-medium">{{ $s['depot'] }}</span>
                                            <div class="flex items-center gap-2">
                                                @if($s['rupture'])
                                                    <flux:badge color="red" size="sm">Rupture</flux:badge>
                                                @elseif($s['alerte'])
                                                    <flux:badge color="orange" size="sm">Alerte</flux:badge>
                                                @endif
                                                <span class="font-mono font-semibold {{ $s['rupture'] ? 'text-red-600' : ($s['alerte'] ? 'text-orange-600' : '') }}">
                                                    {{ number_format($s['quantite'], 3, ',', ' ') }}
                                                </span>
                                            </div>
                                        </div>
                                        <div class="flex justify-between text-xs text-zinc-400 mt-0.5">
                                            <span>CMUP: {{ number_format($s['cout_moyen'], 4, ',', ' ') }} €</span>
                                            <span>Val: {{ number_format($s['valeur'], 2, ',', ' ') }} €</span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @else
                            <p class="text-sm text-zinc-400 text-center py-2">Aucun stock enregistré.</p>
                        @endif
                        <div class="mt-3 pt-3 border-t border-zinc-100 dark:border-zinc-800 flex justify-between text-sm">
                            <span class="text-zinc-500">Seuil alerte</span>
                            <span class="font-mono">{{ number_format($article->stock_alerte, 3, ',', ' ') }}</span>
                        </div>
                        <div class="flex justify-between text-sm">
                            <span class="text-zinc-500">Stock minimum</span>
                            <span class="font-mono">{{ number_format($article->stock_minimum, 3, ',', ' ') }}</span>
                        </div>
                    </flux:card>
                @else
                    <flux:card class="p-4">
                        <div class="text-center text-zinc-400 text-sm py-4">
                            {{ $article->est_service ? 'Article de type service' : 'Gestion stock désactivée' }}
                        </div>
                    </flux:card>
                @endif
            </div>
        </div>

        {{-- Derniers mouvements --}}
        @if($article->gestion_stock && $mouvements->isNotEmpty())
            <flux:card class="p-4">
                <div class="flex items-center justify-between mb-3">
                    <flux:heading size="sm">Derniers mouvements de stock</flux:heading>
                    <flux:button size="sm" :href="route('stock.mouvements')" wire:navigate variant="ghost">Voir tout</flux:button>
                </div>
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Type</flux:table.column>
                        <flux:table.column>Dépôt</flux:table.column>
                        <flux:table.column class="text-right">Quantité</flux:table.column>
                        <flux:table.column class="text-right">Stock après</flux:table.column>
                        <flux:table.column>Document</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @foreach($mouvements as $mvt)
                            <flux:table.row>
                                <flux:table.cell>{{ $mvt->date_mouvement->format('d/m/Y H:i') }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge :color="match($mvt->type) {
                                        'entree'=>'green','sortie'=>'red','transfert'=>'blue',
                                        'inventaire'=>'purple','ajustement'=>'orange',default=>'zinc'
                                    }">{{ ucfirst($mvt->type) }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell class="text-sm">{{ $mvt->depot->nom }}</flux:table.cell>
                                <flux:table.cell class="text-right font-mono {{ $mvt->type === 'sortie' ? 'text-red-600' : 'text-green-700' }}">
                                    {{ $mvt->type === 'sortie' ? '-' : '+' }}{{ number_format($mvt->quantite, 3, ',', ' ') }}
                                </flux:table.cell>
                                <flux:table.cell class="text-right font-mono">{{ number_format($mvt->stock_apres, 3, ',', ' ') }}</flux:table.cell>
                                <flux:table.cell class="font-mono text-xs text-zinc-400">{{ $mvt->document_numero ?? '—' }}</flux:table.cell>
                            </flux:table.row>
                        @endforeach
                    </flux:table.rows>
                </flux:table>
            </flux:card>
        @endif
    </div>
</x-layouts::app>
