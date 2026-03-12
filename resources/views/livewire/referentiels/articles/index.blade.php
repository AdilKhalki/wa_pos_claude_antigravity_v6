<?php

use App\Models\Article;
use App\Models\Categorie;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $categorieId = '';
    public string $statut = '';
    public bool $showDeleteModal = false;
    public ?int $deleteId = null;

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedCategorieId(): void { $this->resetPage(); }

    public function confirmDelete(int $id): void
    {
        $this->deleteId = $id;
        $this->showDeleteModal = true;
    }

    public function delete(): void
    {
        Article::findOrFail($this->deleteId)->delete();
        $this->showDeleteModal = false;
        session()->flash('success', 'Article supprimé.');
    }

    public function with(): array
    {
        return [
            'articles' => Article::with(['categorie', 'unite', 'taxe'])
                ->when($this->search, fn ($q) => $q->where(function ($q) {
                    $q->where('reference', 'like', "%{$this->search}%")
                      ->orWhere('designation', 'like', "%{$this->search}%")
                      ->orWhere('code_barre', 'like', "%{$this->search}%");
                }))
                ->when($this->categorieId, fn ($q) => $q->where('categorie_id', $this->categorieId))
                ->when($this->statut === 'actif', fn ($q) => $q->where('actif', true))
                ->when($this->statut === 'inactif', fn ($q) => $q->where('actif', false))
                ->orderBy('reference')
                ->paginate(20),
            'categories' => Categorie::where('actif', true)->orderBy('nom')->get(),
        ];
    }
}; ?>

<x-layouts::app title="Articles">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Articles</flux:heading>
            <flux:button icon="plus" :href="route('referentiels.articles.create')" wire:navigate>
                Nouvel article
            </flux:button>
        </div>

        @if(session('success'))
            <flux:callout variant="success" icon="check-circle">{{ session('success') }}</flux:callout>
        @endif

        <flux:card class="p-4">
            <div class="flex flex-wrap gap-3">
                <flux:input wire:model.live.debounce.300ms="search" placeholder="Référence, désignation, code-barres..." icon="magnifying-glass" class="w-72" />
                <flux:select wire:model.live="categorieId" class="w-48">
                    <option value="">Toutes catégories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat->id }}">{{ $cat->nom }}</option>
                    @endforeach
                </flux:select>
                <flux:select wire:model.live="statut" class="w-36">
                    <option value="">Tous</option>
                    <option value="actif">Actifs</option>
                    <option value="inactif">Inactifs</option>
                </flux:select>
            </div>
        </flux:card>

        <flux:card>
            <flux:table>
                <flux:table.columns>
                    <flux:table.column>Référence</flux:table.column>
                    <flux:table.column>Désignation</flux:table.column>
                    <flux:table.column>Catégorie</flux:table.column>
                    <flux:table.column>Unité</flux:table.column>
                    <flux:table.column class="text-right">Prix vente HT</flux:table.column>
                    <flux:table.column class="text-right">TVA</flux:table.column>
                    <flux:table.column>Statut</flux:table.column>
                    <flux:table.column></flux:table.column>
                </flux:table.columns>
                <flux:table.rows>
                    @forelse ($articles as $article)
                        <flux:table.row>
                            <flux:table.cell>
                                <span class="font-mono text-sm font-semibold text-blue-600">{{ $article->reference }}</span>
                            </flux:table.cell>
                            <flux:table.cell>
                                <a href="{{ route('referentiels.articles.show', $article) }}" wire:navigate class="font-medium hover:underline">
                                    {{ $article->designation }}
                                </a>
                                @if($article->est_service)
                                    <flux:badge color="purple" size="sm" class="ml-1">Service</flux:badge>
                                @endif
                            </flux:table.cell>
                            <flux:table.cell>{{ $article->categorie?->nom ?? '—' }}</flux:table.cell>
                            <flux:table.cell>{{ $article->unite?->symbole ?? $article->unite?->code ?? '—' }}</flux:table.cell>
                            <flux:table.cell class="text-right font-medium">
                                {{ number_format($article->prix_vente_ht, 2, ',', ' ') }} €
                            </flux:table.cell>
                            <flux:table.cell class="text-right">{{ $article->taxe ? $article->taxe->taux . '%' : '—' }}</flux:table.cell>
                            <flux:table.cell>
                                <flux:badge :color="$article->actif ? 'green' : 'red'">
                                    {{ $article->actif ? 'Actif' : 'Inactif' }}
                                </flux:badge>
                            </flux:table.cell>
                            <flux:table.cell>
                                <div class="flex items-center gap-1">
                                    <flux:button size="sm" variant="ghost" icon="eye"
                                        :href="route('referentiels.articles.show', $article)" wire:navigate />
                                    <flux:button size="sm" variant="ghost" icon="pencil"
                                        :href="route('referentiels.articles.form', $article)" wire:navigate />
                                    <flux:button size="sm" variant="ghost" icon="trash" class="text-red-500"
                                        wire:click="confirmDelete({{ $article->id }})" />
                                </div>
                            </flux:table.cell>
                        </flux:table.row>
                    @empty
                        <flux:table.row>
                            <flux:table.cell colspan="8" class="py-8 text-center text-zinc-400">
                                Aucun article trouvé.
                            </flux:table.cell>
                        </flux:table.row>
                    @endforelse
                </flux:table.rows>
            </flux:table>

            @if($articles->hasPages())
                <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">
                    {{ $articles->links() }}
                </div>
            @endif
        </flux:card>

        <flux:modal wire:model="showDeleteModal" name="delete-article">
            <flux:heading>Supprimer l'article</flux:heading>
            <flux:text>Êtes-vous sûr ? L'article sera archivé (soft delete).</flux:text>
            <div class="flex gap-2 justify-end mt-4">
                <flux:button variant="ghost" wire:click="$set('showDeleteModal', false)">Annuler</flux:button>
                <flux:button variant="danger" wire:click="delete">Supprimer</flux:button>
            </div>
        </flux:modal>
    </div>
</x-layouts::app>
