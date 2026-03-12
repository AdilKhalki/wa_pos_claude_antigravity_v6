<?php

use App\Models\Article;
use App\Models\Depot;
use App\Models\StockMouvement;
use App\Models\Stock;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {

    // Form fields
    public string $depotSourceId = '';
    public string $depotDestinationId = '';
    public string $articleSearch = '';
    public ?int $articleId = null;
    public string $articleNom = '';
    public float $quantite = 0;
    public string $notes = '';

    // UI state
    public bool $showArticleSuggestions = false;
    public float $stockDisponible = 0;
    public bool $showSuccessAlert = false;
    public string $successMessage = '';
    public string $errorMessage = '';

    public function updatedDepotSourceId(): void
    {
        $this->articleId = null;
        $this->articleNom = '';
        $this->articleSearch = '';
        $this->stockDisponible = 0;
    }

    public function updatedArticleSearch(): void
    {
        $this->showArticleSuggestions = strlen($this->articleSearch) >= 2;
        if (!$this->showArticleSuggestions) {
            $this->articleId = null;
            $this->articleNom = '';
            $this->stockDisponible = 0;
        }
    }

    public function selectArticle(int $id, string $reference, string $designation): void
    {
        $this->articleId = $id;
        $this->articleNom = "{$reference} — {$designation}";
        $this->articleSearch = "{$reference} — {$designation}";
        $this->showArticleSuggestions = false;

        if ($this->depotSourceId) {
            $stock = Stock::where('article_id', $id)
                ->where('depot_id', $this->depotSourceId)
                ->first();
            $this->stockDisponible = $stock ? (float) $stock->quantite : 0;
        }
    }

    public function transferer(StockService $stockService): void
    {
        $this->errorMessage = '';
        $this->showSuccessAlert = false;

        $this->validate([
            'depotSourceId'      => 'required|integer|exists:depots,id',
            'depotDestinationId' => 'required|integer|exists:depots,id|different:depotSourceId',
            'articleId'          => 'required|integer|exists:articles,id',
            'quantite'           => 'required|numeric|min:0.0001',
        ], [
            'depotSourceId.required'          => 'Veuillez sélectionner le dépôt source.',
            'depotDestinationId.required'     => 'Veuillez sélectionner le dépôt destination.',
            'depotDestinationId.different'    => 'Le dépôt destination doit être différent du dépôt source.',
            'articleId.required'              => 'Veuillez sélectionner un article.',
            'quantite.min'                    => 'La quantité doit être supérieure à zéro.',
        ]);

        // Manual stock sufficiency check before calling service
        $stock = Stock::where('article_id', $this->articleId)
            ->where('depot_id', $this->depotSourceId)
            ->first();
        $disponible = $stock ? (float) $stock->quantite : 0;

        $article = Article::find($this->articleId);
        if ($article && $article->gestion_stock && $disponible < $this->quantite) {
            $this->errorMessage = "Stock insuffisant dans le dépôt source. Disponible : " .
                number_format($disponible, 3, ',', ' ') . " " . ($article->unite?->symbole ?? '');
            return;
        }

        try {
            $stockService->transfert(
                articleId:            $this->articleId,
                depotSourceId:        (int) $this->depotSourceId,
                depotDestinationId:   (int) $this->depotDestinationId,
                quantite:             $this->quantite,
                motif:                $this->notes ?: null,
            );

            $depotSource = Depot::find($this->depotSourceId);
            $depotDest   = Depot::find($this->depotDestinationId);
            $this->successMessage = "Transfert effectué : {$article->designation} × " .
                number_format($this->quantite, 3, ',', ' ') .
                " de « {$depotSource->nom} » vers « {$depotDest->nom} »";
            $this->showSuccessAlert = true;

            // Reset form
            $this->depotSourceId      = '';
            $this->depotDestinationId = '';
            $this->articleId          = null;
            $this->articleNom         = '';
            $this->articleSearch      = '';
            $this->quantite           = 0;
            $this->notes              = '';
            $this->stockDisponible    = 0;

        } catch (\App\Exceptions\StockInsuffisantException $e) {
            $this->errorMessage = $e->getMessage();
        } catch (\Throwable $e) {
            $this->errorMessage = "Erreur lors du transfert : " . $e->getMessage();
        }
    }

    public function with(): array
    {
        $suggestions = [];
        if ($this->showArticleSuggestions && strlen($this->articleSearch) >= 2) {
            $suggestions = Article::where('actif', true)
                ->where('gestion_stock', true)
                ->where(function ($q) {
                    $q->where('reference', 'like', "%{$this->articleSearch}%")
                      ->orWhere('designation', 'like', "%{$this->articleSearch}%");
                })
                ->when($this->depotSourceId, fn ($q) => $q->whereHas('stocks', fn ($sq) =>
                    $sq->where('depot_id', $this->depotSourceId)->where('quantite', '>', 0)
                ))
                ->with('unite')
                ->orderBy('reference')
                ->limit(10)
                ->get();
        }

        return [
            'depots'           => Depot::where('actif', true)->orderBy('nom')->get(),
            'articleSuggestions' => $suggestions,
            'recentTransferts' => StockMouvement::with(['article', 'depot', 'depotDestination', 'user'])
                ->where('type', 'transfert')
                ->latest('date_mouvement')
                ->limit(20)
                ->get(),
        ];
    }
}; ?>

