<?php
use Livewire\Volt\Component;
new class extends Component {
    public function mount(int $id): void
    {
        $this->redirectRoute('ventes.commandes.form', $id, navigate: true);
    }
    public function with(): array { return []; }
}; ?>
<x-layouts::app title="Commande client"><div></div></x-layouts::app>
