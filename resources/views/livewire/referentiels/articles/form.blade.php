<?php

use App\Models\Article;
use App\Models\Categorie;
use App\Models\Marque;
use App\Models\Taxe;
use App\Models\Unite;
use Livewire\Volt\Component;

new class extends Component {
    public ?Article $article = null;
    public bool $isEdit = false;

    public string $reference = '';
    public ?string $code_barre = '';
    public string $designation = '';
    public ?string $description = '';
    public ?int $categorie_id = null;
    public ?int $unite_id = null;
    public ?int $taxe_id = null;
    public ?int $marque_id = null;
    public float $prix_achat_ht = 0;
    public float $prix_vente_ht = 0;
    public float $stock_min = 0;
    public float $stock_max = 0;
    public float $stock_alerte = 0;
    public bool $gestion_stock = true;
    public bool $est_service = false;
    public bool $actif = true;

    public function mount(?Article $article = null): void
    {
        if ($article && $article->exists) {
            $this->article = $article;
            $this->isEdit = true;
            $this->fill($article->toArray());
        } else {
            $this->reference = $this->generateReference();
            $this->taxe_id = Taxe::where('est_defaut', true)->value('id');
            $this->unite_id = Unite::where('code', 'U')->value('id');
        }
    }

    public function updatedPrixAchatHt(): void
    {
        if (!$this->isEdit && $this->prix_achat_ht > 0) {
            $this->prix_vente_ht = round($this->prix_achat_ht * 1.3, 2);
        }
    }

    public function save(): void
    {
        $data = $this->validate([
            'reference'     => 'required|string|max:50|unique:articles,reference' . ($this->isEdit ? ",{$this->article->id}" : ''),
            'code_barre'    => 'nullable|string|max:50|unique:articles,code_barre' . ($this->isEdit ? ",{$this->article->id}" : ''),
            'designation'   => 'required|string|max:255',
            'description'   => 'nullable|string|max:2000',
            'categorie_id'  => 'nullable|exists:categories,id',
            'unite_id'      => 'nullable|exists:unites,id',
            'taxe_id'       => 'nullable|exists:taxes,id',
            'marque_id'     => 'nullable|exists:marques,id',
            'prix_achat_ht' => 'numeric|min:0',
            'prix_vente_ht' => 'numeric|min:0',
            'stock_min'     => 'numeric|min:0',
            'stock_max'     => 'numeric|min:0',
            'stock_alerte'  => 'numeric|min:0',
            'gestion_stock' => 'boolean',
            'est_service'   => 'boolean',
            'actif'         => 'boolean',
        ]);

        if ($this->isEdit) {
            $this->article->update($data);
            session()->flash('success', 'Article mis à jour.');
        } else {
            Article::create($data);
            session()->flash('success', 'Article créé.');
        }

        $this->redirect(route('referentiels.articles.index'), navigate: true);
    }

    private function generateReference(): string
    {
        $last = Article::max('id') ?? 0;
        return 'ART' . str_pad($last + 1, 5, '0', STR_PAD_LEFT);
    }

    public function with(): array
    {
        return [
            'categories' => Categorie::where('actif', true)->orderBy('nom')->get(),
            'unites'     => Unite::where('actif', true)->orderBy('nom')->get(),
            'taxes'      => Taxe::where('actif', true)->orderBy('taux')->get(),
            'marques'    => Marque::where('actif', true)->orderBy('nom')->get(),
        ];
    }
}; ?>

<x-layouts::app :title="$isEdit ? 'Modifier article' : 'Nouvel article'">
    <div class="mx-auto max-w-4xl space-y-4">

        <div class="flex items-center gap-4">
            <flux:button icon="arrow-left" variant="ghost" :href="route('referentiels.articles.index')" wire:navigate />
            <flux:heading size="xl">{{ $isEdit ? 'Modifier l\'article' : 'Nouvel article' }}</flux:heading>
        </div>

        <form wire:submit="save" class="space-y-4">

            {{-- Identification --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Identification</flux:heading>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model="reference" label="Référence" required />
                    <flux:input wire:model="code_barre" label="Code-barres" />
                </div>
                <flux:input wire:model="designation" label="Désignation" required />
                <flux:textarea wire:model="description" label="Description" rows="2" />

                <div class="grid gap-4 sm:grid-cols-2 md:grid-cols-4">
                    <flux:select wire:model="categorie_id" label="Catégorie">
                        <option value="">-- Aucune --</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->nom }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="unite_id" label="Unité">
                        <option value="">-- Aucune --</option>
                        @foreach($unites as $u)
                            <option value="{{ $u->id }}">{{ $u->nom }} ({{ $u->symbole }})</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="taxe_id" label="Taxe / TVA">
                        <option value="">-- Aucune --</option>
                        @foreach($taxes as $t)
                            <option value="{{ $t->id }}">{{ $t->nom }}</option>
                        @endforeach
                    </flux:select>
                    <flux:select wire:model="marque_id" label="Marque">
                        <option value="">-- Aucune --</option>
                        @foreach($marques as $m)
                            <option value="{{ $m->id }}">{{ $m->nom }}</option>
                        @endforeach
                    </flux:select>
                </div>
            </flux:card>

            {{-- Prix --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Prix</flux:heading>
                <div class="grid gap-4 sm:grid-cols-2">
                    <flux:input wire:model.blur="prix_achat_ht" label="Prix achat HT (€)" type="number" step="0.0001" />
                    <flux:input wire:model="prix_vente_ht" label="Prix vente HT (€)" type="number" step="0.0001" />
                </div>
            </flux:card>

            {{-- Stock --}}
            <flux:card class="p-6 space-y-4">
                <flux:heading size="sm">Gestion stock</flux:heading>
                <div class="flex gap-6">
                    <flux:switch wire:model="gestion_stock" label="Gérer le stock" />
                    <flux:switch wire:model="est_service" label="Article de type service" />
                </div>
                <div class="grid gap-4 sm:grid-cols-3">
                    <flux:input wire:model="stock_min" label="Stock minimum" type="number" step="0.001" />
                    <flux:input wire:model="stock_alerte" label="Seuil d'alerte" type="number" step="0.001" />
                    <flux:input wire:model="stock_max" label="Stock maximum" type="number" step="0.001" />
                </div>
            </flux:card>

            <flux:card class="p-4">
                <flux:switch wire:model="actif" label="Article actif" />
            </flux:card>

            <div class="flex justify-end gap-3">
                <flux:button type="button" variant="ghost" :href="route('referentiels.articles.index')" wire:navigate>
                    Annuler
                </flux:button>
                <flux:button type="submit" variant="primary">
                    {{ $isEdit ? 'Enregistrer' : 'Créer l\'article' }}
                </flux:button>
            </div>
        </form>
    </div>
</x-layouts::app>
