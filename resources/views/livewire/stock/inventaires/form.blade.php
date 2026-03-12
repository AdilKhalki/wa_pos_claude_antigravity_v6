<?php

use App\Models\Article;
use App\Models\Depot;
use App\Models\Inventaire;
use App\Models\InventaireLigne;
use App\Models\Stock;
use App\Services\DocumentNumerotationService;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {

    // URL / route parameter
    public ?int $inventaire = null;   // passed from route ?inventaire=ID

    // Header fields
    public string $depotId = '';
    public string $dateInventaire = '';
    public string $notes = '';

    // Lines array: each item = [article_id, reference, designation, unite, stock_theorique, stock_reel, cout_unitaire]
    public array $lignes = [];

    // Loaded inventaire model (when editing an existing one)
    public ?int $inventaireId = null;
    public string $statut = 'brouillon';
    public string $numeroDoc = '';

    // UI state
    public bool $lignesChargees = false;
    public string $errorMessage = '';
    public string $successMessage = '';
    public bool $isReadonly = false;

    public function mount(?int $inventaire = null): void
    {
        $this->inventaireId = $inventaire;
        $this->dateInventaire = now()->format('Y-m-d');

        if ($this->inventaireId) {
            $inv = Inventaire::with(['lignes.article.unite', 'depot'])->findOrFail($this->inventaireId);
            $this->depotId        = (string) $inv->depot_id;
            $this->dateInventaire = $inv->date_inventaire?->format('Y-m-d') ?? now()->format('Y-m-d');
            $this->notes          = $inv->notes ?? '';
            $this->statut         = $inv->statut;
            $this->numeroDoc      = $inv->numero;
            $this->isReadonly     = in_array($inv->statut, ['valide', 'annule']);

            $this->lignes = $inv->lignes->map(fn ($ligne) => [
                'article_id'      => $ligne->article_id,
                'reference'       => $ligne->article->reference,
                'designation'     => $ligne->article->designation,
                'unite'           => $ligne->article->unite?->symbole ?? '',
                'stock_theorique' => (float) $ligne->stock_theorique,
                'stock_reel'      => (float) $ligne->stock_reel,
                'cout_unitaire'   => (float) $ligne->cout_unitaire,
            ])->toArray();

            $this->lignesChargees = count($this->lignes) > 0;
        }
    }

    public function chargerStockActuel(): void
    {
        if (!$this->depotId) {
            $this->errorMessage = 'Veuillez sélectionner un dépôt.';
            return;
        }

        $this->errorMessage = '';

        $stocks = Stock::with(['article.unite'])
            ->where('depot_id', $this->depotId)
            ->where('quantite', '>', 0)
            ->whereHas('article', fn ($q) => $q->where('actif', true)->where('gestion_stock', true))
            ->orderBy('article_id')
            ->get();

        if ($stocks->isEmpty()) {
            $this->errorMessage = 'Aucun article avec du stock dans ce dépôt.';
            return;
        }

        $this->lignes = $stocks->map(fn ($stock) => [
            'article_id'      => $stock->article_id,
            'reference'       => $stock->article->reference,
            'designation'     => $stock->article->designation,
            'unite'           => $stock->article->unite?->symbole ?? '',
            'stock_theorique' => (float) $stock->quantite,
            'stock_reel'      => (float) $stock->quantite, // default = same as theoretical
            'cout_unitaire'   => (float) $stock->cout_moyen,
        ])->toArray();

        $this->lignesChargees = true;
    }

    public function updatedLignes(mixed $value, string $key): void
    {
        // $key format: "0.stock_reel"
        // Nothing extra needed — Livewire syncs directly.
        // We prevent negative values on the fly:
        $parts = explode('.', $key);
        if (isset($parts[0], $parts[1]) && $parts[1] === 'stock_reel') {
            $idx = (int) $parts[0];
            if (isset($this->lignes[$idx]['stock_reel']) && (float) $this->lignes[$idx]['stock_reel'] < 0) {
                $this->lignes[$idx]['stock_reel'] = 0;
            }
        }
    }

    public function removeLigne(int $index): void
    {
        array_splice($this->lignes, $index, 1);
        $this->lignes = array_values($this->lignes);
    }

    public function sauvegarder(DocumentNumerotationService $numerotation): void
    {
        if ($this->isReadonly) return;

        $this->validate([
            'depotId'        => 'required|integer|exists:depots,id',
            'dateInventaire' => 'required|date',
            'lignes'         => 'required|array|min:1',
        ], [
            'depotId.required'        => 'Veuillez sélectionner un dépôt.',
            'dateInventaire.required' => 'La date est obligatoire.',
            'lignes.min'              => 'Chargez au moins une ligne de stock avant de sauvegarder.',
        ]);

        $this->errorMessage = '';

        DB::transaction(function () use ($numerotation) {
            if (!$this->inventaireId) {
                // Create new inventaire in brouillon
                $numero = $numerotation->generer('inventaire');
                $inv = Inventaire::create([
                    'depot_id'        => $this->depotId,
                    'user_id'         => auth()->id(),
                    'numero'          => $numero,
                    'date_inventaire' => $this->dateInventaire,
                    'statut'          => 'brouillon',
                    'notes'           => $this->notes ?: null,
                ]);
                $this->inventaireId = $inv->id;
                $this->numeroDoc    = $numero;
            } else {
                $inv = Inventaire::findOrFail($this->inventaireId);
                $inv->update([
                    'depot_id'        => $this->depotId,
                    'date_inventaire' => $this->dateInventaire,
                    'notes'           => $this->notes ?: null,
                ]);
                // Delete existing lines to re-sync
                $inv->lignes()->delete();
            }

            foreach ($this->lignes as $ligne) {
                InventaireLigne::create([
                    'inventaire_id'   => $this->inventaireId,
                    'article_id'      => $ligne['article_id'],
                    'stock_theorique' => $ligne['stock_theorique'],
                    'stock_reel'      => (float) $ligne['stock_reel'],
                    'cout_unitaire'   => $ligne['cout_unitaire'],
                    'valeur_ecart'    => ((float) $ligne['stock_reel'] - (float) $ligne['stock_theorique']) * (float) $ligne['cout_unitaire'],
                ]);
            }
        });

        $this->successMessage = 'Inventaire « ' . $this->numeroDoc . ' » sauvegardé en brouillon.';
        $this->statut = 'brouillon';
        $this->isReadonly = false;
    }

    public function valider(DocumentNumerotationService $numerotation, StockService $stockService): void
    {
        if ($this->isReadonly) return;

        $this->validate([
            'depotId'        => 'required|integer|exists:depots,id',
            'dateInventaire' => 'required|date',
            'lignes'         => 'required|array|min:1',
        ], [
            'depotId.required'        => 'Veuillez sélectionner un dépôt.',
            'dateInventaire.required' => 'La date est obligatoire.',
            'lignes.min'              => 'Aucune ligne à valider.',
        ]);

        $this->errorMessage = '';

        try {
            DB::transaction(function () use ($numerotation, $stockService) {
                // Create or update the header
                if (!$this->inventaireId) {
                    $numero = $numerotation->generer('inventaire');
                    $inv = Inventaire::create([
                        'depot_id'        => $this->depotId,
                        'user_id'         => auth()->id(),
                        'numero'          => $numero,
                        'date_inventaire' => $this->dateInventaire,
                        'statut'          => 'brouillon',
                        'notes'           => $this->notes ?: null,
                    ]);
                    $this->inventaireId = $inv->id;
                    $this->numeroDoc    = $numero;
                } else {
                    $inv = Inventaire::findOrFail($this->inventaireId);
                    $inv->update([
                        'depot_id'        => $this->depotId,
                        'date_inventaire' => $this->dateInventaire,
                        'notes'           => $this->notes ?: null,
                    ]);
                    $inv->lignes()->delete();
                }

                foreach ($this->lignes as $ligne) {
                    $stockReel      = (float) $ligne['stock_reel'];
                    $stockTheorique = (float) $ligne['stock_theorique'];
                    $coutUnitaire   = (float) $ligne['cout_unitaire'];
                    $ecart          = $stockReel - $stockTheorique;

                    // Save inventory line
                    InventaireLigne::create([
                        'inventaire_id'   => $this->inventaireId,
                        'article_id'      => $ligne['article_id'],
                        'stock_theorique' => $stockTheorique,
                        'stock_reel'      => $stockReel,
                        'cout_unitaire'   => $coutUnitaire,
                        'valeur_ecart'    => $ecart * $coutUnitaire,
                    ]);

                    // Apply stock adjustment if there is a difference
                    if (abs($ecart) > 0.00001) {
                        $stockService->ajustement(
                            articleId:       $ligne['article_id'],
                            depotId:         (int) $this->depotId,
                            nouvelleQuantite: $stockReel,
                            coutUnitaire:    $coutUnitaire,
                            documentType:    'inventaire',
                            documentId:      $this->inventaireId,
                            documentNumero:  $this->numeroDoc,
                            motif:           'Inventaire ' . $this->numeroDoc,
                        );
                    }
                }

                // Mark inventaire as validated
                $inv->update([
                    'statut'     => 'valide',
                    'valide_at'  => now(),
                ]);
            });

            $this->statut     = 'valide';
            $this->isReadonly = true;
            $this->successMessage = 'Inventaire « ' . $this->numeroDoc . ' » validé avec succès. Les stocks ont été mis à jour.';

        } catch (\Throwable $e) {
            $this->errorMessage = 'Erreur lors de la validation : ' . $e->getMessage();
        }
    }

    public function annuler(): void
    {
        if (!$this->inventaireId || $this->statut !== 'brouillon') return;

        Inventaire::where('id', $this->inventaireId)->update(['statut' => 'annule']);
        $this->statut     = 'annule';
        $this->isReadonly = true;
        $this->successMessage = 'Inventaire annulé.';
    }

    public function with(): array
    {
        return [
            'depots' => Depot::where('actif', true)->orderBy('nom')->get(),
        ];
    }

    // Computed: total ecart value across all lines
    public function getTotalEcartValeurProperty(): float
    {
        return array_reduce($this->lignes, function (float $carry, array $ligne) {
            $ecart = (float) $ligne['stock_reel'] - (float) $ligne['stock_theorique'];
            return $carry + ($ecart * (float) $ligne['cout_unitaire']);
        }, 0.0);
    }

    public function getNbEcartsProperty(): int
    {
        return count(array_filter($this->lignes, fn ($l) =>
            abs((float) $l['stock_reel'] - (float) $l['stock_theorique']) > 0.00001
        ));
    }
}; ?>

