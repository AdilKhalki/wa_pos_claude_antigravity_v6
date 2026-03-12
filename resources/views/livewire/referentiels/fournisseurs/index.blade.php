<?php

use App\Models\Fournisseur;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';

    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $deleteNom = '';

    public function updatedSearch(): void { $this->resetPage(); }

    public function confirmDelete(int $id, string $nom): void
    {
        $this->deleteId = $id;
        $this->deleteNom = $nom;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        Fournisseur::findOrFail($this->deleteId)->delete();
        session()->flash('success', "Fournisseur \"{$this->deleteNom}\" supprimé.");
        $this->showDeleteModal = false;
    }

    public function with(): array
    {
        return [
            'fournisseurs' => Fournisseur::when($this->search, fn ($q) => $q
                    ->where('code', 'like', "%{$this->search}%")
                    ->orWhere('nom', 'like', "%{$this->search}%")
                    ->orWhere('email', 'like', "%{$this->search}%")
                )
                ->when($this->statut === 'actif', fn ($q) => $q->where('actif', true))
                ->when($this->statut === 'inactif', fn ($q) => $q->where('actif', false))
                ->orderBy('nom')
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Fournisseurs">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Fournisseurs</flux:heading>
            <flux:button icon="plus" :href="route('referentiels.fournisseurs.create')" wire:navigate variant="primary">
                Nouveau fournisseur
            </flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Code, nom, email..." icon="magnifying-glass" class="w-64" />
                <flux:select wire:model.live="statut" class="w-36">
                    <option value="">Tous</option>
                    <option value="actif">Actifs</option>
                    <option value="inactif">Inactifs</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Nom</flux:table.column>
                    <flux:table.column>Contact</flux:table.column>
                    <flux:table.column>Téléphone</flux:table.column>
                    <flux:table.column>Email</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($fournisseurs as $f)
                        <flux:table.row>
                            <flux:table.cell>
                                <a href="{{ route('referentiels.fournisseurs.show', $f->id) }}" wire:navigate class="font-mono text-sm font-semibold text-blue-600 hover:text-blue-800">
                                    {{ $f->code }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell class="font-medium">{{ $f->nom }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $f->contact_nom ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $f->telephone ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $f->email ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$f->actif ? 'green' : 'zinc'">{{ $f->actif ? 'Actif' : 'Inactif' }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-1">
                                    <flux:button size="sm" icon="eye" :href="route('referentiels.fournisseurs.show', $f->id)" wire:navigate variant="ghost" />
                                    <flux:button size="sm" icon="pencil" :href="route('referentiels.fournisseurs.form', $f->id)" wire:navigate variant="ghost" />
                                    <flux:button size="sm" icon="trash" wire:click="confirmDelete({{ $f->id }}, '{{ addslashes($f->nom) }}')" variant="ghost" class="text-red-500" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">Aucun fournisseur.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($fournisseurs->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $fournisseurs->links() }}
                </div>
            @endif
        </flux:card>
    </div>

    <flux:modal wire:model="showDeleteModal" name="delete-fournisseur">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer le fournisseur</flux:heading>
            <p class="text-zinc-600 dark:text-zinc-400">Supprimer <strong>{{ $deleteNom }}</strong> ? Cette action est irréversible.</p>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
