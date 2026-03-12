<?php

use App\Models\Depot;
use App\Models\Stock;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $depotId = '';
    public string $alerteOnly = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedDepotId(): void { $this->resetPage(); }
    public function updatedAlerteOnly(): void { $this->resetPage(); }

    public function with(): array
    {
        $query = Stock::with(['article.categorie', 'article.unite', 'depot'])
            ->join('articles', 'stocks.article_id', '=', 'articles.id')
            ->select('stocks.*')
            ->when($this->search, fn ($q) => $q->where(function ($q) {
                $q->where('articles.reference', 'like', "%{$this->search}%")
                  ->orWhere('articles.designation', 'like', "%{$this->search}%");
            }))
            ->when($this->depotId, fn ($q) => $q->where('stocks.depot_id', $this->depotId))
            ->when($this->alerteOnly === 'alerte', fn ($q) => $q->whereRaw('stocks.quantite <= articles.stock_alerte AND articles.stock_alerte > 0'))
            ->when($this->alerteOnly === 'rupture', fn ($q) => $q->where('stocks.quantite', '<=', 0))
            ->orderBy('articles.reference');

        return [
            'stocks'      => $query->paginate(25),
            'depots'      => Depot::where('actif', true)->orderBy('nom')->get(),
            'totalValeur' => Stock::sum(DB::raw('quantite * cout_moyen')),
        ];
    }
}; ?>

<x-layouts::app title="État du stock">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">État du stock</flux:heading>
            <div class="flex gap-2">
                <flux:button icon="arrows-right-left" :href="route('stock.transferts')" wire:navigate variant="ghost">
                    Transferts
                </flux:button>
                <flux:button icon="clipboard-document-check" :href="route('stock.inventaires.index')" wire:navigate variant="ghost">
                    Inventaires
                </flux:button>
            </div>
        </div>

        <flux:card class="p-4">
            <div class="flex items-center gap-4">
                <div class="rounded-full bg-purple-100 p-3 dark:bg-purple-900">
                    <flux:icon name="cube" class="size-6 text-purple-600" />
                </div>
                <div>
                    <flux:text size="sm" class="text-zinc-500">Valeur totale du stock</flux:text>
                    <div class="text-2xl font-bold">{{ number_format($totalValeur, 2, ',', ' ') }} €</div>
                </div>
            </div>
        </flux:card>

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Référence, désignation..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="depotId" class="w-48">
                    <option value="">Tous les dépôts</option>
                    @foreach($depots as $depot)
                        <option value="{{ $depot->id }}">{{ $depot->nom }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="alerteOnly" class="w-40">
                    <option value="">Tous</option>
                    <option value="alerte">En alerte</option>
                    <option value="rupture">En rupture</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Référence</flux:table.column>
                    <flux:table.column>Désignation</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column class="text-right">Quantité</flux:table.column>
                    <flux:table.column class="text-right">CMUP</flux:table.column>
                    <flux:table.column class="text-right">Valeur</flux:table.column>
                    <flux:table.column>État</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($stocks as $stock)
                        @php
                            $enAlerte = $stock->article->stock_alerte > 0 && $stock->quantite <= $stock->article->stock_alerte;
                            $enRupture = $stock->quantite <= 0;
                        @endphp
                        <flux:table.row class="{{ $enRupture ? 'bg-red-50 dark:bg-red-900/20' : ($enAlerte ? 'bg-orange-50 dark:bg-orange-900/20' : '') }}">
                            <flux:table.cell>
                                <span class="font-mono text-sm font-semibold text-blue-600">{{ $stock->article->reference }}</span>
                            </flux:table.cell>
                            <flux:table.cell>{{ $stock->article->designation }}</flux:table.cell>
                            <flux:table.cell>{{ $stock->depot->nom }}</flux:table.cell>
                            <flux:table.cell class="text-right font-medium">
                                {{ number_format($stock->quantite, 3, ',', ' ') }}
                                <span class="text-xs text-zinc-400">{{ $stock->article->unite?->symbole }}</span>
                            </flux:table.cell>
                            <flux:table.cell class="text-right">{{ number_format($stock->cout_moyen, 4, ',', ' ') }} €</flux:table.cell>
                            <flux:table.cell class="text-right font-medium">
                                {{ number_format($stock->quantite * $stock->cout_moyen, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                @if($enRupture)
                                    <flux:badge color="red">Rupture</flux:badge>
                                @elseif($enAlerte)
                                    <flux:badge color="orange">Alerte</flux:badge>
                                @else
                                    <flux:badge color="green">OK</flux:badge>
                                @endif
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">
                                Aucun article en stock.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($stocks->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $stocks->links() }}
                </div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