<x-layouts::app :title="$inventaireId ? 'Inventaire ' . $numeroDoc : 'Nouvel inventaire'">
    <div class="space-y-5">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('stock.inventaires.index')" wire:navigate variant="ghost" size="sm" />
                <div>
                    <flux:heading size="xl">
                        @if($inventaireId)
                            Inventaire {{ $numeroDoc }}
                        @else
                            Nouvel inventaire
                        @endif
                    </flux:heading>
                    @if($inventaireId)
                        <flux:badge :color="match($statut) {
                            'brouillon' => 'yellow',
                            'valide'    => 'green',
                            'annule'    => 'red',
                            default     => 'zinc'
                        }" class="mt-1">
                            {{ match($statut) {
                                'brouillon' => 'Brouillon',
                                'valide'    => 'Validé',
                                'annule'    => 'Annulé',
                                default     => ucfirst($statut)
                            } }}
                        </flux:badge>
                    @endif
                </div>
            </div>
        </div>

        {{-- Alerts --}}
        @if($successMessage)
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.text>{{ $successMessage }}</flux:callout.text>
            </flux:callout>
        @endif
        @if($errorMessage)
            <flux:callout variant="danger" icon="exclamation-triangle">
                <flux:callout.text>{{ $errorMessage }}</flux:callout.text>
            </flux:callout>
        @endif

        {{-- Header form --}}
        <flux:card class="p-6">
            <flux:heading size="lg" class="mb-4">Informations générales</flux:heading>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div>
                    <flux:label for="depotId">Dépôt <span class="text-red-500">*</span></flux:label>
                    <flux:select
                        wire:model.live="depotId"
                        id="depotId"
                        class="mt-1 w-full"
                        :disabled="$isReadonly || $lignesChargees"
                    >
                        <option value="">— Sélectionner le dépôt —</option>
                        @foreach($depots as $depot)
                            <option value="{{ $depot->id }}">{{ $depot->nom }}</option>
                        @endforeach
                    </flux:select>
                    @error('depotId')
                        <flux:text size="sm" class="mt-1 text-red-500">{{ $message }}</flux:text>
                    @enderror
                    @if($lignesChargees && !$isReadonly)
                        <flux:text size="sm" class="mt-1 text-amber-500">
                            Le dépôt ne peut plus être modifié une fois les lignes chargées.
                        </flux:text>
                    @endif
                </div>

                <div>
                    <flux:label for="dateInventaire">Date d'inventaire <span class="text-red-500">*</span></flux:label>
                    <flux:input
                        wire:model="dateInventaire"
                        id="dateInventaire"
                        type="date"
                        class="mt-1 w-full"
                        :disabled="$isReadonly"
                    />
                    @error('dateInventaire')
                        <flux:text size="sm" class="mt-1 text-red-500">{{ $message }}</flux:text>
                    @enderror
                </div>

                <div>
                    <flux:label for="notes">Notes</flux:label>
                    <flux:input
                        wire:model="notes"
                        id="notes"
                        class="mt-1 w-full"
                        placeholder="Commentaire (optionnel)..."
                        :disabled="$isReadonly"
                    />
                </div>
            </div>

            @if(!$isReadonly)
                <div class="mt-4 flex items-center gap-3">
                    <flux:button
                        wire:click="chargerStockActuel"
                        icon="arrow-down-tray"
                        variant="filled"
                        :disabled="!$depotId"
                    >
                        @if($lignesChargees)
                            Recharger le stock actuel
                        @else
                            Charger le stock actuel
                        @endif
                    </flux:button>
                    @if(!$depotId)
                        <flux:text size="sm" class="text-zinc-400">Sélectionnez un dépôt pour charger le stock.</flux:text>
                    @endif
                    @if($lignesChargees)
                        <flux:text size="sm" class="text-amber-600">
                            Attention : recharger écrasera les quantités réelles saisies.
                        </flux:text>
                    @endif
                </div>
            @endif
        </flux:card>

        {{-- Summary KPIs (shown when lines are loaded) --}}
        @if($lignesChargees && count($lignes) > 0)
            @php
                $totalEcartValeur = $this->getTotalEcartValeurProperty();
                $nbEcarts = $this->getNbEcartsProperty();
            @endphp
            <div class="grid grid-cols-3 gap-4">
                <flux:card class="p-4">
                    <flux:text size="sm" class="text-zinc-500">Nombre d'articles</flux:text>
                    <div class="mt-1 text-2xl font-bold text-zinc-800 dark:text-zinc-100">{{ count($lignes) }}</div>
                </flux:card>
                <flux:card class="p-4">
                    <flux:text size="sm" class="text-zinc-500">Articles avec écart</flux:text>
                    <div class="mt-1 text-2xl font-bold {{ $nbEcarts > 0 ? 'text-amber-600' : 'text-green-600' }}">
                        {{ $nbEcarts }}
                    </div>
                </flux:card>
                <flux:card class="p-4">
                    <flux:text size="sm" class="text-zinc-500">Écart total en valeur</flux:text>
                    <div class="mt-1 text-2xl font-bold {{ $totalEcartValeur > 0 ? 'text-green-600' : ($totalEcartValeur < 0 ? 'text-red-600' : 'text-zinc-800') }}">
                        {{ ($totalEcartValeur >= 0 ? '+' : '') }}{{ number_format($totalEcartValeur, 2, ',', ' ') }} €
                    </div>
                </flux:card>
            </div>
        @endif

        {{-- Lines table --}}
        @if($lignesChargees && count($lignes) > 0)
            <flux:card>
                <div class="flex items-center justify-between border-b border-zinc-200 p-4 dark:border-zinc-700">
                    <flux:heading size="lg">Lignes d'inventaire</flux:heading>
                    <flux:badge color="zinc">{{ count($lignes) }} articles</flux:badge>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-800/50">
                                <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-400">Référence</th>
                                <th class="px-4 py-3 text-left font-medium text-zinc-600 dark:text-zinc-400">Désignation</th>
                                <th class="px-4 py-3 text-right font-medium text-zinc-600 dark:text-zinc-400">Stock théorique</th>
                                <th class="px-4 py-3 text-right font-medium text-zinc-600 dark:text-zinc-400">Stock réel</th>
                                <th class="px-4 py-3 text-right font-medium text-zinc-600 dark:text-zinc-400">Écart</th>
                                <th class="px-4 py-3 text-right font-medium text-zinc-600 dark:text-zinc-400">CMUP</th>
                                <th class="px-4 py-3 text-right font-medium text-zinc-600 dark:text-zinc-400">Écart valeur</th>
                                @if(!$isReadonly)
                                    <th class="px-4 py-3 text-center font-medium text-zinc-600 dark:text-zinc-400">Action</th>
                                @endif
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-zinc-100 dark:divide-zinc-700">
                            @foreach($lignes as $i => $ligne)
                                @php
                                    $ecart = (float) $ligne['stock_reel'] - (float) $ligne['stock_theorique'];
                                    $ecartValeur = $ecart * (float) $ligne['cout_unitaire'];
                                    $hasEcart = abs($ecart) > 0.00001;
                                @endphp
                                <tr class="{{ $hasEcart ? ($ecart < 0 ? 'bg-red-50 dark:bg-red-900/10' : 'bg-green-50 dark:bg-green-900/10') : '' }}">
                                    <td class="px-4 py-2.5">
                                        <span class="font-mono text-xs font-semibold text-blue-600">{{ $ligne['reference'] }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-zinc-700 dark:text-zinc-300">
                                        {{ $ligne['designation'] }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-medium text-zinc-700 dark:text-zinc-300">
                                        {{ number_format($ligne['stock_theorique'], 3, ',', ' ') }}
                                        <span class="text-xs text-zinc-400">{{ $ligne['unite'] }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right">
                                        @if($isReadonly)
                                            <span class="font-medium">{{ number_format($ligne['stock_reel'], 3, ',', ' ') }}</span>
                                            <span class="text-xs text-zinc-400">{{ $ligne['unite'] }}</span>
                                        @else
                                            <div class="flex items-center justify-end gap-1">
                                                <input
                                                    type="number"
                                                    wire:model.live.debounce.400ms="lignes.{{ $i }}.stock_reel"
                                                    step="0.001"
                                                    min="0"
                                                    class="w-28 rounded-md border border-zinc-300 px-2 py-1 text-right text-sm focus:border-blue-500 focus:outline-none focus:ring-1 focus:ring-blue-500 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-100"
                                                />
                                                <span class="text-xs text-zinc-400">{{ $ligne['unite'] }}</span>
                                            </div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-semibold">
                                        @if($hasEcart)
                                            <span class="{{ $ecart > 0 ? 'text-green-600' : 'text-red-600' }}">
                                                {{ $ecart > 0 ? '+' : '' }}{{ number_format($ecart, 3, ',', ' ') }}
                                            </span>
                                        @else
                                            <span class="text-zinc-300">—</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2.5 text-right text-zinc-500">
                                        {{ number_format($ligne['cout_unitaire'], 4, ',', ' ') }} €
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-medium">
                                        @if($hasEcart)
                                            <span class="{{ $ecartValeur > 0 ? 'text-green-600' : 'text-red-600' }}">
                                                {{ $ecartValeur > 0 ? '+' : '' }}{{ number_format($ecartValeur, 2, ',', ' ') }} €
                                            </span>
                                        @else
                                            <span class="text-zinc-300">—</span>
                                        @endif
                                    </td>
                                    @if(!$isReadonly)
                                        <td class="px-4 py-2.5 text-center">
                                            <button
                                                type="button"
                                                wire:click="removeLigne({{ $i }})"
                                                class="rounded p-1 text-zinc-400 transition hover:bg-red-50 hover:text-red-600 dark:hover:bg-red-900/20"
                                                title="Supprimer la ligne"
                                            >
                                                <flux:icon name="x-mark" class="size-4" />
                                            </button>
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </flux:card>
        @elseif(!$lignesChargees)
            <flux:card class="p-10 text-center">
                <flux:icon name="clipboard-document-list" class="mx-auto mb-3 size-12 text-zinc-300" />
                <flux:heading size="lg" class="text-zinc-400">Aucune ligne chargée</flux:heading>
                <flux:text class="mt-1 text-zinc-400">
                    Sélectionnez un dépôt et cliquez sur « Charger le stock actuel » pour commencer.
                </flux:text>
            </flux:card>
        @endif

        {{-- Action buttons --}}
        @if(!$isReadonly)
            <flux:card class="p-4">
                <div class="flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <flux:button
                            :href="route('stock.inventaires.index')"
                            wire:navigate
                            variant="ghost"
                            icon="arrow-left"
                        >
                            Retour à la liste
                        </flux:button>
                        @if($inventaireId && $statut === 'brouillon')
                            <flux:button
                                wire:click="annuler"
                                wire:confirm="Êtes-vous sûr de vouloir annuler cet inventaire ? Cette action est irréversible."
                                variant="danger"
                                icon="x-circle"
                            >
                                Annuler l'inventaire
                            </flux:button>
                        @endif
                    </div>

                    <div class="flex items-center gap-3">
                        @if($lignesChargees && count($lignes) > 0)
                            <flux:button
                                wire:click="sauvegarder"
                                variant="ghost"
                                icon="document-check"
                            >
                                Enregistrer brouillon
                            </flux:button>
                            <flux:button
                                wire:click="valider"
                                wire:confirm="Valider cet inventaire va mettre à jour les quantités en stock pour tous les articles avec un écart. Confirmer ?"
                                variant="primary"
                                icon="check"
                            >
                                Valider l'inventaire
                            </flux:button>
                        @endif
                    </div>
                </div>
            </flux:card>
        @else
            <flux:card class="p-4">
                <div class="flex items-center justify-between">
                    <flux:button
                        :href="route('stock.inventaires.index')"
                        wire:navigate
                        variant="ghost"
                        icon="arrow-left"
                    >
                        Retour à la liste
                    </flux:button>
                    @if($statut === 'valide')
                        <flux:callout variant="success" icon="check-circle" class="py-2">
                            <flux:callout.text>Inventaire validé le {{ now()->format('d/m/Y') }} — stocks mis à jour.</flux:callout.text>
                        </flux:callout>
                    @endif
                </div>
            </flux:card>
        @endif

    </div>
</x-layouts::app>
