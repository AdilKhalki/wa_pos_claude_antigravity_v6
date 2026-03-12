<?php

use App\Models\Unite;
use Livewire\Volt\Component;

new class extends Component {

    public string $search = '';

    public bool $showModal = false;
    public ?int $editId = null;
    public string $code = '';
    public string $nom = '';
    public string $symbole = '';
    public bool $actif = true;

    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $deleteNom = '';

    public function openCreate(): void
    {
        $this->reset(['editId', 'code', 'nom', 'symbole']);
        $this->actif = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $u = Unite::findOrFail($id);
        $this->editId = $u->id;
        $this->code = $u->code;
        $this->nom = $u->nom;
        $this->symbole = $u->symbole;
        $this->actif = $u->actif;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'code'    => 'required|string|max:20|unique:unites,code,' . ($this->editId ?? 'NULL'),
            'nom'     => 'required|string|max:100',
            'symbole' => 'required|string|max:10',
        ]);

        $data = [
            'code'    => strtoupper($this->code),
            'nom'     => $this->nom,
            'symbole' => $this->symbole,
            'actif'   => $this->actif,
        ];

        if ($this->editId) {
            Unite::findOrFail($this->editId)->update($data);
            session()->flash('success', 'Unité mise à jour.');
        } else {
            Unite::create($data);
            session()->flash('success', 'Unité créée.');
        }

        $this->showModal = false;
    }

    public function confirmDelete(int $id, string $nom): void
    {
        $this->deleteId = $id;
        $this->deleteNom = $nom;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        Unite::findOrFail($this->deleteId)->delete();
        session()->flash('success', "Unité \"{$this->deleteNom}\" supprimée.");
        $this->showDeleteModal = false;
    }

    public function with(): array
    {
        return [
            'unites' => Unite::when($this->search, fn ($q) => $q->where('nom', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%"))
                ->orderBy('code')
                ->get(),
        ];
    }
}; ?>

<x-layouts::app title="Unités de mesure">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Unités de mesure</flux:heading>
            <flux:button icon="plus" wire:click="openCreate" variant="primary">Nouvelle unité</flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <flux:card class="p-4">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Code, nom..." icon="magnifying-glass" class="w-60" />
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Nom</flux:table.column>
                    <flux:table.column>Symbole</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($unites as $u)
                        <flux:table.row>
                            <flux:table.cell><span class="font-mono text-sm font-semibold">{{ $u->code }}</span></flux:table.cell>
                            <flux:table.cell>{{ $u->nom }}</flux:table.cell>
                            <flux:table.cell><span class="font-mono">{{ $u->symbole }}</span></flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$u->actif ? 'green' : 'zinc'">{{ $u->actif ? 'Actif' : 'Inactif' }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-1">
                                    <flux:button size="sm" icon="pencil" wire:click="openEdit({{ $u->id }})" variant="ghost" />
                                    <flux:button size="sm" icon="trash" wire:click="confirmDelete({{ $u->id }}, '{{ addslashes($u->nom) }}')" variant="ghost" class="text-red-500" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-8 text-center text-zinc-400">Aucune unité.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>

    <flux:modal wire:model="showModal" name="unite-modal">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Modifier' : 'Nouvelle unité' }}</flux:heading>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="code" label="Code *" placeholder="KG" />
                <flux:input wire:model="symbole" label="Symbole *" placeholder="kg" />
            </div>
            <flux:input wire:model="nom" label="Nom *" placeholder="Kilogramme" />
            <flux:checkbox wire:model="actif" label="Actif" />
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="save" variant="primary">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showDeleteModal" name="delete-unite">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer l'unité</flux:heading>
            <p class="text-zinc-600 dark:text-zinc-400">Supprimer <strong>{{ $deleteNom }}</strong> ?</p>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
