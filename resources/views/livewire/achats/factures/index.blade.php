<?php

use App\Models\FactureFournisseur;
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
            'factures' => FactureFournisseur::with(['fournisseur', 'user'])
                ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                    ->orWhere('numero_fournisseur', 'like', "%{$this->search}%")
                    ->orWhereHas('fournisseur', fn ($q) => $q->where('nom', 'like', "%{$this->search}%"))
                )
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->latest('date_facture')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Factures fournisseurs">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Factures fournisseurs</flux:heading>
            <flux:button icon="plus" :href="route('achats.factures.create')" wire:navigate variant="primary">
                Nouvelle facture
            </flux:button>
        </div>

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Numéro, fournisseur..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-48">
                    <option value="">Tous les statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="validee">Validée</option>
                    <option value="partiellement_payee">Partiellement payée</option>
                    <option value="payee">Payée</option>
                    <option value="annulee">Annulée</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>N° Fournisseur</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Échéance</flux:table.column>
                    <flux:table.column>Fournisseur</flux:table.column>
                    <flux:table.column class="text-right">Total TTC</flux:table.column>
                    <flux:table.column class="text-right">Restant</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($factures as $f)
                        @php
                            $enRetard = $f->date_echeance && $f->date_echeance->isPast()
                                && in_array($f->statut, ['validee', 'partiellement_payee']);
                        @endphp
                        <flux:table.row class="{{ $enRetard ? 'bg-red-50 dark:bg-red-950/20' : '' }}">
                            <flux:table.cell>
                                <a href="{{ route('achats.factures.form', $f->id) }}" wire:navigate class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $f->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell class="font-mono text-xs text-zinc-400">{{ $f->numero_fournisseur ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $f->date_facture->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="{{ $enRetard ? 'text-red-600 font-semibold' : '' }}">
                                    {{ $f->date_echeance?->format('d/m/Y') ?? '—' }}
                                </span>
                            </flux:table.cell>
                            <flux:table.cell class="font-medium">{{ $f->fournisseur->nom }}</flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold">{{ number_format($f->total_ttc, 2, ',', ' ') }} €</flux:table.cell>
                            <flux:table.cell class="text-right font-mono {{ $f->montant_restant > 0 ? 'text-red-600' : 'text-green-600' }}">
                                {{ number_format($f->montant_restant, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($f->statut) {
                                    'brouillon'         => 'zinc',
                                    'validee'           => 'blue',
                                    'partiellement_payee' => 'orange',
                                    'payee'             => 'green',
                                    'annulee'           => 'red',
                                    default             => 'zinc'
                                }">{{ ucfirst(str_replace('_', ' ', $f->statut)) }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:button size="sm" icon="pencil" :href="route('achats.factures.form', $f->id)" wire:navigate variant="ghost" />
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="9" class="py-8 text-center text-zinc-400">Aucune facture fournisseur.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            @if($factures->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $factures->links() }}</div>
            @endif
        </flux:card>
    </div>
</x-layouts::app>
