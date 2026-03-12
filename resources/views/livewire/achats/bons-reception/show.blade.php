<?php
use Livewire\Volt\Component;
new class extends Component {
    public function mount(int $id): void { $this->redirectRoute('achats.bons-reception.form', $id, navigate: true); }
    public function with(): array { return []; }
}; ?>
<x-layouts::app title="Bon de réception"><div></div></x-layouts::app>
