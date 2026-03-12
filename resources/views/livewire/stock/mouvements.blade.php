<?php

use App\Models\Depot;
use App\Models\StockMouvement;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $depotId = '';
    public string $type = '';
    public string $dateDebut = '';
    public string $dateFin = '';

    public function updatedSearch(): void { $this->resetPage(); }

    public function with(): array
    {
        return [
            'mouvements' => StockMouvement::with(['article', 'depot', 'user'])
                ->when($this->search, fn ($q) => $q->whereHas('article', fn ($q) => $q
                    ->where('reference', 'like', "%{$this->search}%")
                    ->orWhere('designation', 'like', "%{$this->search}%")
                ))
                ->when($this->depotId, fn ($q) => $q->where('depot_id', $this->depotId))
                ->when($this->type, fn ($q) => $q->where('type', $this->type))
                ->when($this->dateDebut, fn ($q) => $q->whereDate('date_mouvement', '>=', $this->dateDebut))
                ->when($this->dateFin, fn ($q) => $q->whereDate('date_mouvement', '<=', $this->dateFin))
                ->latest('date_mouvement')
                ->paginate(30),
            'depots' => Depot::where('actif', true)->orderBy('nom')->get(),
        ];
    }
}; ?>

<x-layouts::app title="Mouvements de stock">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Mouvements de stock</flux:heading>
            <flux:button icon="rectangle-stack" :href="route('stock.index')" wire:navigate variant="ghost">
                État du stock
            </flux:button>
        </div>

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Référence, désignation..." icon="magnifying-glass" class="w-60" />
                <flux:select wire:model.live="depotId" class="w-44">
                    <option value="">Tous les dépôts</option>
                    @foreach($depots as $depot)
                        <option value="{{ $depot->id }}">{{ $depot->nom }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="type" class="w-36">
                    <option value="">Tous types</option>
                    <option value="entree">Entrée</option>
                    <option value="sortie">Sortie</option>
                    <option value="transfert">Transfert</option>
                    <option value="inventaire">Inventaire</option>
                    <option value="ajustement">Ajustement</option>
                </flux:select>
                <flux:input wire:model.live="dateDebut" type="date" label="Du" class="w-36" />
                <flux:input wire:model.live="dateFin" type="date" label="Au" class="w-36" />
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Type</flux:table.column>
                    <flux:table.column>Article</flux:table.column>
                    <flux:table.column>Dépôt</flux:table.column>
                    <flux:table.column class="text-right">Quantité</flux:table.column>
                    <flux:table.column class="text-right">Stock avant</flux:table.column>
                    <flux:table.column class="text-right">Stock après</flux:table.column>
                    <flux:table.column>Document</flux:table.column>
                    <flux:table.column>Utilisateur</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($mouvements as $mouvement)
                        <flux:table.row>
                            <flux:table.cell>{{ $mouvement->date_mouvement->format('d/m/Y H:i') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($mouvement->type) {
                                    'entree' => 'green',
                                    'sortie' => 'red',
                                    'transfert' => 'blue',
                                    'inventaire' => 'purple',
                                    'ajustement' => 'orange',
                                    default => 'zinc'
                                }">
                                    {{ ucfirst($mouvement->type) }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="font-mono text-xs text-blue-600">{{ $mouvement->article->reference }}</div>
                                <div class="text-sm">{{ $mouvement->article->designation }}</div>
                            </flux:table.cell>
                            <flux:table.cell>{{ $mouvement->depot->nom }}</flux:table.cell>
                            <flux:table.cell class="text-right font-semibold {{ $mouvement->type === 'sortie' ? 'text-red-600' : 'text-green-600' }}">
                                {{ $mouvement->type === 'sortie' ? '-' : '+' }}{{ number_format($mouvement->quantite, 3, ',', ' ') }}
                            </flux:table.cell>
                            <flux:table.cell class="text-right text-zinc-500">{{ number_format($mouvement->stock_avant, 3, ',', ' ') }}</flux:table.cell>
                            <flux:table.cell class="text-right font-medium">{{ number_format($mouvement->stock_apres, 3, ',', ' ') }}</flux:table.cell>
                            <flux:table.cell>
                                @if($mouvement->document_numero)
                                    <span class="font-mono text-xs text-zinc-500">{{ $mouvement->document_numero }}</span>
                                @else
                                    <span class="text-zinc-300">—</span>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ $mouvement->user?->name ?? '—' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-8 text-center text-zinc-400">
                                Aucun mouvement trouvé.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($mouvements->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $mouvements->links() }}
                </div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
