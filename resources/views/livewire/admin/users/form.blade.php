<?php

use App\Models\User;
use App\Models\Agence;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Hash;
use Livewire\Volt\Component;
use Illuminate\Validation\Rule;

new class extends Component {

    // ── Route model binding ──────────────────────────────────────────────────
    public ?User $user = null;

    // ── Form fields ──────────────────────────────────────────────────────────
    public string $name      = '';
    public string $email     = '';
    public string $password  = '';
    public string $role      = '';
    public ?int  $agence_id  = null;
    public bool  $actif      = true;

    // ── UI state ─────────────────────────────────────────────────────────────
    public bool $isEdit = false;

    // ── Lifecycle ────────────────────────────────────────────────────────────
    public function mount(?User $user = null): void
    {
        if ($user && $user->exists) {
            $this->isEdit    = true;
            $this->user      = $user;
            $this->name      = $user->name;
            $this->email     = $user->email;
            $this->agence_id = $user->agence_id;
            $this->actif     = (bool) $user->actif;
            $this->role      = $user->roles->first()?->name ?? '';
        }
    }

    // ── Validation rules ─────────────────────────────────────────────────────
    protected function rules(): array
    {
        $userId = $this->user?->id;

        return [
            'name'      => ['required', 'string', 'max:255'],
            'email'     => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'password'  => $this->isEdit
                            ? ['nullable', 'string', 'min:8']
                            : ['required', 'string', 'min:8'],
            'role'      => ['required', 'string', Rule::exists('roles', 'name')],
            'agence_id' => ['nullable', 'integer', Rule::exists('agences', 'id')],
            'actif'     => ['boolean'],
        ];
    }

    protected function messages(): array
    {
        return [
            'name.required'     => 'Le nom est obligatoire.',
            'email.required'    => 'L\'adresse email est obligatoire.',
            'email.email'       => 'L\'adresse email n\'est pas valide.',
            'email.unique'      => 'Cette adresse email est déjà utilisée.',
            'password.required' => 'Le mot de passe est obligatoire.',
            'password.min'      => 'Le mot de passe doit contenir au moins 8 caractères.',
            'role.required'     => 'Veuillez sélectionner un rôle.',
            'role.exists'       => 'Le rôle sélectionné est invalide.',
            'agence_id.exists'  => 'L\'agence sélectionnée est invalide.',
        ];
    }

    // ── Save ─────────────────────────────────────────────────────────────────
    public function save(): void
    {
        $this->validate();

        $data = [
            'name'      => $this->name,
            'email'     => $this->email,
            'agence_id' => $this->agence_id,
            'actif'     => $this->actif,
        ];

        if (filled($this->password)) {
            $data['password'] = Hash::make($this->password);
        }

        if ($this->isEdit) {
            $this->user->update($data);
            $user = $this->user;
        } else {
            // Ensure password is present for new users (already validated above)
            $user = User::create($data);
        }

        $user->syncRoles([$this->role]);

        $this->dispatch('notify', message: $this->isEdit
            ? 'Utilisateur mis à jour avec succès.'
            : 'Utilisateur créé avec succès.'
        );

        $this->redirect(route('admin.users.index'), navigate: true);
    }

    // ── Computed data ─────────────────────────────────────────────────────────
    public function with(): array
    {
        $roles   = Role::orderBy('name')->pluck('name', 'name');
        $agences = Agence::orderBy('nom')->pluck('nom', 'id');

        return compact('roles', 'agences');
    }
}; ?>

