<?php

use App\Models\Banque;
use Livewire\Volt\Component;

new class extends Component {

    public bool $showModal = false;
    public ?int $editId = null;
    public string $code = '';
    public string $nom = '';
    public string $nom_banque = '';
    public string $iban = '';
    public string $bic = '';
    public string $agence_id = '';
    public float $solde_initial = 0;
    public bool $actif = true;

    public function openCreate(): void
    {
        $this->reset(['editId', 'code', 'nom', 'nom_banque', 'iban', 'bic', 'agence_id']);
        $this->solde_initial = 0;
        $this->actif = true;
        $this->showModal = true;
    }

    public function openEdit(int $id): void
    {
        $b = Banque::findOrFail($id);
        $this->editId = $b->id;
        $this->code = $b->code;
        $this->nom = $b->nom;
        $this->nom_banque = $b->nom_banque ?? '';
        $this->iban = $b->iban ?? '';
        $this->bic = $b->bic ?? '';
        $this->agence_id = (string) ($b->agence_id ?? '');
        $this->solde_initial = (float) $b->solde_initial;
        $this->actif = $b->actif;
        $this->showModal = true;
    }

    public function save(): void
    {
        $this->validate([
            'code' => 'required|string|max:20|unique:banques,code,' . ($this->editId ?? 'NULL'),
            'nom'  => 'required|string|max:100',
        ]);

        $data = [
            'code'          => strtoupper($this->code),
            'nom'           => $this->nom,
            'nom_banque'    => $this->nom_banque ?: null,
            'iban'          => $this->iban ?: null,
            'bic'           => $this->bic ?: null,
            'agence_id'     => $this->agence_id ?: null,
            'solde_initial' => $this->solde_initial,
            'actif'         => $this->actif,
        ];

        if ($this->editId) {
            Banque::findOrFail($this->editId)->update($data);
            session()->flash('success', 'Compte bancaire mis à jour.');
        } else {
            $data['solde_actuel'] = $this->solde_initial;
            Banque::create($data);
            session()->flash('success', 'Compte bancaire créé.');
        }

        $this->showModal = false;
    }

    public function with(): array
    {
        return [
            'banques' => Banque::with('agence')->orderBy('nom')->get(),
            'agences' => \App\Models\Agence::orderBy('nom')->get(['id', 'nom']),
        ];
    }
}; ?>

<x-layouts::app title="Comptes bancaires">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Comptes bancaires</flux:heading>
            <flux:button icon="plus" wire:click="openCreate" variant="primary">Nouveau compte</flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @forelse($banques as $banque)
                <flux:card class="p-4">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <div class="font-semibold">{{ $banque->nom }}</div>
                            @if($banque->nom_banque)
                                <div class="text-sm text-zinc-500">{{ $banque->nom_banque }}</div>
                            @endif
                            <div class="font-mono text-xs text-zinc-400">{{ $banque->code }}</div>
                        </div>
                        <flux:badge :color="$banque->actif ? 'green' : 'zinc'" size="sm">{{ $banque->actif ? 'Actif' : 'Inactif' }}</flux:badge>
                    </div>
                    @if($banque->iban)
                        <div class="font-mono text-xs text-zinc-500 mb-2 truncate">IBAN: {{ $banque->iban }}</div>
                    @endif
                    <div class="border-t border-zinc-100 dark:border-zinc-800 pt-3">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-zinc-500">Solde initial</span>
                            <span class="font-mono">{{ number_format($banque->solde_initial, 2, ',', ' ') }} €</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-zinc-500 text-sm">Solde actuel</span>
                            <span class="font-mono font-semibold text-lg {{ $banque->solde_actuel >= 0 ? 'text-green-700' : 'text-red-600' }}">
                                {{ number_format($banque->solde_actuel, 2, ',', ' ') }} €
                            </span>
                        </div>
                    </div>
                    <div class="mt-3 flex justify-end gap-2">
                        <flux:button size="sm" icon="pencil" wire:click="openEdit({{ $banque->id }})" variant="ghost" />
                        <flux:button size="sm" icon="list-bullet" :href="route('tresorerie.banques.show', $banque->id)" wire:navigate variant="ghost" title="Mouvements" />
                    </div>
                </flux:card>
            @empty
                <div class="col-span-3">
                    <flux:card class="p-8 text-center">
                        <p class="text-zinc-400">Aucun compte bancaire configuré.</p>
                    </flux:card>
                </div>
            @endforelse
        </div>
    </div>

    <flux:modal wire:model="showModal" name="banque-modal">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $editId ? 'Modifier le compte' : 'Nouveau compte bancaire' }}</flux:heading>
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="code" label="Code *" placeholder="BNP-01" />
                <flux:input wire:model="solde_initial" type="number" label="Solde initial (€)" step="0.01" />
            </div>
            <flux:input wire:model="nom" label="Libellé du compte *" placeholder="Compte courant BNP" />
            <div class="grid grid-cols-2 gap-4">
                <flux:input wire:model="nom_banque" label="Nom de la banque" placeholder="BNP Paribas" />
                <flux:input wire:model="bic" label="BIC / SWIFT" placeholder="BNPAFRPP" />
            </div>
            <flux:input wire:model="iban" label="IBAN" placeholder="FR76 1234 5678 9012 3456 7890 123" />
            <flux:select wire:model="agence_id" label="Agence">
                <option value="">Aucune</option>
                @foreach($agences as $ag)
                    <option value="{{ $ag->id }}">{{ $ag->nom }}</option>
                @endforeach
            </flux:select>
            <flux:checkbox wire:model="actif" label="Actif" />
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="save" variant="primary">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
