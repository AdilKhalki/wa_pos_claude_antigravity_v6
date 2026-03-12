<?php

use App\Models\Caisse;
use App\Models\MouvementCaisse;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public Caisse $caisse;
    public string $typeFilter = '';

    public bool $showSaisieModal = false;
    public string $type_mouvement = 'entree';
    public string $date_mouvement = '';
    public float $montant = 0;
    public string $libelle = '';
    public string $reference = '';

    public function mount(int $id): void
    {
        $this->caisse = Caisse::findOrFail($id);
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
            'montant'         => 'required|numeric|min:0.01',
            'libelle'         => 'required|string|max:200',
            'date_mouvement'  => 'required|date',
        ]);

        $mvt = MouvementCaisse::create([
            'caisse_id'       => $this->caisse->id,
            'user_id'         => auth()->id(),
            'type'            => $this->type_mouvement,
            'date_mouvement'  => $this->date_mouvement,
            'montant'         => $this->montant,
            'libelle'         => $this->libelle,
            'reference'       => $this->reference ?: null,
            'solde_avant'     => $this->caisse->solde_actuel,
            'solde_apres'     => $this->caisse->solde_actuel + ($this->type_mouvement === 'entree' ? $this->montant : -$this->montant),
        ]);

        $delta = $this->type_mouvement === 'entree' ? $this->montant : -$this->montant;
        $this->caisse->increment('solde_actuel', $delta);
        $this->caisse->refresh();

        session()->flash('success', 'Mouvement enregistré.');
        $this->showSaisieModal = false;
    }

    public function with(): array
    {
        return [
            'mouvements' => MouvementCaisse::where('caisse_id', $this->caisse->id)
                ->when($this->typeFilter, fn ($q) => $q->where('type', $this->typeFilter))
                ->with('user')
                ->latest('date_mouvement')
                ->paginate(25),
        ];
    }
}; ?>

<x-layouts::app title="Mouvements caisse">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('tresorerie.caisses.index')" wire:navigate variant="ghost" />
                <div>
                    <flux:heading size="xl">{{ $caisse->nom }}</flux:heading>
                    <div class="font-mono text-xs text-zinc-400">{{ $caisse->code }}</div>
                </div>
            </div>
            <div class="flex gap-2">
                <flux:button wire:click="openSaisie('sortie')" variant="ghost" icon="arrow-up-circle" class="text-red-600">Décaissement</flux:button>
                <flux:button wire:click="openSaisie('entree')" variant="primary" icon="arrow-down-circle">Encaissement</flux:button>
            </div>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        {{-- Solde card --}}
        <flux:card class="p-4">
            <div class="flex items-center justify-between">
                <div>
                    <div class="text-sm text-zinc-500">Solde actuel</div>
                    <div class="text-3xl font-bold {{ $caisse->solde_actuel >= 0 ? 'text-green-700 dark:text-green-400' : 'text-red-600' }}">
                        {{ number_format($caisse->solde_actuel, 2, ',', ' ') }} €
                    </div>
                </div>
                <flux:select wire:model.live="typeFilter" class="w-36">
                    <option value="">Tous</option>
                    <option value="entree">Entrées</option>
                    <option value="sortie">Sorties</option>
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
                    <flux:table.column>Saisi par</flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse($mouvements as $mvt)
                        <flux:table.row>
                            <flux:table.cell>{{ $mvt->date_mouvement->format('d/m/Y') }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$mvt->type === 'entree' ? 'green' : 'red'">
                                    {{ $mvt->type === 'entree' ? 'Entrée' : 'Sortie' }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>{{ $mvt->libelle }}</flux:table.cell>
                            <flux:table.cell class="font-mono text-xs text-zinc-400">{{ $mvt->reference ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-right font-mono font-semibold {{ $mvt->type === 'entree' ? 'text-green-700' : 'text-red-600' }}">
                                {{ $mvt->type === 'entree' ? '+' : '-' }}{{ number_format($mvt->montant, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell class="text-right font-mono">{{ number_format($mvt->solde_apres, 2, ',', ' ') }} €</flux:table.cell>
                            <flux:table.cell class="text-zinc-500 text-sm">{{ $mvt->user?->name ?? '—' }}</flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="7" class="py-8 text-center text-zinc-400">Aucun mouvement.</flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>
            @if($mouvements->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $mouvements->links() }}</div>
            @endif
        </flux:card>
    </div>

    <flux:modal wire:model="showSaisieModal" name="saisie-mouvement">
        <div class="space-y-4">
            <flux:heading size="lg">{{ $type_mouvement === 'entree' ? 'Encaissement' : 'Décaissement' }}</flux:heading>
            <flux:input wire:model="date_mouvement" type="date" label="Date *" />
            <flux:input wire:model="libelle" label="Libellé *" placeholder="Description du mouvement" />
            <flux:input wire:model="montant" type="number" label="Montant (€) *" step="0.01" min="0.01" />
            <flux:input wire:model="reference" label="Référence" placeholder="N° pièce, reçu..." />
            <div class="flex justify-end gap-3">
                <flux:button wire:click="$set('showSaisieModal', false)" variant="ghost">Annuler</flux:button>
                <flux:button wire:click="saveMouvement" :variant="$type_mouvement === 'entree' ? 'primary' : 'danger'">Enregistrer</flux:button>
            </div>
        </div>
    </flux:modal>
</x-layouts::app>