<x-layouts::app title="Transferts de stock">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Transferts de stock</flux:heading>
            <div class="flex gap-2">
                <flux:button icon="archive-box" :href="route('stock.index')" wire:navigate variant="ghost">
                    État du stock
                </flux:button>
                <flux:button icon="arrow-trending-up" :href="route('stock.mouvements')" wire:navigate variant="ghost">
                    Mouvements
                </flux:button>
            </div>
        </div>

        {{-- Success / Error alerts --}}
        @if($showSuccessAlert)
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.heading>Transfert enregistré</flux:callout.heading>
                <flux:callout.text>{{ $successMessage }}</flux:callout.text>
            </flux:callout>
        @endif

        @if($errorMessage)
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.heading>Erreur</flux:callout.heading>
                <flux:callout.text>{{ $errorMessage }}</flux:callout.text>
            </flux:callout>
        @endif

        {{-- Transfer Form --}}
        <flux:card class="p-6">
            <flux:heading size="lg" class="mb-5">Nouveau transfert</flux:heading>

            <form wire:submit.prevent="transferer" class="space-y-5">

                {{-- Depots row --}}
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <flux:label for="depotSource">Dépôt source <span class="text-red-500">*</span></flux:label>
                        <flux:select wire:model.live="depotSourceId" id="depotSource" class="mt-1 w-full">
                            <option value="">— Sélectionner le dépôt source —</option>
                            @foreach($depots as $depot)
                                <option value="{{ $depot->id }}">{{ $depot->nom }}</option>
                            @endforeach
                        </flux:select>
                        @error('depotSourceId')
                            <flux:text size="sm" class="mt-1 text-red-500">{{ $message }}</flux:text>
                        @enderror
                    </div>

                    <div>
                        <flux:label for="depotDest">Dépôt destination <span class="text-red-500">*</span></flux:label>
                        <flux:select wire:model.live="depotDestinationId" id="depotDest" class="mt-1 w-full">
                            <option value="">— Sélectionner le dépôt destination —</option>
                            @foreach($depots as $depot)
                                @if($depot->id != $depotSourceId)
                                    <option value="{{ $depot->id }}">{{ $depot->nom }}</option>
                                @endif
                            @endforeach
                        </flux:select>
                        @error('depotDestinationId')
                            <flux:text size="sm" class="mt-1 text-red-500">{{ $message }}</flux:text>
                        @enderror
                    </div>
                </div>

                {{-- Article search --}}
                <div class="relative">
                    <flux:label for="articleSearch">Article <span class="text-red-500">*</span></flux:label>
                    <div class="relative mt-1">
                        <flux:input
                            wire:model.live.debounce.300ms="articleSearch"
                            id="articleSearch"
                            placeholder="Rechercher par référence ou désignation..."
                            icon="magnifying-glass"
                            :disabled="!$depotSourceId"
                            class="w-full"
                        />
                        @if(!$depotSourceId)
                            <flux:text size="sm" class="mt-1 text-zinc-400">Sélectionnez d'abord le dépôt source.</flux:text>
                        @endif
                    </div>

                    {{-- Suggestions dropdown --}}
                    @if($showArticleSuggestions && count($articleSuggestions) > 0)
                        <div class="absolute z-50 mt-1 w-full overflow-hidden rounded-lg border border-zinc-200 bg-white shadow-lg dark:border-zinc-700 dark:bg-zinc-800">
                            @foreach($articleSuggestions as $suggestion)
                                @php
                                    $stockQte = $suggestion->stocks->where('depot_id', $depotSourceId)->first()?->quantite ?? 0;
                                @endphp
                                <button
                                    type="button"
                                    wire:click="selectArticle({{ $suggestion->id }}, '{{ addslashes($suggestion->reference) }}', '{{ addslashes($suggestion->designation) }}')"
                                    class="flex w-full items-center justify-between px-4 py-2.5 text-left hover:bg-zinc-50 dark:hover:bg-zinc-700"
                                >
                                    <div>
                                        <span class="font-mono text-sm font-semibold text-blue-600">{{ $suggestion->reference }}</span>
                                        <span class="ml-2 text-sm text-zinc-700 dark:text-zinc-300">{{ $suggestion->designation }}</span>
                                    </div>
                                    <div class="ml-4 shrink-0 text-right">
                                        <flux:badge color="zinc" size="sm">
                                            Stock : {{ number_format($stockQte, 3, ',', ' ') }} {{ $suggestion->unite?->symbole }}
                                        </flux:badge>
                                    </div>
                                </button>
                            @endforeach
                        </div>
                    @elseif($showArticleSuggestions && count($articleSuggestions) === 0)
                        <div class="absolute z-50 mt-1 w-full rounded-lg border border-zinc-200 bg-white px-4 py-3 text-sm text-zinc-400 shadow-lg dark:border-zinc-700 dark:bg-zinc-800">
                            Aucun article trouvé avec du stock dans ce dépôt.
                        </div>
                    @endif

                    @error('articleId')
                        <flux:text size="sm" class="mt-1 text-red-500">{{ $message }}</flux:text>
                    @enderror
                </div>

                {{-- Selected article info + quantity --}}
                @if($articleId)
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div class="rounded-lg bg-blue-50 p-3 dark:bg-blue-900/20">
                            <flux:text size="sm" class="text-zinc-500">Article sélectionné</flux:text>
                            <div class="mt-0.5 font-medium text-zinc-800 dark:text-zinc-100">{{ $articleNom }}</div>
                            <div class="mt-1 flex items-center gap-2">
                                <flux:text size="sm" class="text-zinc-500">Stock disponible :</flux:text>
                                <flux:badge :color="$stockDisponible > 0 ? 'green' : 'red'">
                                    {{ number_format($stockDisponible, 3, ',', ' ') }}
                                </flux:badge>
                            </div>
                        </div>

                        <div>
                            <flux:label for="quantite">Quantité à transférer <span class="text-red-500">*</span></flux:label>
                            <flux:input
                                wire:model="quantite"
                                id="quantite"
                                type="number"
                                step="0.001"
                                min="0.001"
                                :max="$stockDisponible"
                                class="mt-1 w-full"
                                placeholder="0.000"
                            />
                            @error('quantite')
                                <flux:text size="sm" class="mt-1 text-red-500">{{ $message }}</flux:text>
                            @enderror
                        </div>
                    </div>
                @else
                    <div>
                        <flux:label for="quantite">Quantité à transférer <span class="text-red-500">*</span></flux:label>
                        <flux:input
                            wire:model="quantite"
                            id="quantite"
                            type="number"
                            step="0.001"
                            min="0.001"
                            class="mt-1 w-full"
                            placeholder="0.000"
                            :disabled="!$articleId"
                        />
                        @error('quantite')
                            <flux:text size="sm" class="mt-1 text-red-500">{{ $message }}</flux:text>
                        @enderror
                    </div>
                @endif

                {{-- Notes --}}
                <div>
                    <flux:label for="notes">Motif / Notes</flux:label>
                    <flux:textarea
                        wire:model="notes"
                        id="notes"
                        rows="2"
                        placeholder="Motif du transfert (optionnel)..."
                        class="mt-1 w-full"
                    />
                </div>

                {{-- Actions --}}
                <div class="flex items-center justify-end gap-3 border-t border-zinc-200 pt-4 dark:border-zinc-700">
                    <flux:button
                        type="button"
                        wire:click="$set('showSuccessAlert', false)"
                        variant="ghost"
                        onclick="this.closest('form').reset(); @this.set('articleId', null); @this.set('articleNom', ''); @this.set('articleSearch', ''); @this.set('stockDisponible', 0); @this.set('quantite', 0); @this.set('notes', ''); @this.set('depotSourceId', ''); @this.set('depotDestinationId', '');"
                    >
                        Annuler
                    </flux:button>
                    <flux:button type="submit" variant="primary" icon="arrows-right-left">
                        Effectuer le transfert
                    </flux:button>
                </div>

            </form>
        </flux:card>

        {{-- Recent transfers --}}
        <flux:card>
            <div class="flex items-center justify-between border-b border-zinc-200 p-4 dark:border-zinc-700">
                <flux:heading size="lg">Transferts récents</flux:heading>
                <flux:badge color="zinc">20 derniers</flux:badge>
            </div>

            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Article</flux:table.column>
                    <flux:table.column>Dépôt source</flux:table.column>
                    <flux:table.column>Dépôt destination</flux:table.column>
                    <flux:table.column class="text-right">Quantité</flux:table.column>
                    <flux:table.column class="text-right">Valeur</flux:table.column>
                    <flux:table.column>Motif</flux:table.column>
                    <flux:table.column>Par</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($recentTransferts as $transfert)
                        <flux:table.row>
                            <flux:table.cell class="whitespace-nowrap">
                                <div class="text-sm">{{ $transfert->date_mouvement->format('d/m/Y') }}</div>
                                <div class="text-xs text-zinc-400">{{ $transfert->date_mouvement->format('H:i') }}</div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="font-mono text-xs font-semibold text-blue-600">{{ $transfert->article->reference }}</div>
                                <div class="text-sm text-zinc-700 dark:text-zinc-300">{{ $transfert->article->designation }}</div>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge color="orange" size="sm">{{ $transfert->depot->nom }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge color="blue" size="sm">{{ $transfert->depotDestination?->nom ?? '—' }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-semibold">
                                {{ number_format($transfert->quantite, 3, ',', ' ') }}
                            </flux:table.cell>
                            <flux:table.cell class="text-right text-zinc-500">
                                {{ number_format($transfert->cout_total, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell class="max-w-[180px] truncate text-sm text-zinc-500">
                                {{ $transfert->motif ?? '—' }}
                            </flux:table.cell>
                            <flux:table.cell class="text-sm text-zinc-500">
                                {{ $transfert->user?->name ?? '—' }}
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-10 text-center text-zinc-400">
                                Aucun transfert enregistré.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>

    </div>
</x-layouts::app>
