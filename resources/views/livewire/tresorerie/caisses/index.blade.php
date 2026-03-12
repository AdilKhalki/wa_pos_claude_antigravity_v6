<?php

use App\Models\Caisse;
use App\Models\MouvementCaisse;
use Livewire\Volt\Component;

new class extends Component {

    public bool $showModal = false;
    public ?int $editId = null;
    public string $code = '';
    public string $nom = '';
    public string $agence_id = '';
    public float $solde_initial = 0;
    public bool $actif = true;

    public ?int $mouvementsId = null; // caisse dont on affiche les mouvements

    public function openCreate(): void
    {
        $this->reset(['editId', 'code', 'nom', 'agence_id']);
        $this->solde_initial = 0;
        $this->actif = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $c = Caisse::findOrFail($id);
        $this->editId = $c->id;
        $this->code = $c->code;
        $this->nom = $c->nom;
        $this->agence_id = (string) ($c->agence_id ?? '');
        $this->solde_initial = (float) $c->solde_initial;
        $this->actif = $c->actif;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'code' => 'required|string|max:20|unique:caisses,code,' . ($this->editId ?? 'NULL'),
            'nom'  => 'required|string|max:100',
        ]);

        $data = [
            'code'          => strtoupper($this->code),
            'nom'           => $this->nom,
            'agence_id'     => $this->agence_id ?: null,
            'solde_initial' => $this->solde_initial,
            'actif'         => $this->actif,
        ];

        if ($this->editId) {
            Caisse::findOrFail($this->editId)->update($data);
            session()->flash('success', 'Caisse mise à jour.');
        } else {
            $data['solde_actuel'] = $this->solde_initial;
            Caisse::create($data);
            session()->flash('success', 'Caisse créée.');
        }

        $this->showModal = false;
    }

    public function with(): array
    {
        return [
            'caisses' => Caisse::with('agence')->orderBy('nom')->get(),
            'agences' => \App\Models\Agence::orderBy('nom')->get(['id', 'nom']),
        ];
    }
}; ?>

<x-layouts::app title="Caisses">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Caisses</flux:heading>
            <flux:button icon="plus" wire:click="openCreate" variant="primary">Nouvelle caisse</flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($caisses as $caisse)
                <flux:card class="p-4">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <div class="font-semibold">{{ $caisse->nom }}</div>
                            <div class="font-mono text-xs text-zinc-400">{{ $caisse->code }}</div>
                            @if($caisse->agence)
                                <div class="text-xs text-zinc-500 mt-0.5">{{ $caisse->agence->nom }}</div>
                            @endif
                        </div>
                        <flux:badge :color="$caisse->actif ? 'green' : 'zinc'" size="sm">{{ $caisse->actif ? 'Active' : 'Inactive' }}</flux:badge>
                    </div>
                    <div class="border-t border-zinc-100 dark:border-zinc-800 pt-3">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-zinc-500">Solde initial</span>
                            <span class="font-mono">{{ number_format($caisse->solde_initial, 2, ',', ' ') }} €</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-500 text-sm">Solde actuel</span>
                            <span class="font-mono font-semibold text-lg {{ $caisse->solde_actuel >= 0 ? 'text-green-700' : 'text-red-600' }}">
                                {{ number_format($caisse->solde_actuel, 2, ',', ' ') }} €
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end gap-2">
                        <flux:button size="sm" icon="pencil" wire:click="openEdit({{ $caisse->id }})" variant="ghost" />
                        <flux:button size="sm" icon="list-bullet" :href="route('tresorerie.caisses.show', $caisse->id)" wire:navigate variant="ghost" title="Mouvements" />
                    </div>
                </flux:card>
            @empty
                <div class="col-span-3">
                    <flux:card class="p-8 text-center">
                        <p class="text-zinc-400">Aucune caisse configurée.</p>
                    </flux:card>
                </div>
            @endforelse
        </div>
    </div>

    <flux:modal wire:model="showModal" name="caisse-modal">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Modifier la caisse' : 'Nouvelle caisse' }}</flux:heading>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="code" label="Code *" placeholder="CAISSE-01" />
                <flux:input wire:model="solde_initial" type="number" label="Solde initial (€)" step="0.01" />
            </div>
            <flux:input wire:model="nom" label="Nom *" placeholder="Caisse principale" />
            <flux:select wire:model="agence_id" label="Agence">
                <option value="">Aucune</option>
                @foreach($agences as $ag)
                    <option value="{{ $ag->id }}">{{ $ag->nom }}</option>
                @endforeach
            </flux:select>
            <flux:checkbox wire:model="actif" label="Active" />
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="save" variant="primary">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
