<?php

use App\Models\Taxe;
use Livewire\Volt\Component;

new class extends Component {

    public bool $showModal = false;
    public ?int $editId = null;
    public string $code = '';
    public string $nom = '';
    public float $taux = 20;
    public bool $est_defaut = false;
    public bool $actif = true;

    public bool $showDeleteModal = false;
    public ?int $deleteId = null;
    public string $deleteNom = '';

    public function openCreate(): void
    {
        $this->reset(['editId', 'code', 'nom']);
        $this->taux = 20;
        $this->est_defaut = false;
        $this->actif = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $t = Taxe::findOrFail($id);
        $this->editId = $t->id;
        $this->code = $t->code;
        $this->nom = $t->nom;
        $this->taux = (float) $t->taux;
        $this->est_defaut = $t->est_defaut;
        $this->actif = $t->actif;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'code' => 'required|string|max:20|unique:taxes,code,' . ($this->editId ?? 'NULL'),
            'nom'  => 'required|string|max:100',
            'taux' => 'required|numeric|min:0|max:100',
        ]);

        if ($this->est_defaut) {
            Taxe::where('id', '!=', $this->editId ?? 0)->update(['est_defaut' => false]);
        }

        $data = [
            'code'       => strtoupper($this->code),
            'nom'        => $this->nom,
            'taux'       => $this->taux,
            'est_defaut' => $this->est_defaut,
            'actif'      => $this->actif,
        ];

        if ($this->editId) {
            Taxe::findOrFail($this->editId)->update($data);
            session()->flash('success', 'Taxe mise à jour.');
        } else {
            Taxe::create($data);
            session()->flash('success', 'Taxe créée.');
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
        Taxe::findOrFail($this->deleteId)->delete();
        session()->flash('success', "Taxe \"{$this->deleteNom}\" supprimée.");
        $this->showDeleteModal = false;
    }

    public function with(): array
    {
        return [
            'taxes' => Taxe::orderBy('taux')->get(),
        ];
    }
}; ?>

<x-layouts::app title="Taxes / TVA">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Taxes / TVA</flux:heading>
            <flux:button icon="plus" wire:click="openCreate" variant="primary">Nouvelle taxe</flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Code</flux:table.column>
                    <flux:table.column>Nom</flux:table.column>
                    <flux:table.column class="text-right">Taux</flux:table.column>
                    <flux:table.column>Par défaut</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($taxes as $t)
                        <flux:table.row>
                            <flux:table.cell><span class="font-mono text-sm font-semibold">{{ $t->code }}</span></flux:table.cell>
                            <flux:table.cell>{{ $t->nom }}</flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold">{{ number_format($t->taux, 1, ',', ' ') }} %</flux:table.cell>
                            <flux:table.cell>
                                @if($t->est_defaut)
                                    <flux:badge color="blue">Défaut</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$t->actif ? 'green' : 'zinc'">{{ $t->actif ? 'Actif' : 'Inactif' }}</flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex gap-1">
                                    <flux:button size="sm" icon="pencil" wire:click="openEdit({{ $t->id }})" variant="ghost" />
                                    <flux:button size="sm" icon="trash" wire:click="confirmDelete({{ $t->id }}, '{{ addslashes($t->nom) }}')" variant="ghost" class="text-red-500" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-8 text-center text-zinc-400">Aucune taxe.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
        </flux:card>
    </div>

    <flux:modal wire:model="showModal" name="taxe-modal">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Modifier la taxe' : 'Nouvelle taxe' }}</flux:heading>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="code" label="Code *" placeholder="TVA20" />
                <flux:input wire:model="taux" type="number" label="Taux (%) *" step="0.01" min="0" max="100" />
            </div>
            <flux:input wire:model="nom" label="Nom *" placeholder="TVA normale (20%)" />
            <div class="flex gap-4">
                <flux:checkbox wire:model="est_defaut" label="Taxe par défaut" />
                <flux:checkbox wire:model="actif" label="Actif" />
            </div>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="save" variant="primary">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>

    <flux:modal wire:model="showDeleteModal" name="delete-taxe">
        <div class="space-y-4">
            <flux:heading size="lg">Supprimer la taxe</flux:heading>
            <p class="text-zinc-600 dark:text-zinc-400">Supprimer <strong>{{ $deleteNom }}</strong> ?</p>
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showDeleteModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="delete" variant="danger">Supprimer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
