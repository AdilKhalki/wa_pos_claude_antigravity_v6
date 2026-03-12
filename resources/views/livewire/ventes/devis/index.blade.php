<?php

use App\Models\Devis;
use App\Services\DocumentNumerotationService;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';

    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $deleteNumero = '';

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedStatut(): void { $this->resetPage(); }

    public function confirmDelete(int $id, string $numero): void
    {
        $this->deleteId = $id;
        $this->deleteNumero = $numero;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        $devis = Devis::findOrFail($this->deleteId);

        if (!in_array($devis->statut, ['brouillon', 'refuse', 'expire'])) {
            session()->flash('error', 'Seuls les devis en brouillon, refusés ou expirés peuvent être supprimés.');
            $this->showDeleteModal = false;
            return;
        }

        $devis->delete();
        session()->flash('success', "Devis {$this->deleteNumero} supprimé.");
        $this->showDeleteModal = false;
        $this->deleteId = null;
    }

    public function dupliquer(int $id): void
    {
        $original = Devis::with('lignes')->findOrFail($id);
        $numerotation = app(DocumentNumerotationService::class);

        $nouveau = $original->replicate(['numero', 'statut', 'date_devis', 'date_validite', 'envoye_at', 'accepte_at', 'refuse_at']);
        $nouveau->numero = $numerotation->generer('devis');
        $nouveau->statut = 'brouillon';
        $nouveau->date_devis = now()->toDateString();
        $nouveau->date_validite = now()->addDays(30)->toDateString();
        $nouveau->user_id = auth()->id();
        $nouveau->save();

        foreach ($original->lignes as $ligne) {
            $nouvelleLigne = $ligne->replicate(['devis_id']);
            $nouvelleLigne->devis_id = $nouveau->id;
            $nouvelleLigne->save();
        }

        session()->flash('success', "Devis dupliqué : {$nouveau->numero}");
        $this->redirectRoute('ventes.devis.form', $nouveau->id, navigate: true);
    }

    public function with(): array
    {
        return [
            'devisList' => Devis::with(['client', 'user'])
                ->when($this->search, fn ($q) => $q->where('numero', 'like', "%{$this->search}%")
                    ->orWhereHas('client', fn ($q) => $q->where('nom', 'like', "%{$this->search}%")
                        ->orWhere('prenom', 'like', "%{$this->search}%")
                        ->orWhere('raison_sociale', 'like', "%{$this->search}%")
                    )
                )
                ->when($this->statut, fn ($q) => $q->where('statut', $this->statut))
                ->latest('date_devis')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Devis">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Devis</flux:heading>
            <flux:button icon="plus" :href="route('ventes.devis.create')" wire:navigate variant="primary">
                Nouveau devis
            </flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.text>{{ session('success') }}</flux:callout.text>
            </flux:callout>
        @endif
        @if(session('error'))
            <flux:callout variant="danger" icon="x-circle">
                <flux:callout.text>{{ session('error') }}</flux:callout.text>
            </flux:callout>
        @endif

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Numéro, client..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-44">
                    <option value="">Tous les statuts</option>
                    <option value="brouillon">Brouillon</option>
                    <option value="envoye">Envoyé</option>
                    <option value="accepte">Accepté</option>
                    <option value="refuse">Refusé</option>
                    <option value="expire">Expiré</option>
                    <option value="transforme">Transformé</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Numéro</flux:table.column>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Validité</flux:table.column>
                    <flux:table.column>Client</flux:table.column>
                    <flux:table.column class="text-right">Total TTC</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column>Commercial</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($devisList as $devis)
                        @php
                            $expire = $devis->date_validite && $devis->date_validite->isPast() && in_array($devis->statut, ['brouillon', 'envoye']);
                        @endphp
                        <flux:table.row class="{{ $expire ? 'bg-orange-50 dark:bg-orange-950/20' : '' }}">
                            <flux:table.cell>
                                <a href="{{ route('ventes.devis.form', $devis->id) }}" wire:navigate class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $devis->numero }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>{{ $devis->date_devis->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <span class="{{ $expire ? 'text-orange-600 font-semibold' : '' }}">
                                    {{ $devis->date_validite ? $devis->date_validite->format('d/m/Y') : '—' }}
                                    @if($expire)
                                        <flux:badge color="orange" size="sm">Expiré</flux:badge>
                                    @endif
                                </span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="font-medium">{{ $devis->client->nom_complet }}</div>
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-semibold">
                                {{ number_format($devis->total_ttc, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="match($devis->statut) {
                                    'brouillon'  => 'zinc',
                                    'envoye'     => 'blue',
                                    'accepte'    => 'green',
                                    'refuse'     => 'red',
                                    'expire'     => 'orange',
                                    'transforme' => 'purple',
                                    default      => 'zinc'
                                }">
                                    {{ ucfirst($devis->statut) }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $devis->user?->name ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-1">
                                    <flux:button size="sm" icon="pencil" :href="route('ventes.devis.form', $devis->id)" wire:navigate variant="ghost" />
                                    <flux:button size="sm" icon="document-duplicate" wire:click="dupliquer({{ $devis->id }})" variant="ghost" title="Dupliquer" />
                                    <flux:button size="sm" icon="arrow-down-tray" :href="route('ventes.devis.pdf', $devis->id)" target="_blank" variant="ghost" title="PDF" />
                                    @if(in_array($devis->statut, ['brouillon', 'refuse', 'expire']))
                                        <flux:button size="sm" icon="trash" wire:click="confirmDelete({{ $devis->id }}, '{{ $devis->numero }}')" variant="ghost" class="text-red-500 hover:text-red-700" />
                                    @endif
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-8 text-center text-zinc-400">
                                Aucun devis trouvé.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($devisList->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $devisList->links() }}
                </div>
            @endif
        </flux:card>
    </div>

    {{-- Delete confirmation modal --}}
    <flux:modal wire:model="showDeleteModal" name="delete-devis">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer le devis</flux:heading>
            <p class="text-zinc-600 dark:text-zinc-400">
                Êtes-vous sûr de vouloir supprimer le devis <strong>{{ $deleteNumero }}</strong> ? Cette action est irréversible.
            </p>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
