<?php

use App\Models\Banque;
use App\Models\Caisse;
use App\Models\FactureFournisseur;
use App\Models\Fournisseur;
use App\Models\ModeReglement;
use App\Models\ReglementFournisseur;
use App\Services\DocumentNumerotationService;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $reglementId = null;
    public string $numero = '';

    public int $fournisseur_id = 0;
    public string $date_reglement = '';
    public float $montant = 0;
    public string $mode_reglement_id = '';
    public string $caisse_id = '';
    public string $banque_id = '';
    public string $reference = '';
    public string $notes = '';

    public array $affectations = []; // ['facture_id' => x, 'numero' => '...', 'restant' => x, 'montant' => 0]

    public function mount(?int $id = null): void
    {
        $this->date_reglement = now()->toDateString();

        if ($id) {
            $r = ReglementFournisseur::with('affectations.facture')->findOrFail($id);
            $this->reglementId = $r->id;
            $this->numero = $r->numero;
            $this->fournisseur_id = $r->fournisseur_id;
            $this->date_reglement = $r->date_reglement->toDateString();
            $this->montant = (float) $r->montant;
            $this->mode_reglement_id = (string) ($r->mode_reglement_id ?? '');
            $this->caisse_id = (string) ($r->caisse_id ?? '');
            $this->banque_id = (string) ($r->banque_id ?? '');
            $this->reference = $r->reference ?? '';
            $this->notes = $r->notes ?? '';
            $this->affectations = $r->affectations->map(fn ($a) => [
                'facture_id' => $a->facture_fournisseur_id,
                'numero'     => $a->facture?->numero ?? '?',
                'restant'    => (float) ($a->facture?->montant_restant ?? 0) + (float) $a->montant_affecte,
                'montant'    => (float) $a->montant_affecte,
            ])->toArray();
        }
    }

    public function updatedFournisseurId(): void
    {
        $this->chargerFacturesNonPayees();
    }

    public function chargerFacturesNonPayees(): void
    {
        if (!$this->fournisseur_id) { $this->affectations = []; return; }
        $this->affectations = FactureFournisseur::where('fournisseur_id', $this->fournisseur_id)
            ->whereIn('statut', ['validee', 'partiellement_payee'])
            ->orderBy('date_echeance')
            ->get()
            ->map(fn ($f) => [
                'facture_id' => $f->id,
                'numero'     => $f->numero,
                'restant'    => (float) $f->montant_restant,
                'montant'    => 0,
            ])->toArray();
    }

    public function repartirAutomatiquement(): void
    {
        $reste = $this->montant;
        foreach ($this->affectations as $i => $a) {
            if ($reste <= 0) { $this->affectations[$i]['montant'] = 0; continue; }
            $aAffecter = min($reste, $a['restant']);
            $this->affectations[$i]['montant'] = round($aAffecter, 2);
            $reste -= $aAffecter;
        }
    }

    public function save(): void
    {
        $this->validate([
            'fournisseur_id'    => 'required|exists:fournisseurs,id',
            'date_reglement'    => 'required|date',
            'montant'           => 'required|numeric|min:0.01',
            'mode_reglement_id' => 'required|exists:modes_reglement,id',
        ]);

        $totalAffecte = collect($this->affectations)->sum('montant');
        if ($totalAffecte > $this->montant + 0.01) {
            $this->addError('montant', 'Le total affecté dépasse le montant du règlement.');
            return;
        }

        DB::transaction(function () {
            $numerotation = app(DocumentNumerotationService::class);

            if ($this->reglementId) {
                $reglement = ReglementFournisseur::findOrFail($this->reglementId);
            } else {
                $reglement = ReglementFournisseur::create([
                    'fournisseur_id'    => $this->fournisseur_id,
                    'user_id'           => auth()->id(),
                    'mode_reglement_id' => $this->mode_reglement_id,
                    'caisse_id'         => $this->caisse_id ?: null,
                    'banque_id'         => $this->banque_id ?: null,
                    'numero'            => $numerotation->generer('reglement_fournisseur'),
                    'date_reglement'    => $this->date_reglement,
                    'montant'           => $this->montant,
                    'montant_affecte'   => 0,
                    'reference'         => $this->reference ?: null,
                    'notes'             => $this->notes ?: null,
                ]);
                $this->reglementId = $reglement->id;
                $this->numero = $reglement->numero;
            }

            $totalAffecte = 0;
            foreach ($this->affectations as $a) {
                if ($a['montant'] <= 0) continue;

                $reglement->affectations()->create([
                    'facture_fournisseur_id' => $a['facture_id'],
                    'montant_affecte'        => $a['montant'],
                    'affecte_at'             => now(),
                ]);

                $facture = FactureFournisseur::findOrFail($a['facture_id']);
                $facture->increment('montant_paye', $a['montant']);
                $facture->decrement('montant_restant', $a['montant']);
                $facture->refresh();
                $facture->update([
                    'statut' => $facture->montant_restant <= 0.01 ? 'payee' : 'partiellement_payee',
                ]);

                $totalAffecte += $a['montant'];
            }

            $reglement->update(['montant_affecte' => $totalAffecte]);
        });

        session()->flash('success', "Règlement {$this->numero} enregistré.");
    }

    public function with(): array
    {
        return [
            'fournisseurs'   => Fournisseur::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'modesReglement' => ModeReglement::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'caisses'        => Caisse::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'banques'        => Banque::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'title'          => $this->reglementId ? "Règlement {$this->numero}" : 'Nouveau règlement fournisseur',
            'isNew'          => !$this->reglementId,
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('achats.reglements.index')" wire:navigate variant="ghost" />
                <flux:heading size="xl">{{ $title }}</flux:heading>
            </div>
            @if($isNew)
                <flux:button wire:click="save" variant="primary" icon="check">Enregistrer</flux:button>
            @endif
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Règlement</flux:heading>
                <div class="space-y-3">
                    <flux:select wire:model.live="fournisseur_id" label="Fournisseur *" :disabled="!$isNew">
                        <option value="">Sélectionner...</option>
                        @foreach($fournisseurs as $f)
                            <option value="{{ $f->id }}">{{ $f->nom }}</option>
                        @endforeach
                    </flux:select>
                    <div class="grid grid-cols-2 gap-3">
                        <flux:input wire:model="date_reglement" type="date" label="Date *" :disabled="!$isNew" />
                        <flux:input wire:model="montant" type="number" label="Montant (€) *" step="0.01" min="0.01" :disabled="!$isNew" />
                    </div>
                    <flux:select wire:model="mode_reglement_id" label="Mode de règlement *" :disabled="!$isNew">
                        <option value="">Sélectionner...</option>
                        @foreach($modesReglement as $mr)
                            <option value="{{ $mr->id }}">{{ $mr->nom }}</option>
                        @endforeach
                    </flux:select>
                    <div class="grid grid-cols-2 gap-3">
                        <flux:select wire:model="caisse_id" label="Caisse" :disabled="!$isNew">
                            <option value="">Aucune</option>
                            @foreach($caisses as $c)
                                <option value="{{ $c->id }}">{{ $c->nom }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select wire:model="banque_id" label="Compte bancaire" :disabled="!$isNew">
                            <option value="">Aucun</option>
                            @foreach($banques as $b)
                                <option value="{{ $b->id }}">{{ $b->nom }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="reference" label="Référence" placeholder="N° chèque, virement..." :disabled="!$isNew" />
                    <flux:textarea wire:model="notes" label="Notes" rows="2" :disabled="!$isNew" />
                </div>
            </flux:card>

            <flux:card class="p-4">
                <div class="flex items-center justify-between mb-3">
                    <flux:heading size="sm">Affectation aux factures</flux:heading>
                    @if($isNew && $montant > 0 && !empty($affectations))
                        <flux:button wire:click="repartirAutomatiquement" size="sm" variant="ghost">Répartir auto</flux:button>
                    @endif
                </div>

                @if(empty($affectations))
                    <p class="text-sm text-zinc-400 text-center py-4">
                        {{ $fournisseur_id ? 'Aucune facture en attente.' : 'Sélectionner un fournisseur.' }}
                    </p>
                @else
                    <div class="space-y-2">
                        @php $totalAffecte = collect($affectations)->sum('montant'); @endphp
                        @foreach($affectations as $i => $aff)
                            <div class="flex items-center gap-3 p-2 rounded bg-zinc-50 dark:bg-zinc-800/50">
                                <div class="flex-1">
                                    <div class="font-mono text-sm font-semibold text-blue-600">{{ $aff['numero'] }}</div>
                                    <div class="text-xs text-zinc-500">Restant : {{ number_format($aff['restant'], 2, ',', ' ') }} €</div>
                                </div>
                                @if($isNew)
                                    <flux:input wire:model.live="affectations.{{ $i }}.montant" type="number" step="0.01" min="0" :max="$aff['restant']" class="w-32 text-right" />
                                @else
                                    <span class="font-mono font-semibold">{{ number_format($aff['montant'], 2, ',', ' ') }} €</span>
                                @endif
                            </div>
                        @endforeach

                        <div class="pt-2 border-t border-zinc-200 dark:border-zinc-700 flex justify-between font-semibold">
                            <span>Total affecté</span>
                            <span class="font-mono {{ $totalAffecte > $montant ? 'text-red-600' : 'text-green-700' }}">
                                {{ number_format($totalAffecte, 2, ',', ' ') }} € / {{ number_format($montant, 2, ',', ' ') }} €
                            </span>
                        </div>
                    </div>
                @endif
            </flux:card>
        </div>

        @if($isNew)
            <div class="flex justify-end">
                <flux:button wire:click="save" variant="primary" icon="check">Enregistrer le règlement</flux:button>
            </div>
        @endif
    </div>
</x-layouts::app>
