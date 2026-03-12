<?php

use App\Models\AvoirClient;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';

    public function updatedSearch(): void { $this->resetPage(); }

    public function with(): array
    {
        return [
            'avoirs' => AvoirClient::with(['client', 'factureClient'])
                ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                    ->orWhereHas('client', fn ($q) => $q->where('nom', 'like', "%{$this->search}%")
                        ->orWhere('raison_sociale', 'like', "%{$this->search}%"))
                )
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->latest('date_avoir')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Avoirs clients">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Avoirs clients</flux:heading>
            <flux:button icon="plus" :href="route('ventes.avoirs.create')" wire:navigate variant="primary">
                Nouvel avoir
            </flux:button>
        </div>

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Numéro, client..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-40">
                    <option value="">Tous</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="valide">Validé</option>
                    <option value="utilise">Utilisé</option>
                    <option value="annule">Annulé</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column>Facture d'origine</flux:table.column>
                    <flux:table.column class="text-right">Montant TTC</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($avoirs as $avoir)
                        <flux:table.row>
                            <flux:table.cell>
                                <a href="{{ route('ventes.avoirs.form', $avoir->id) }}" wire:navigate class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $avoir->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $avoir->date_avoir->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell class="font-medium">{{ $avoir->client->nom_complet }}</flux:table.cell>
                            <flux:table.cell class="font-mono text-xs text-zinc-400">{{ $avoir->factureClient?->numero ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold text-red-600">
                                -{{ number_format($avoir->total_ttc, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($avoir->statut) {
                                    'brouillon'=>'zinc','valide'=>'blue','utilise'=>'green','annule'=>'red',default=>'zinc'
                                }">{{ ucfirst($avoir->statut) }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:button size="sm" icon="pencil" :href="route('ventes.avoirs.form', $avoir->id)" wire:navigate variant="ghost" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">Aucun avoir.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            @if($avoirs->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $avoirs->links() }}</div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
