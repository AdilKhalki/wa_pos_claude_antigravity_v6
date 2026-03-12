<?php

use Illuminate\Support\Facades\DB;
use Livewire\Volt\Component;
use Livewire\WithPagination;

new class extends Component {
    use WithPagination;

    public string $search = '';
    public string $dateDebut = '';
    public string $dateFin = '';
    public string $utilisateur = '';

    public function updatedSearch(): void { $this->resetPage(); }

    public function with(): array
    {
        // Use Laravel's built-in activity log or query directly from DB
        // This assumes spatie/laravel-activitylog is available
        // Otherwise fallback to empty
        try {
            $query = \Spatie\Activitylog\Models\Activity::with('causer')
                ->when($this->search, fn ($q) => $q->where('description', 'like', "%{$this->search}%")
                    ->orWhere('subject_type', 'like', "%{$this->search}%"))
                ->when($this->dateDebut, fn ($q) => $q->whereDate('created_at', '>=', $this->dateDebut))
                ->when($this->dateFin, fn ($q) => $q->whereDate('created_at', '<=', $this->dateFin))
                ->latest()
                ->paginate(30);
            return ['activities' => $query, 'hasActivityLog' => true];
        } catch (\Throwable $e) {
            return ['activities' => collect(), 'hasActivityLog' => false];
        }
    }
}; ?>

<x-layouts::app title="Journal d'activité">
    <div class="space-y-4">
        <flux:heading size="xl">Journal d'activité</flux:heading>

        @if(!$hasActivityLog)
            <flux:callout variant="warning" icon="information-circle">
                <flux:callout.text>Le journal d'activité nécessite le package <code>spatie/laravel-activitylog</code>.</flux:callout.text>
            </flux:callout>
        @else
            <flux:card class="p-4">
                <div class="flex flex-wrap gap-3">
                    <flux:input wire:model.live.debounce.300ms="search" placeholder="Rechercher..." icon="magnifying-glass" class="w-64" />
                    <flux:input wire:model.live="dateDebut" type="date" label="Du" class="w-36" />
                    <flux:input wire:model.live="dateFin" type="date" label="Au" class="w-36" />
                </div>
            </flux:card>

            <flux:card>
                <flux:table>
                    <flux:table.columns>
                        <flux:table.column>Date</flux:table.column>
                        <flux:table.column>Utilisateur</flux:table.column>
                        <flux:table.column>Action</flux:table.column>
                        <flux:table.column>Objet</flux:table.column>
                        <flux:table.column>Détails</flux:table.column>
                    </flux:table.columns>
                    <flux:table.rows>
                        @forelse($activities as $activity)
                            <flux:table.row>
                                <flux:table.cell class="text-sm text-zinc-500">{{ $activity->created_at->format('d/m/Y H:i') }}</flux:table.cell>
                                <flux:table.cell class="text-sm">{{ $activity->causer?->name ?? 'Système' }}</flux:table.cell>
                                <flux:table.cell>
                                    <flux:badge :color="match($activity->description) {
                                        'created' => 'green', 'updated' => 'blue',
                                        'deleted' => 'red', default => 'zinc'
                                    }">{{ $activity->description }}</flux:badge>
                                </flux:table.cell>
                                <flux:table.cell class="text-sm text-zinc-500">
                                    {{ class_basename($activity->subject_type ?? '') }}
                                    @if($activity->subject_id) #{{ $activity->subject_id }} @endif
                                </flux:table.cell>
                                <flux:table.cell class="text-xs font-mono text-zinc-400 max-w-xs truncate">
                                    {{ $activity->log_name }}
                                </flux:table.cell>
                            </flux:table.row>
                        @empty
                            <flux:table.row>
                                <flux:table.cell colspan="5" class="py-8 text-center text-zinc-400">Aucune activité enregistrée.</flux:table.cell>
                            </flux:table.row>
                        @endforelse
                    </flux:table.rows>
                </flux:table>
                @if(method_exists($activities, 'hasPages') && $activities->hasPages())
                    <div class="p-4 border-t border-zinc-200 dark:border-zinc-700">{{ $activities->links() }}</div>
                @endif
            </flux:card>
        @endif
    </div>
</x-layouts::app>
