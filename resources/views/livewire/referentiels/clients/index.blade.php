<?php

use App\Models\Client;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $statut = '';
    public bool $showModal = false;
    public ?int $deleteId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->showModal = true;
    }

    public function delete(): void
    {
        $client = Client::findOrFail($this->deleteId);
        $this->authorize('delete', $client);
        $client->delete();
        $this->showModal = false;
        $this->deleteId = null;
        session()->flash('success', 'Client supprimé avec succès.');
    }

    public function with(): array
    {
        return [
            'clients' => Client::query()
                ->when($this->search, fn ($q) => $q->where(function ($q) {
                    $q->where('nom', 'like', "%{$this->search}%")
                      ->orWhere('raison_sociale', 'like', "%{$this->search}%")
                      ->orWhere('code', 'like', "%{$this->search}%")
                      ->orWhere('email', 'like', "%{$this->search}%");
                }))
                ->when($this->statut === 'actif', fn ($q) => $q->where('actif', true))
                ->when($this->statut === 'inactif', fn ($q) => $q->where('actif', false))
                ->latest()
                ->paginate(20),
        ];
    }
}; ?>

<x-layouts::app title="Clients">
    <div class="space-y-4">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Clients</flux:heading>
            <flux:button icon="plus" :href="route('referentiels.clients.create')" wire:navigate>
                Nouveau client
            </flux:button>
        </div>

        {{-- Filters --}}
        <flux:card class="p-4">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                <flux:input
                    wire:model.live.debounce.300ms="search"
                    placeholder="Rechercher (nom, code, email...)"
                    icon="magnifying-glass"
                    class="sm:w-80"
                />
                <flux:select wire:model.live="statut" class="sm:w-40">
                    <option value="">Tous</option>
                    <option value="actif">Actifs</option>
                    <option value="inactif">Inactifs</option>
                </flux:select>
            </div>
        </flux:card>

        {{-- Table --}}
        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Nom / Raison sociale</flux:table.column>
                    <flux:table.column>Type</flux:table.column>
                    <flux:table.column>Téléphone</flux:table.column>
                    <flux:table.column>Email</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($clients as $client)
                        <flux:table.row>
                            <flux:table.cell>
                                <span class="font-mono text-sm font-semibold text-blue-600">{{ $client->code }}</span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <a href="{{ route('referentiels.clients.show', $client) }}" wire:navigate class="font-medium hover:underline">
                                    {{ $client->nom_complet }}
                                </a>
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$client->type === 'entreprise' ? 'blue' : 'zinc'">
                                    {{ ucfirst($client->type) }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>{{ $client->telephone ?: $client->portable ?: '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $client->email ?: '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$client->actif ? 'green' : 'red'">
                                    {{ $client->actif ? 'Actif' : 'Inactif' }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        :href="route('referentiels.clients.show', $client)" wire:navigate />
                                    <flux:button size="sm" variant="ghost" icon="pencil"
                                        :href="route('referentiels.clients.form', $client)" wire:navigate />
                                    <flux:button size="sm" variant="ghost" icon="trash" class="text-red-500"
                                        wire:click="confirmDelete({{ $client->id }})" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">
                                Aucun client trouvé.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($clients->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $clients->links() }}
                </div>
            @endif
        </flux:card>

        {{-- Delete confirmation modal --}}
        <flux:modal wire:model="showModal" name="delete-client">
            <flux:heading>Supprimer le client</flux:heading>
            <flux:text>Êtes-vous sûr de vouloir supprimer ce client ? Cette action est irréversible.</flux:text>
            <div class="flex gap-2 justify-end mt-4">
                <flux:button variant="ghost" wire:click="$set('showModal', false)">Annuler</flux:button>
                <flux:button variant="danger" wire:click="delete">Supprimer</flux:button>
            </div>
        </flux:modal>
    </div>
</x-layouts::app>
