<?php

use App\Models\Article;
use App\Models\Client;
use App\Models\Devis;
use App\Models\DevisLigne;
use App\Services\DocumentNumerotationService;
use Livewire\Volt\Component;

new class extends Component {

    public ?int $devisId = null;
    public string $numero = '';
    public string $date_devis = '';
    public string $date_validite = '';
    public int $client_id = 0;
    public string $statut = 'brouillon';
    public string $notes = '';
    public string $conditions = '';
    public float $remise_globale_pct = 0;

    public float $total_ht = 0;
    public float $total_tva = 0;
    public float $total_ttc = 0;

    public array $lignes = [];
    public string $articleSearch = '';
    public array $articleResults = [];
    public ?int $editingLigneIndex = null;

    public function mount(?int $id = null): void
    {
        $this->date_devis = now()->toDateString();
        $this->date_validite = now()->addDays(30)->toDateString();

        if ($id) {
            $devis = Devis::with('lignes')->findOrFail($id);
            $this->devisId = $devis->id;
            $this->numero = $devis->numero;
            $this->date_devis = $devis->date_devis->toDateString();
            $this->date_validite = $devis->date_validite?->toDateString() ?? '';
            $this->client_id = $devis->client_id;
            $this->statut = $devis->statut;
            $this->notes = $devis->notes ?? '';
            $this->conditions = $devis->conditions ?? '';
            $this->remise_globale_pct = (float) $devis->remise_globale_pct;
            $this->total_ht = (float) $devis->total_ht;
            $this->total_tva = (float) $devis->total_tva;
            $this->total_ttc = (float) $devis->total_ttc;

            $this->lignes = $devis->lignes->map(fn ($l) => [
                'id'              => $l->id,
                'article_id'      => $l->article_id,
                'designation'     => $l->designation,
                'reference'       => $l->article?->reference ?? '',
                'quantite'        => (float) $l->quantite,
                'prix_unitaire_ht' => (float) $l->prix_unitaire_ht,
                'remise_pct'      => (float) $l->remise_pct,
                'taux_tva'        => (float) $l->taux_tva,
                'montant_ht'      => (float) $l->montant_ht,
                'montant_tva'     => (float) $l->montant_tva,
                'montant_ttc'     => (float) $l->montant_ttc,
            ])->toArray();
        } else {
            $this->addLigne();
        }
    }

    public function addLigne(): void
    {
        $this->lignes[] = [
            'id'               => null,
            'article_id'       => null,
            'designation'      => '',
            'reference'        => '',
            'quantite'         => 1,
            'prix_unitaire_ht' => 0,
            'remise_pct'       => 0,
            'taux_tva'         => 20,
            'montant_ht'       => 0,
            'montant_tva'      => 0,
            'montant_ttc'      => 0,
        ];
    }

    public function removeLigne(int $index): void
    {
        array_splice($this->lignes, $index, 1);
        $this->calculerTotaux();
    }

    public function ouvrirRecherche(int $index): void
    {
        $this->editingLigneIndex = $index;
        $this->articleSearch = '';
        $this->articleResults = [];
    }

    public function fermerRecherche(): void
    {
        $this->editingLigneIndex = null;
        $this->articleSearch = '';
        $this->articleResults = [];
    }

    public function updatedArticleSearch(): void
    {
        $term = trim($this->articleSearch);
        if (strlen($term) < 2) {
            $this->articleResults = [];
            return;
        }
        $this->articleResults = Article::where('actif', true)
            ->where(fn ($q) => $q
                ->where('reference',   'like', "%{$term}%")
                ->orWhere('designation', 'like', "%{$term}%")
                ->orWhere('code_barre', 'like', "%{$term}%"))
            ->with('taxe')
            ->limit(10)
            ->get(['id', 'reference', 'code_barre', 'designation', 'prix_vente_ht', 'taxe_id'])
            ->toArray();
    }

    public function selectArticle(int $articleId): void
    {
        $article = Article::with('taxe')->find($articleId);
        if (!$article || $this->editingLigneIndex === null) return;

        $index = $this->editingLigneIndex;
        $this->lignes[$index]['article_id']        = $article->id;
        $this->lignes[$index]['reference']          = $article->reference;
        $this->lignes[$index]['designation']        = $article->designation;
        $this->lignes[$index]['prix_unitaire_ht']   = (float) $article->prix_vente_ht;
        $this->lignes[$index]['taux_tva']           = $article->taxe ? (float) $article->taxe->taux : 20;
        $this->calculerLigne($index);

        $this->fermerRecherche();
    }

    public function updatedLignes(mixed $value, string $key): void
    {
        $parts = explode('.', $key);
        if (count($parts) === 2) {
            $this->calculerLigne((int) $parts[0]);
        }
    }

    public function updatedRemiseGlobalePct(): void
    {
        $this->calculerTotaux();
    }

    private function calculerLigne(int $index): void
    {
        $l = &$this->lignes[$index];
        $prixNet = $l['prix_unitaire_ht'] * (1 - $l['remise_pct'] / 100);
        $l['montant_ht'] = round($prixNet * $l['quantite'], 4);
        $l['montant_tva'] = round($l['montant_ht'] * $l['taux_tva'] / 100, 4);
        $l['montant_ttc'] = round($l['montant_ht'] + $l['montant_tva'], 4);
        $this->calculerTotaux();
    }

    private function calculerTotaux(): void
    {
        $ht = collect($this->lignes)->sum('montant_ht');
        $remise = $ht * ($this->remise_globale_pct / 100);
        $htNet = $ht - $remise;
        $tva = collect($this->lignes)->sum('montant_tva') * (1 - $this->remise_globale_pct / 100);
        $this->total_ht = round($htNet, 2);
        $this->total_tva = round($tva, 2);
        $this->total_ttc = round($htNet + $tva, 2);
    }

    public function save(): void
    {
        $this->validate([
            'client_id'   => 'required|exists:clients,id',
            'date_devis'  => 'required|date',
            'lignes'      => 'required|array|min:1',
            'lignes.*.designation' => 'required|string',
            'lignes.*.quantite'    => 'required|numeric|min:0.001',
        ]);

        $numerotation = app(DocumentNumerotationService::class);

        $data = [
            'client_id'          => $this->client_id,
            'user_id'            => auth()->id(),
            'date_devis'         => $this->date_devis,
            'date_validite'      => $this->date_validite ?: null,
            'statut'             => $this->statut,
            'notes'              => $this->notes,
            'conditions'         => $this->conditions,
            'remise_globale_pct' => $this->remise_globale_pct,
            'total_ht'           => $this->total_ht,
            'total_tva'          => $this->total_tva,
            'total_ttc'          => $this->total_ttc,
        ];

        if ($this->devisId) {
            $devis = Devis::findOrFail($this->devisId);
            $devis->update($data);
            $devis->lignes()->delete();
        } else {
            $data['numero'] = $numerotation->generer('devis');
            $devis = Devis::create($data);
            $this->devisId = $devis->id;
            $this->numero = $devis->numero;
        }

        foreach ($this->lignes as $ordre => $l) {
            $devis->lignes()->create([
                'article_id'       => $l['article_id'],
                'ordre'            => $ordre,
                'designation'      => $l['designation'],
                'quantite'         => $l['quantite'],
                'prix_unitaire_ht' => $l['prix_unitaire_ht'],
                'remise_pct'       => $l['remise_pct'],
                'taux_tva'         => $l['taux_tva'],
                'montant_ht'       => $l['montant_ht'],
                'montant_tva'      => $l['montant_tva'],
                'montant_ttc'      => $l['montant_ttc'],
            ]);
        }

        session()->flash('success', "Devis {$devis->numero} enregistré.");
    }

    public function envoyer(): void
    {
        $this->save();
        Devis::findOrFail($this->devisId)->update(['statut' => 'envoye', 'envoye_at' => now()]);
        $this->statut = 'envoye';
        session()->flash('success', "Devis {$this->numero} marqué comme envoyé.");
    }

    public function accepter(): void
    {
        Devis::findOrFail($this->devisId)->update(['statut' => 'accepte', 'accepte_at' => now()]);
        $this->statut = 'accepte';
        session()->flash('success', "Devis {$this->numero} accepté.");
    }

    public function refuser(): void
    {
        Devis::findOrFail($this->devisId)->update(['statut' => 'refuse', 'refuse_at' => now()]);
        $this->statut = 'refuse';
        session()->flash('success', "Devis {$this->numero} refusé.");
    }

    public function with(): array
    {
        return [
            'clients' => Client::where('actif', true)->orderBy('nom')->get(['id', 'nom', 'prenom', 'raison_sociale', 'type']),
            'isEditable' => in_array($this->statut, ['brouillon', 'envoye']),
            'title' => $this->devisId ? "Devis {$this->numero}" : 'Nouveau devis',
        ];
    }
}; ?>

