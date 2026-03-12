<?php

use App\Models\Article;
use App\Models\BonReception;
use App\Models\CommandeFournisseur;
use App\Models\Depot;
use App\Models\Fournisseur;
use App\Services\DocumentNumerotationService;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $brId = null;
    public string $numero = '';
    public string $date_br = '';
    public int $fournisseur_id = 0;
    public string $depot_id = '';
    public string $commande_id = '';
    public string $statut = 'brouillon';
    public string $notes = '';

    public float $total_ht = 0;
    public float $total_tva = 0;
    public float $total_ttc = 0;

    public array $lignes = [];
    public string $articleSearch = '';
    public array $articleResults = [];
    public ?int $editingLigneIndex = null;

    public function mount(?int $id = null): void
    {
        $this->date_br = now()->toDateString();

        if ($id) {
            $br = BonReception::with('lignes')->findOrFail($id);
            $this->brId = $br->id;
            $this->numero = $br->numero;
            $this->date_br = $br->date_br->toDateString();
            $this->fournisseur_id = $br->fournisseur_id;
            $this->depot_id = (string) $br->depot_id;
            $this->commande_id = (string) ($br->commande_fournisseur_id ?? '');
            $this->statut = $br->statut;
            $this->notes = $br->notes ?? '';
            $this->total_ht = (float) $br->total_ht;
            $this->total_tva = (float) $br->total_tva;
            $this->total_ttc = (float) $br->total_ttc;

            $this->lignes = $br->lignes->map(fn ($l) => [
                'id'               => $l->id,
                'article_id'       => $l->article_id,
                'designation'      => $l->designation,
                'reference'        => $l->article?->reference ?? '',
                'quantite'         => (float) $l->quantite,
                'prix_unitaire_ht' => (float) $l->prix_unitaire_ht,
                'remise_pct'       => (float) $l->remise_pct,
                'taux_tva'         => (float) $l->taux_tva,
                'montant_ht'       => (float) ($l->prix_net_ht * $l->quantite),
                'montant_ttc'      => (float) $l->montant_ttc,
            ])->toArray();
        } else {
            $this->addLigne();
        }
    }

    public function chargerDepuisCommande(): void
    {
        if (!$this->commande_id) return;
        $cmd = CommandeFournisseur::with('lignes.article')->find($this->commande_id);
        if (!$cmd) return;

        $this->fournisseur_id = $cmd->fournisseur_id;
        $this->lignes = [];

        foreach ($cmd->lignes as $cl) {
            $resteARecevoir = $cl->quantite - $cl->quantite_recue;
            if ($resteARecevoir <= 0) continue;
            $this->lignes[] = [
                'id'               => null,
                'article_id'       => $cl->article_id,
                'designation'      => $cl->designation,
                'reference'        => $cl->article?->reference ?? '',
                'quantite'         => $resteARecevoir,
                'prix_unitaire_ht' => (float) $cl->prix_unitaire_ht,
                'remise_pct'       => (float) $cl->remise_pct,
                'taux_tva'         => (float) $cl->taux_tva,
                'montant_ht'       => 0,
                'montant_ttc'      => 0,
            ];
            $last = count($this->lignes) - 1;
            $this->calculerLigne($last);
        }

        if (empty($this->lignes)) {
            $this->addLigne();
            session()->flash('info', 'Tous les articles ont déjà été reçus.');
        }
    }

    public function addLigne(): void
    {
        $this->lignes[] = [
            'id' => null, 'article_id' => null, 'designation' => '', 'reference' => '',
            'quantite' => 1, 'prix_unitaire_ht' => 0, 'remise_pct' => 0,
            'taux_tva' => 20, 'montant_ht' => 0, 'montant_ttc' => 0,
        ];
    }

    public function removeLigne(int $index): void
    {
        array_splice($this->lignes, $index, 1);
        $this->calculerTotaux();
    }

    public function searchArticle(int $index): void
    {
        $this->editingLigneIndex = $index;
        $term = $this->articleSearch;
        if (strlen($term) < 2) { $this->articleResults = []; return; }
        $this->articleResults = Article::where('actif', true)
            ->where(fn ($q) => $q->where('reference', 'like', "%{$term}%")->orWhere('designation', 'like', "%{$term}%"))
            ->with('taxe')
            ->limit(8)->get(['id', 'reference', 'designation', 'prix_achat_ht', 'taxe_id'])->toArray();
    }

    public function selectArticle(int $articleId): void
    {
        $article = Article::with('taxe')->find($articleId);
        if (!$article || $this->editingLigneIndex === null) return;
        $i = $this->editingLigneIndex;
        $this->lignes[$i]['article_id'] = $article->id;
        $this->lignes[$i]['reference'] = $article->reference;
        $this->lignes[$i]['designation'] = $article->designation;
        $this->lignes[$i]['prix_unitaire_ht'] = (float) $article->prix_achat_ht;
        $this->lignes[$i]['taux_tva'] = $article->taxe ? (float) $article->taxe->taux : 20;
        $this->calculerLigne($i);
        $this->articleSearch = ''; $this->articleResults = []; $this->editingLigneIndex = null;
    }

    public function updatedLignes(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) $this->calculerLigne((int) $parts[0]);
    }

    private function calculerLigne(int $index): void
    {
        $l = &$this->lignes[$index];
        $prixNet = $l['prix_unitaire_ht'] * (1 - $l['remise_pct'] / 100);
        $l['montant_ht'] = round($prixNet * $l['quantite'], 4);
        $tva = round($l['montant_ht'] * $l['taux_tva'] / 100, 4);
        $l['montant_ttc'] = round($l['montant_ht'] + $tva, 4);
        $this->calculerTotaux();
    }

    private function calculerTotaux(): void
    {
        $this->total_ht = round(collect($this->lignes)->sum('montant_ht'), 2);
        $this->total_ttc = round(collect($this->lignes)->sum('montant_ttc'), 2);
        $this->total_tva = round($this->total_ttc - $this->total_ht, 2);
    }

    public function save(): void
    {
        $this->validate([
            'fournisseur_id' => 'required|exists:fournisseurs,id',
            'depot_id'       => 'required|exists:depots,id',
            'date_br'        => 'required|date',
            'lignes'         => 'required|array|min:1',
        ]);

        $numerotation = app(DocumentNumerotationService::class);

        $data = [
            'fournisseur_id'           => $this->fournisseur_id,
            'depot_id'                 => $this->depot_id,
            'commande_fournisseur_id'  => $this->commande_id ?: null,
            'user_id'                  => auth()->id(),
            'date_br'                  => $this->date_br,
            'statut'                   => $this->statut,
            'notes'                    => $this->notes,
            'total_ht'                 => $this->total_ht,
            'total_tva'                => $this->total_tva,
            'total_ttc'                => $this->total_ttc,
        ];

        if ($this->brId) {
            $br = BonReception::findOrFail($this->brId);
            $br->update($data);
            $br->lignes()->delete();
        } else {
            $data['numero'] = $numerotation->generer('bon_reception');
            $br = BonReception::create($data);
            $this->brId = $br->id;
            $this->numero = $br->numero;
        }

        foreach ($this->lignes as $ordre => $l) {
            $prixNet = $l['prix_unitaire_ht'] * (1 - $l['remise_pct'] / 100);
            $br->lignes()->create([
                'article_id'       => $l['article_id'],
                'ordre'            => $ordre,
                'designation'      => $l['designation'],
                'quantite'         => $l['quantite'],
                'prix_unitaire_ht' => $l['prix_unitaire_ht'],
                'remise_pct'       => $l['remise_pct'],
                'prix_net_ht'      => round($prixNet, 4),
                'taux_tva'         => $l['taux_tva'],
                'montant_tva'      => round($l['montant_ht'] * $l['taux_tva'] / 100, 4),
                'montant_ttc'      => $l['montant_ttc'],
            ]);
        }

        session()->flash('success', "BR {$br->numero} enregistré.");
    }

    public function valider(): void
    {
        $this->save();

        $br = BonReception::with('lignes.article')->findOrFail($this->brId);
        $stockService = app(StockService::class);

        DB::transaction(function () use ($br, $stockService) {
            foreach ($br->lignes as $ligne) {
                if (!$ligne->article_id || !$ligne->article?->gestion_stock) continue;
                $stockService->enregistrerEntree(
                    $ligne->article_id,
                    $br->depot_id,
                    $ligne->quantite,
                    (float) $ligne->prix_net_ht,
                    'entree',
                    $br->numero,
                    auth()->id()
                );

                // Update quantite_recue on commande ligne if linked
                if ($br->commande_fournisseur_id) {
                    $br->commandeFournisseur->lignes()
                        ->where('article_id', $ligne->article_id)
                        ->increment('quantite_recue', $ligne->quantite);
                }
            }

            $br->update(['statut' => 'valide', 'valide_at' => now(), 'valide_par' => auth()->id()]);

            // Update commande statut
            if ($br->commande_fournisseur_id) {
                $cmd = $br->commandeFournisseur->fresh('lignes');
                $toutRecu = $cmd->lignes->every(fn ($l) => $l->quantite_recue >= $l->quantite);
                $cmd->update(['statut' => $toutRecu ? 'recue' : 'partiellement_recue']);
            }
        });

        $this->statut = 'valide';
        session()->flash('success', "BR {$this->numero} validé — stock mis à jour.");
    }

    public function with(): array
    {
        return [
            'fournisseurs' => Fournisseur::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'depots'       => Depot::where('actif', true)->orderBy('nom')->get(['id', 'nom']),
            'commandes'    => $this->fournisseur_id
                ? CommandeFournisseur::where('fournisseur_id', $this->fournisseur_id)
                    ->whereIn('statut', ['envoyee', 'partiellement_recue'])
                    ->orderBy('date_commande', 'desc')->get(['id', 'numero'])
                : collect(),
            'isEditable' => $this->statut === 'brouillon',
            'title'      => $this->brId ? "BR {$this->numero}" : 'Nouveau bon de réception',
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('achats.bons-reception.index')" wire:navigate variant="ghost" />
                <flux:heading size="xl">{{ $title }}</flux:heading>
                @if($brId)
                    <flux:badge :color="match($statut) {
                        'brouillon'=>'zinc','valide'=>'green','facture'=>'purple','annule'=>'red',default=>'zinc'
                    }">{{ ucfirst($statut) }}</flux:badge>
                @endif
            </div>
            <div class="flex gap-2">
                @if($isEditable)
                    <flux:button wire:click="save" variant="ghost" icon="check">Enregistrer</flux:button>
                    <flux:button wire:click="valider" variant="primary" icon="check-circle">Valider & Mettre en stock</flux:button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle"><flux:callout.text>{{ session('success') }}</flux:callout.text></flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            <flux:card class="p-4 lg:col-span-2">
                <flux:heading size="sm" class="mb-3">En-tête</flux:heading>
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <flux:select wire:model.live="fournisseur_id" label="Fournisseur *" :disabled="!$isEditable">
                            <option value="">Sélectionner...</option>
                            @foreach($fournisseurs as $f)
                                <option value="{{ $f->id }}">{{ $f->nom }}</option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="date_br" type="date" label="Date BR *" :disabled="!$isEditable" />
                    <flux:select wire:model="depot_id" label="Dépôt *" :disabled="!$isEditable">
                        <option value="">Sélectionner...</option>
                        @foreach($depots as $d)
                            <option value="{{ $d->id }}">{{ $d->nom }}</option>
                        @endforeach
                    </flux:select>
                    <div class="col-span-2">
                        <div class="flex gap-2 items-end">
                            <div class="flex-1">
                                <flux:select wire:model="commande_id" label="Commande fournisseur liée" :disabled="!$isEditable">
                                    <option value="">Aucune (BR direct)</option>
                                    @foreach($commandes as $cmd)
                                        <option value="{{ $cmd->id }}">{{ $cmd->numero }}</option>
                                    @endforeach
                                </flux:select>
                            </div>
                            @if($isEditable && $commande_id)
                                <flux:button wire:click="chargerDepuisCommande" variant="ghost" size="sm">Charger les lignes</flux:button>
                            @endif
                        </div>
                    </div>
                </div>
            </flux:card>

            <flux:card class="p-4">
                <flux:heading size="sm" class="mb-3">Totaux</flux:heading>
                <div class="space-y-2 text-sm">
                    <div class="flex justify-between">
                        <span class="text-zinc-500">Total HT</span>
                        <span class="font-mono">{{ number_format($total_ht, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-zinc-500">TVA</span>
                        <span class="font-mono">{{ number_format($total_tva, 2, ',', ' ') }} €</span>
                    </div>
                    <div class="border-t pt-2 flex justify-between font-semibold text-base">
                        <span>Total TTC</span>
                        <span class="font-mono text-blue-700">{{ number_format($total_ttc, 2, ',', ' ') }} €</span>
                    </div>
                </div>
            </flux:card>
        </div>

        {{-- Lines --}}
        <flux:card class="p-4">
            <div class="flex items-center justify-between mb-3">
                <flux:heading size="sm">Articles reçus</flux:heading>
                @if($isEditable)
                    <flux:button wire:click="addLigne" size="sm" icon="plus" variant="ghost">Ajouter</flux:button>
                @endif
            </div>

            @if($isEditable && $editingLigneIndex !== null)
                <div class="mb-3 flex gap-2">
                    <flux:input wire:model.live.debounce.200ms="articleSearch"
                        wire:updated-article-search="searchArticle({{ $editingLigneIndex }})"
                        placeholder="Rechercher..." icon="magnifying-glass" class="flex-1" />
                    <flux:button wire:click="$set('editingLigneIndex', null)" variant="ghost" size="sm">Fermer</flux:button>
                </div>
                @if(!empty($articleResults))
                    <div class="mb-3 border border-zinc-200 dark:border-zinc-700 rounded-lg divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach($articleResults as $art)
                            <button wire:click="selectArticle({{ $art['id'] }})" class="w-full text-left px-4 py-2 hover:bg-zinc-50 dark:hover:bg-zinc-800 flex justify-between">
                                <div><span class="font-mono text-xs text-blue-600">{{ $art['reference'] }}</span> <span class="text-sm ml-2">{{ $art['designation'] }}</span></div>
                                <span class="text-sm font-mono text-zinc-500">{{ number_format($art['prix_achat_ht'], 2, ',', ' ') }} € HT</span>
                            </button>
                        @endforeach
                    </div>
                @endif
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700 text-zinc-500">
                            <th class="pb-2 text-left w-8">#</th>
                            <th class="pb-2 text-left">Article</th>
                            <th class="pb-2 text-right w-24">Quantité</th>
                            <th class="pb-2 text-right w-28">PU HT</th>
                            <th class="pb-2 text-right w-20">Rem%</th>
                            <th class="pb-2 text-right w-20">TVA%</th>
                            <th class="pb-2 text-right w-28">Montant HT</th>
                            @if($isEditable)<th class="pb-2 w-8"></th>@endif
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @foreach($lignes as $index => $ligne)
                            <tr>
                                <td class="py-1 pr-2 text-zinc-400">{{ $index + 1 }}</td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <div class="flex gap-1">
                                            <flux:input wire:model.live="lignes.{{ $index }}.designation" placeholder="Désignation *" class="flex-1 text-sm" />
                                            <flux:button size="sm" icon="magnifying-glass" wire:click="$set('editingLigneIndex', {{ $index }})" variant="ghost" />
                                        </div>
                                        @if($ligne['reference'])<div class="font-mono text-xs text-blue-500 mt-0.5">{{ $ligne['reference'] }}</div>@endif
                                    @else
                                        <div>{{ $ligne['designation'] }}</div>
                                        @if($ligne['reference'])<div class="font-mono text-xs text-blue-500">{{ $ligne['reference'] }}</div>@endif
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.quantite" type="number" step="0.001" min="0.001" class="w-24 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ number_format($ligne['quantite'], 3, ',', ' ') }}</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.prix_unitaire_ht" type="number" step="0.0001" min="0" class="w-28 text-right text-sm" />
                                    @else
                                        <div class="text-right font-mono">{{ number_format($ligne['prix_unitaire_ht'], 4, ',', ' ') }}</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.remise_pct" type="number" step="0.01" class="w-20 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ $ligne['remise_pct'] }}%</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.taux_tva" type="number" step="0.01" class="w-20 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ $ligne['taux_tva'] }}%</div>
                                    @endif
                                </td>
                                <td class="py-1 text-right font-mono font-medium">{{ number_format($ligne['montant_ht'], 2, ',', ' ') }} €</td>
                                @if($isEditable)
                                    <td class="py-1 pl-2">
                                        @if(count($lignes) > 1)
                                            <flux:button size="sm" icon="trash" wire:click="removeLigne({{ $index }})" variant="ghost" class="text-red-400" />
                                        @endif
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </flux:card>

        @if($isEditable)
            <div class="flex justify-end gap-3">
                <flux:button wire:click="save" variant="ghost">Enregistrer brouillon</flux:button>
                <flux:button wire:click="valider" variant="primary" icon="check-circle">Valider & Mettre en stock</flux:button>
            </div>
        @endif
    </div>
</x-layouts::app>
