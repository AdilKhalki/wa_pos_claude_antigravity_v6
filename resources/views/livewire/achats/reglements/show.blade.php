<?php
use Livewire\Volt\Component;
new class extends Component {
    public function mount(int $id): void { $this->redirectRoute('achats.reglements.form', $id, navigate: true); }
    public function with(): array { return []; }
}; ?>
<x-layouts::app title="Règlement fournisseur"><div></div></x-layouts::app>