<x-layouts::app :title="$title">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <div class="flex items-center gap-3">
                <flux:button icon="arrow-left" :href="route('ventes.devis.index')" wire:navigate variant="ghost" />
                <flux:heading size="xl">{{ $title }}</flux:heading>
                @if($devisId)
                    <flux:badge :color="match($statut) {
                        'brouillon'  => 'zinc',
                        'envoye'     => 'blue',
                        'accepte'    => 'green',
                        'refuse'     => 'red',
                        'expire'     => 'orange',
                        'transforme' => 'purple',
                        default      => 'zinc'
                    }">{{ ucfirst($statut) }}</flux:badge>
                @endif
            </div>
            <div class="flex gap-2">
                @if($devisId)
                    <flux:button icon="arrow-down-tray" :href="route('ventes.devis.pdf', $devisId)" target="_blank" variant="ghost">PDF</flux:button>
                @endif
                @if($statut === 'brouillon')
                    <flux:button wire:click="envoyer" variant="ghost" icon="paper-airplane">Marquer envoyé</flux:button>
                @endif
                @if($statut === 'envoye')
                    <flux:button wire:click="refuser" variant="ghost" class="text-red-600">Refusé</flux:button>
                    <flux:button wire:click="accepter" variant="ghost" class="text-green-600">Accepté</flux:button>
                @endif
                @if($isEditable)
                    <flux:button wire:click="save" variant="primary" icon="check">Enregistrer</flux:button>
                @endif
            </div>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle">
                <flux:callout.text>{{ session('success') }}</flux:callout.text>
            </flux:callout>
        @endif

        <div class="grid grid-cols-1 gap-4 lg:grid-cols-3">
            {{-- En-tête --}}
            <flux:card class="p-4 lg:col-span-2">
                <flux:heading size="sm" class="mb-3">Informations</flux:heading>
                <div class="grid grid-cols-2 gap-4">
                    <div class="col-span-2">
                        <flux:select wire:model="client_id" label="Client *" :disabled="!$isEditable">
                            <option value="">Sélectionner un client...</option>
                            @foreach($clients as $client)
                                <option value="{{ $client->id }}">
                                    {{ $client->type === 'entreprise' ? ($client->raison_sociale ?: $client->nom) : "{$client->prenom} {$client->nom}" }}
                                </option>
                            @endforeach
                        </flux:select>
                    </div>
                    <flux:input wire:model="date_devis" type="date" label="Date devis *" :disabled="!$isEditable" />
                    <flux:input wire:model="date_validite" type="date" label="Valide jusqu'au" :disabled="!$isEditable" />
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
                    <div class="border-t border-zinc-200 dark:border-zinc-700 pt-2 flex justify-between font-semibold text-base">
                        <span>Total TTC</span>
                        <span class="font-mono text-blue-700 dark:text-blue-400">{{ number_format($total_ttc, 2, ',', ' ') }} €</span>
                    </div>
                </div>
                <div class="mt-3">
                    <flux:input wire:model.live="remise_globale_pct" type="number" label="Remise globale (%)" step="0.01" min="0" max="100" :disabled="!$isEditable" />
                </div>
            </flux:card>
        </div>

        {{-- Lignes --}}
        <flux:card class="p-4">
            <div class="flex items-center justify-between mb-3">
                <flux:heading size="sm">Lignes</flux:heading>
                @if($isEditable)
                    <flux:button wire:click="addLigne" size="sm" icon="plus" variant="ghost">Ajouter une ligne</flux:button>
                @endif
            </div>

            {{-- Recherche article --}}
            @if($isEditable && $editingLigneIndex !== null)
                <div class="mb-4 rounded-lg border border-blue-200 bg-blue-50 dark:border-blue-800 dark:bg-blue-950/30 p-3">
                    <div class="flex items-center gap-2 mb-2">
                        <span class="text-xs font-medium text-blue-700 dark:text-blue-400">
                            Recherche article — ligne {{ $editingLigneIndex + 1 }}
                        </span>
                        <button wire:click="fermerRecherche" class="ml-auto text-xs text-zinc-400 hover:text-zinc-600">✕ Fermer</button>
                    </div>
                    <flux:input
                        wire:model.live.debounce.250ms="articleSearch"
                        placeholder="Désignation, référence ou code barre..."
                        icon="magnifying-glass"
                        autofocus
                    />
                    @if(strlen($articleSearch) >= 2 && empty($articleResults))
                        <p class="mt-2 text-xs text-zinc-400 italic">Aucun article trouvé.</p>
                    @endif
                    @if(!empty($articleResults))
                        <div class="mt-2 rounded border border-zinc-200 dark:border-zinc-700 divide-y divide-zinc-100 dark:divide-zinc-800 bg-white dark:bg-zinc-900 shadow-sm max-h-64 overflow-y-auto">
                            @foreach($articleResults as $art)
                                <button wire:click="selectArticle({{ $art['id'] }})"
                                    class="w-full text-left px-3 py-2 hover:bg-blue-50 dark:hover:bg-blue-900/20 flex items-center justify-between gap-4 transition-colors">
                                    <div class="min-w-0">
                                        <span class="font-mono text-xs text-blue-600">{{ $art['reference'] }}</span>
                                        @if($art['code_barre'])
                                            <span class="ml-2 font-mono text-xs text-zinc-400">{{ $art['code_barre'] }}</span>
                                        @endif
                                        <div class="text-sm font-medium text-zinc-800 dark:text-zinc-200 truncate">{{ $art['designation'] }}</div>
                                    </div>
                                    <span class="shrink-0 text-sm font-mono font-semibold text-zinc-600 dark:text-zinc-300">
                                        {{ number_format($art['prix_vente_ht'], 2, ',', ' ') }} € HT
                                    </span>
                                </button>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700 text-zinc-500">
                            <th class="pb-2 text-left w-8">#</th>
                            <th class="pb-2 text-left">Désignation</th>
                            <th class="pb-2 text-right w-24">Qté</th>
                            <th class="pb-2 text-right w-28">PU HT</th>
                            <th class="pb-2 text-right w-20">Rem %</th>
                            <th class="pb-2 text-right w-20">TVA %</th>
                            <th class="pb-2 text-right w-28">Montant HT</th>
                            @if($isEditable)
                                <th class="pb-2 w-8"></th>
                            @endif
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
                                            <flux:button size="sm" icon="magnifying-glass" wire:click="ouvrirRecherche({{ $index }})" variant="ghost" title="Rechercher article" />
                                        </div>
                                        @if($ligne['reference'])
                                            <div class="mt-0.5 font-mono text-xs text-blue-500">{{ $ligne['reference'] }}</div>
                                        @endif
                                    @else
                                        <div>{{ $ligne['designation'] }}</div>
                                        @if($ligne['reference'])
                                            <div class="font-mono text-xs text-blue-500">{{ $ligne['reference'] }}</div>
                                        @endif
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
                                        <flux:input wire:model.live="lignes.{{ $index }}.remise_pct" type="number" step="0.01" min="0" max="100" class="w-20 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ $ligne['remise_pct'] }}%</div>
                                    @endif
                                </td>
                                <td class="py-1 pr-2">
                                    @if($isEditable)
                                        <flux:input wire:model.live="lignes.{{ $index }}.taux_tva" type="number" step="0.01" min="0" class="w-20 text-right text-sm" />
                                    @else
                                        <div class="text-right">{{ $ligne['taux_tva'] }}%</div>
                                    @endif
                                </td>
                                <td class="py-1 text-right font-mono font-medium">
                                    {{ number_format($ligne['montant_ht'], 2, ',', ' ') }} €
                                </td>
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

        {{-- Notes & Conditions --}}
        <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
            <flux:card class="p-4">
                <flux:textarea wire:model="notes" label="Notes internes" rows="3" :disabled="!$isEditable" placeholder="Remarques visibles sur le devis..." />
            </flux:card>
            <flux:card class="p-4">
                <flux:textarea wire:model="conditions" label="Conditions générales" rows="3" :disabled="!$isEditable" placeholder="Conditions de vente, délais, garanties..." />
            </flux:card>
        </div>

        @if($isEditable)
            <div class="flex justify-end">
                <flux:button wire:click="save" variant="primary" icon="check">Enregistrer le devis</flux:button>
            </div>
        @endif
    </div>
</x-layouts::app>
