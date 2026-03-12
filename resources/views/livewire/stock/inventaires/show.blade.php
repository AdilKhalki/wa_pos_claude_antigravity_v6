<?php
use Livewire\Volt\Component;
new class extends Component {
    public function mount(int $id): void { $this->redirectRoute('stock.inventaires.form', $id, navigate: true); }
    public function with(): array { return []; }
}; ?>
<x-layouts::app title="Inventaire"><div></div></x-layouts::app>