<x-layouts::app :title="$isEdit ? 'Modifier l\'utilisateur' : 'Nouvel utilisateur'">
    <div class="space-y-6">

        {{-- Header --}}
        <div class="flex items-center gap-4">
            <flux:button
                href="{{ route('admin.users.index') }}"
                variant="ghost"
                icon="arrow-left"
                wire:navigate
            />
            <flux:heading size="xl">
                {{ $isEdit ? 'Modifier : ' . $name : 'Nouvel utilisateur' }}
            </flux:heading>
        </div>

        {{-- Form card --}}
        <form wire:submit="save">
            <flux:card class="space-y-6 p-6">

                {{-- Section: Informations personnelles --}}
                <div>
                    <flux:heading size="sm" class="mb-4 text-zinc-500 dark:text-zinc-400 uppercase tracking-wide text-xs font-semibold">
                        Informations personnelles
                    </flux:heading>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        {{-- Name --}}
                        <flux:field>
                            <flux:label for="name">Nom complet</flux:label>
                            <flux:input
                                id="name"
                                wire:model="name"
                                placeholder="Jean Dupont"
                                autocomplete="off"
                            />
                            <flux:error name="name" />
                        </flux:field>

                        {{-- Email --}}
                        <flux:field>
                            <flux:label for="email">Adresse email</flux:label>
                            <flux:input
                                id="email"
                                type="email"
                                wire:model="email"
                                placeholder="jean@exemple.com"
                                autocomplete="off"
                            />
                            <flux:error name="email" />
                        </flux:field>
                    </div>
                </div>

                <flux:separator />

                {{-- Section: Sécurité --}}
                <div>
                    <flux:heading size="sm" class="mb-4 text-zinc-500 dark:text-zinc-400 uppercase tracking-wide text-xs font-semibold">
                        Sécurité
                    </flux:heading>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        {{-- Password --}}
                        <flux:field>
                            <flux:label for="password">
                                Mot de passe
                                @if ($isEdit)
                                    <span class="ml-1 text-xs font-normal text-zinc-400">(laisser vide pour ne pas changer)</span>
                                @else
                                   
                                @endif
                            </flux:label>
                            <flux:input
                                id="password"
                                type="password"
                                wire:model="password"
                                placeholder="{{ $isEdit ? '••••••••' : 'Minimum 8 caractères' }}"
                                autocomplete="new-password"
                                viewable
                            />
                            <flux:error name="password" />
                        </flux:field>
                    </div>
                </div>

                <flux:separator />

                {{-- Section: Accès et affectation --}}
                <div>
                    <flux:heading size="sm" class="mb-4 text-zinc-500 dark:text-zinc-400 uppercase tracking-wide text-xs font-semibold">
                        Accès et affectation
                    </flux:heading>

                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                        {{-- Role --}}
                        <flux:field>
                            <flux:label for="role">Rôle</flux:label>
                            <flux:select id="role" wire:model="role" placeholder="Sélectionner un rôle…">
                                <flux:select.option value="">— Sélectionner —</flux:select.option>
                                @foreach ($roles as $roleName)
                                    <flux:select.option value="{{ $roleName }}">{{ ucfirst($roleName) }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="role" />
                        </flux:field>

                        {{-- Agence --}}
                        <flux:field>
                            <flux:label for="agence_id">Agence</flux:label>
                            <flux:select id="agence_id" wire:model="agence_id" placeholder="Aucune agence">
                                <flux:select.option value="">— Aucune —</flux:select.option>
                                @foreach ($agences as $id => $nom)
                                    <flux:select.option value="{{ $id }}">{{ $nom }}</flux:select.option>
                                @endforeach
                            </flux:select>
                            <flux:error name="agence_id" />
                        </flux:field>

                        {{-- Actif --}}
                        <flux:field class="sm:col-span-2">
                            <div class="flex items-center gap-3">
                                <flux:switch id="actif" wire:model="actif" />
                                <flux:label for="actif" class="cursor-pointer select-none">
                                    Compte actif
                                    <span class="ml-1 text-xs text-zinc-400">
                                        ({{ $actif ? 'L\'utilisateur peut se connecter' : 'Accès désactivé' }})
                                    </span>
                                </flux:label>
                            </div>
                            <flux:error name="actif" />
                        </flux:field>
                    </div>
                </div>

            </flux:card>

            {{-- Actions --}}
            <div class="mt-4 flex items-center justify-between">
                <flux:button
                    href="{{ route('admin.users.index') }}"
                    variant="ghost"
                    wire:navigate
                >
                    Annuler
                </flux:button>

                <flux:button
                    type="submit"
                    variant="primary"
                    wire:loading.attr="disabled"
                    icon="check"
                >
                    <span wire:loading.remove wire:target="save">
                        {{ $isEdit ? 'Enregistrer les modifications' : 'Créer l\'utilisateur' }}
                    </span>
                    <span wire:loading wire:target="save">Enregistrement…</span>
                </flux:button>
            </div>
        </form>

    </div>
</x-layouts::app>
