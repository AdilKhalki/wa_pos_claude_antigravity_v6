<?php

use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Livewire\Volt\Component;

new class extends Component {

    public function with(): array
    {
        return [
            'roles' => Role::with('permissions')->orderBy('name')->get(),
            'permissions' => Permission::orderBy('name')->get()->groupBy(fn ($p) => explode('_', $p->name)[0] ?? 'autre'),
        ];
    }
}; ?>

<x-layouts::app title="Rôles et permissions">
    <div class="space-y-4">
        <div class="flex items-center justify-between">
            <flux:heading size="xl">Rôles et permissions</flux:heading>
        </div>

        <flux:callout variant="warning" icon="information-circle">
            <flux:callout.text>Les rôles et permissions sont configurés via les seeders. Toute modification ici est de nature avancée.</flux:callout.text>
        </flux:callout>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach($roles as $role)
                <flux:card class="p-4">
                    <div class="flex items-center justify-between mb-3">
                        <div class="font-semibold capitalize">{{ str_replace('_', ' ', $role->name) }}</div>
                        <flux:badge color="blue" size="sm">{{ $role->permissions->count() }} permissions</flux:badge>
                    </div>
                    <div class="flex flex-wrap gap-1">
                        @foreach($role->permissions->take(8) as $perm)
                            <flux:badge color="zinc" size="sm">{{ $perm->name }}</flux:badge>
                        @endforeach
                        @if($role->permissions->count() > 8)
                            <flux:badge color="zinc" size="sm">+{{ $role->permissions->count() - 8 }}</flux:badge>
                        @endif
                    </div>
                </flux:card>
            @endforeach
        </div>

        <flux:card class="p-4">
            <flux:heading size="sm" class="mb-3">Toutes les permissions ({{ $permissions->flatten()->count() }})</flux:heading>
            <div class="space-y-4">
                @foreach($permissions as $group => $perms)
                    <div>
                        <div class="text-xs font-semibold uppercase text-zinc-400 mb-2">{{ $group }}</div>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach($perms as $perm)
                                <flux:badge color="zinc" size="sm">{{ $perm->name }}</flux:badge>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </flux:card>
    </div>
</x-layouts::app>
