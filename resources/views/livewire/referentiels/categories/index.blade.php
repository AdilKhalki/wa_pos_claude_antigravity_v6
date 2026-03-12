<?php

use App\Models\Categorie;
use Livewire\Volt\Component;

new class extends Component {

    public string $search = '';

    public bool $showModal = false;
    public ?int $editId = null;
    public string $code = '';
    public string $nom = '';
    public string $parent_id = '';
    public bool $actif = true;

    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $deleteNom = '';

    public function openCreate(): void
    {
        $this->reset(['editId', 'code', 'nom', 'parent_id']);
        $this->actif = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $cat = Categorie::findOrFail($id);
        $this->editId = $cat->id;
        $this->code = $cat->code;
        $this->nom = $cat->nom;
        $this->parent_id = (string) ($cat->parent_id ?? '');
        $this->actif = $cat->actif;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'code' => 'required|string|max:20|unique:categories,code,' . ($this->editId ?? 'NULL'),
            'nom'  => 'required|string|max:100',
        ]);

        $data = [
            'code'      => strtoupper($this->code),
            'nom'       => $this->nom,
            'parent_id' => $this->parent_id ?: null,
            'actif'     => $this->actif,
        ];

        if ($this->editId) {
            Categorie::findOrFail($this->editId)->update($data);
            session()->flash('success', 'Catégorie mise à jour.');
        } else {
            Categorie::create($data);
            session()->flash('success', 'Catégorie créée.');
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
        $cat = Categorie::findOrFail($this->deleteId);
        if ($cat->children()->count() > 0) {
            session()->flash('error', 'Cette catégorie a des sous-catégories — impossible de la supprimer.');
            $this->showDeleteModal = false;
            return;
        }
        $cat->delete();
        session()->flash('success', "Catégorie \"{$this->deleteNom}\" supprimée.");
        $this->showDeleteModal = false;
    }

    public function with(): array
    {
        return [
            'categories' => Categorie::with('parent')
                ->when($this->search, fn ($q) => $q->where('nom', 'like', "%{$this->search}%")
                    ->orWhere('code', 'like', "%{$this->search}%"))
                ->orderBy('code')
                ->get(),
            'parents' => Categorie::whereNull('parent_id')->orderBy('nom')->get(['id', 'nom']),
        ];
    }
}; ?>

<x-layouts::app title="Catégories">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Catégories</flux:heading>
            <flux:button icon="plus" wire:click="openCreate" variant="primary">Nouvelle catégorie</flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif
        @if(session('error'))
            <flux:callout variant="danger" icon="x-circle"><flux:callout.text>{{ session('error') }}</flux:callout.text></flux:callout>
        @endif

        <flux:card class="p-4">
            <flux:input wire:model.live.debounce.300ms="search" placeholder="Code, nom..." icon="magnifying-glass" class="w-60" />
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Nom</flux:table.column>
                    <flux:table.column>Catégorie parente</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($categories as $cat)
                        <flux:table.row>
                            <flux:table.cell><span class="font-mono text-sm font-semibold">{{ $cat->code }}</span></flux:table.cell>
                            <flux:table.cell>
                                @if($cat->parent_id)
                                    <span class="text-zinc-400 mr-1">↳</span>
                                @endif
                                {{ $cat->nom }}
                            </flux:table.cell>
                            <flux:table.cell class="text-zinc-500">{{ $cat->parent?->nom ?? '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$cat->actif ? 'green' : 'zinc'">{{ $cat->actif ? 'Actif' : 'Inactif' }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-1">
                                    <flux:button size="sm" icon="pencil" wire:click="openEdit({{ $cat->id }})" variant="ghost" />
                                    <flux:button size="sm" icon="trash" wire:click="confirmDelete({{ $cat->id }}, '{{ addslashes($cat->nom) }}')" variant="ghost" class="text-red-500" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="5" class="py-8 text-center text-zinc-400">Aucune catégorie.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>

    <flux:modal wire:model="showModal" name="cat-modal">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Modifier la catégorie' : 'Nouvelle catégorie' }}</flux:heading>
            <flux:input wire:model="code" label="Code *" placeholder="PROD" />
            <flux:input wire:model="nom" label="Nom *" placeholder="Produits" />
            <flux:select wire:model="parent_id" label="Catégorie parente">
                <option value="">Aucune (catégorie racine)</option>
                @foreach($parents as $p)
                    <option value="{{ $p->id }}">{{ $p->nom }}</option>
                @endforeach
            </flux:select>
            <flux:checkbox wire:model="actif" label="Actif" />
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="save" variant="primary">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showDeleteModal" name="delete-cat">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer la catégorie</flux:heading>
            <p class="text-zinc-600 dark:text-zinc-400">Supprimer <strong>{{ $deleteNom }}</strong> ?</p>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
