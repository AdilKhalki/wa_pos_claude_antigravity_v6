<?php

use App\Models\Banque;
use App\Models\MouvementBanque;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public Banque $banque;
    public string $typeFilter = '';

    public bool $showSaisieModal = false;
    public string $type_mouvement = 'credit';
    public string $date_mouvement = '';
    public float $montant = 0;
    public string $libelle = '';
    public string $reference = '';

    public function mount(int $id): void
    {
        $this->banque = Banque::findOrFail($id);
        $this->date_mouvement = now()->toDateString();
    }

    public function openSaisie(string $type): void
    {
        $this->type_mouvement = $type;
        $this->reset(['montant', 'libelle', 'reference']);
        $this->date_mouvement = now()->toDateString();
        $this->showSaisieModal = true;
    }

    public function saveMouvement(): void
    {
        $this->validate([
            'montant'        => 'required|numeric|min:0.01',
            'libelle'        => 'required|string|max:200',
            'date_mouvement' => 'required|date',
        ]);

        MouvementBanque::create([
            'banque_id'      => $this->banque->id,
            'user_id'        => auth()->id(),
            'type'           => $this->type_mouvement,
            'date_mouvement' => $this->date_mouvement,
            'montant'        => $this->montant,
            'libelle'        => $this->libelle,
            'reference'      => $this->reference ?: null,
            'solde_avant'    => $this->banque->solde_actuel,
            'solde_apres'    => $this->banque->solde_actuel + ($this->type_mouvement === 'credit' ? $this->montant : -$this->montant),
        ]);

        $delta = $this->type_mouvement === 'credit' ? $this->montant : -$this->montant;
        $this->banque->increment('solde_actuel', $delta);
        $this->banque->refresh();

        session()->flash('success', 'Mouvement enregistré.');
        $this->showSaisieModal = false;
    }

    public function with(): array
    {
        return [
            'mouvements' => MouvementBanque::where('banque_id', $this->banque->id)
                ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
                ->with('user')
                ->latest('date_mouvement')
                ->paginate(25),
        ];
    }
}; ?>

<x-layouts::app title="Mouvements bancaires">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('tresorerie.banques.index')" wire:navigate variant="ghost" />
                <div>
                    <flux:heading size="xl">{{ $banque->nom }}</flux:heading>
                    <div class="text-xs text-zinc-400">{{ $banque->nom_banque }} — {{ $banque->iban }}</div>
                </div>
            </div>
            <div class="flex gap-2">
                <flux:button wire:click="openSaisie('debit')" variant="ghost" icon="arrow-up-circle" class="text-red-600">Débit</flux:button>
                <flux:button wire:click="openSaisie('credit')" variant="primary" icon="arrow-down-circle">Crédit</flux:button>
            </div>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <flux:card class="p-4">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm text-zinc-500">Solde actuel</div>
                    <div class="text-3xl font-bold {{ $banque->solde_actuel >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-600' }}">
                        {{ number_format($banque->solde_actuel, 2, ',', ' ') }} €
                    </div>
                </div>
                <flux:select wire:model.live="typeFilter" class="w-36">
                    <option value="">Tous</option>
                    <option value="credit">Crédits</option>
                    <option value="debit">Débits</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Date</flux:table.column>
                    <flux:table.column>Type</flux:table.column>
                    <flux:table.column>Libellé</flux:table.column>
                    <flux:table.column>Référence</flux:table.column>
                    <flux:table.column class="text-right">Montant</flux:table.column>
                    <flux:table.column class="text-right">Solde après</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($mouvements as $mvt)
                        <flux:table.row>
                            <flux:table.cell>{{ $mvt->date_mouvement->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$mvt->type === 'credit' ? 'green' : 'red'">
                                    {{ $mvt->type === 'credit' ? 'Crédit' : 'Débit' }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>{{ $mvt->libelle }}</flux:table.cell>
                            <flux:table.cell class="font-mono text-xs text-zinc-400">{{ $mvt->reference ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold {{ $mvt->type === 'credit' ? 'text-green-700' : 'text-red-600' }}">
                                {{ $mvt->type === 'credit' ? '+' : '-' }}{{ number_format($mvt->montant, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-mono">{{ number_format($mvt->solde_apres, 2, ',', ' ') }} €</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="6" class="py-8 text-center text-zinc-400">Aucun mouvement.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            @if($mouvements->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $mouvements->links() }}</div>
            @endif
        </flux:card>
    </div>

    <flux:modal wire:model="showSaisieModal" name="saisie-banque">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $type_mouvement === 'credit' ? 'Crédit' : 'Débit' }}</flux:heading>
            <flux:input wire:model="date_mouvement" type="date" label="Date *" />
            <flux:input wire:model="libelle" label="Libellé *" placeholder="Description" />
            <flux:input wire:model="montant" type="number" label="Montant (€) *" step="0.01" min="0.01" />
            <flux:input wire:model="reference" label="Référence" placeholder="N° virement, chèque..." />
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showSaisieModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="saveMouvement" :variant="$type_mouvement === 'credit' ? 'primary' : 'danger'">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
