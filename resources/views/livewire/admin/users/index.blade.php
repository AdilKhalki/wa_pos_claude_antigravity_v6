<?php

use App\Models\User;
use Spatie\Permission\Models\Role;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $roleFilter = '';
    public bool $showDeleteModal = false;
    public ?int $userToDelete = null;
    public string $deleteUserName = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingRoleFilter(): void
    {
        $this->resetPage();
    }

    public function toggleActif(int $userId): void
    {
        $user = User::findOrFail($userId);
        $user->update(['actif' => ! $user->actif]);
        $this->dispatch('notify', message: 'Statut mis à jour.');
    }

    public function confirmDelete(int $userId): void
    {
        $user = User::findOrFail($userId);
        $this->userToDelete  = $userId;
        $this->deleteUserName = $user->name;
        $this->showDeleteModal = true;
    }

    public function deleteUser(): void
    {
        if ($this->userToDelete) {
            User::findOrFail($this->userToDelete)->delete();
            $this->dispatch('notify', message: 'Utilisateur supprimé.');
        }
        $this->showDeleteModal = false;
        $this->userToDelete   = null;
        $this->deleteUserName = '';
    }

    public function cancelDelete(): void
    {
        $this->showDeleteModal = false;
        $this->userToDelete   = null;
        $this->deleteUserName = '';
    }

    public function with(): array
    {
        $users = User::query()
            ->with(['roles', 'agence'])
            ->when($this->search, function ($query) {
                $query->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->search . '%')
                      ->orWhere('email', 'like', '%' . $this->search . '%');
                });
            })
            ->when($this->roleFilter, function ($query) {
                $query->whereHas('roles', fn ($q) => $q->where('name', $this->roleFilter));
            })
            ->latest()
            ->paginate(15);

        $roles = Role::orderBy('name')->pluck('name', 'name');

        return compact('users', 'roles');
    }
}; ?>

<x-layouts::app title="Utilisateurs">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Utilisateurs</flux:heading>
            <flux:button href="{{ route('admin.users.create') }}" variant="primary" icon="plus">
                Nouvel utilisateur
            </flux:button>
        </div>

        {{-- Filters --}}
        <flux:card class="p-4">
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end">
                <div class="flex-1">
                    <flux:input
                        wire:model.live.debounce.300ms="search"
                        placeholder="Rechercher par nom ou email…"
                        icon="magnifying-glass"
                        clearable
                    />
                </div>
                <div class="w-full sm:w-56">
                    <flux:select wire:model.live="roleFilter" placeholder="Tous les rôles">
                        <flux:select.option value="">Tous les rôles</flux:select.option>
                        @foreach ($roles as $role)
                            <flux:select.option value="{{ $role }}">{{ ucfirst($role) }}</flux:select.option>
                        @endforeach
                    </flux:select>
                </div>
            </div>
        </flux:card>

        {{-- Table --}}
        <flux:card>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="border-b border-zinc-200 dark:border-zinc-700">
                            <th class="px-4 py-3 text-left font-semibold text-zinc-600 dark:text-zinc-300">Nom</th>
                            <th class="px-4 py-3 text-left font-semibold text-zinc-600 dark:text-zinc-300">Email</th>
                            <th class="px-4 py-3 text-left font-semibold text-zinc-600 dark:text-zinc-300">Rôles</th>
                            <th class="px-4 py-3 text-left font-semibold text-zinc-600 dark:text-zinc-300">Agence</th>
                            <th class="px-4 py-3 text-center font-semibold text-zinc-600 dark:text-zinc-300">Actif</th>
                            <th class="px-4 py-3 text-left font-semibold text-zinc-600 dark:text-zinc-300">Dernière connexion</th>
                            <th class="px-4 py-3 text-right font-semibold text-zinc-600 dark:text-zinc-300">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-zinc-100 dark:divide-zinc-800">
                        @forelse ($users as $user)
                            <tr class="hover:bg-zinc-50 dark:hover:bg-zinc-800/50 transition-colors">
                                {{-- Name --}}
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-3">
                                        <flux:avatar size="sm" name="{{ $user->name }}" />
                                        <span class="font-medium text-zinc-900 dark:text-zinc-100">
                                            {{ $user->name }}
                                        </span>
                                    </div>
                                </td>

                                {{-- Email --}}
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $user->email }}
                                </td>

                                {{-- Roles --}}
                                <td class="px-4 py-3">
                                    <div class="flex flex-wrap gap-1">
                                        @forelse ($user->roles as $role)
                                            <flux:badge size="sm" color="blue">{{ ucfirst($role->name) }}</flux:badge>
                                        @empty
                                            <span class="text-zinc-400 text-xs italic">Aucun rôle</span>
                                        @endforelse
                                    </div>
                                </td>

                                {{-- Agence --}}
                                <td class="px-4 py-3 text-zinc-600 dark:text-zinc-400">
                                    {{ $user->agence?->nom ?? '—' }}
                                </td>

                                {{-- Actif toggle --}}
                                <td class="px-4 py-3 text-center">
                                    <flux:switch
                                        wire:click="toggleActif({{ $user->id }})"
                                        :checked="(bool) $user->actif"
                                        wire:loading.attr="disabled"
                                    />
                                </td>

                                {{-- Last login --}}
                                <td class="px-4 py-3 text-zinc-500 dark:text-zinc-400 text-xs">
                                    @if ($user->last_login_at)
                                        {{ \Carbon\Carbon::parse($user->last_login_at)->diffForHumans() }}
                                    @else
                                        <span class="italic">Jamais</span>
                                    @endif
                                </td>

                                {{-- Actions --}}
                                <td class="px-4 py-3">
                                    <div class="flex items-center justify-end gap-2">
                                        <flux:button
                                            href="{{ route('admin.users.form', $user) }}"
                                            variant="ghost"
                                            size="sm"
                                            icon="pencil"
                                        />
                                        <flux:button
                                            wire:click="confirmDelete({{ $user->id }})"
                                            variant="ghost"
                                            size="sm"
                                            icon="trash"
                                            class="text-red-500 hover:text-red-700 hover:bg-red-50 dark:hover:bg-red-900/20"
                                        />
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-4 py-12 text-center text-zinc-400">
                                    <flux:icon name="users" class="mx-auto mb-2 h-10 w-10 opacity-30" />
                                    <p>Aucun utilisateur trouvé.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="border-t border-zinc-100 px-4 py-3 dark:border-zinc-800">
                    {{ $users->links() }}
                </div>
            @endif
        </flux:card>

        {{-- Delete confirmation modal --}}
        <flux:modal wire:model="showDeleteModal" class="max-w-md">
            <div class="space-y-4">
                <flux:heading size="lg">Confirmer la suppression</flux:heading>
                <p class="text-zinc-600 dark:text-zinc-400">
                    Êtes-vous sûr de vouloir supprimer l'utilisateur
                    <span class="font-semibold text-zinc-900 dark:text-zinc-100">{{ $deleteUserName }}</span> ?
                    Cette action est irréversible.
                </p>
                <div class="flex justify-end gap-3">
                    <flux:button wire:click="cancelDelete" variant="ghost">Annuler</flux:button>
                    <flux:button wire:click="deleteUser" variant="danger" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="deleteUser">Supprimer</span>
                        <span wire:loading wire:target="deleteUser">Suppression…</span>
                    </flux:button>
                </div>
            </div>
        </flux:modal>

    </div>
</x-layouts::app>
