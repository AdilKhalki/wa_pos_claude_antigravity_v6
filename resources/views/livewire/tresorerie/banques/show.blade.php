<?php
use Livewire\Volt\Component;
new class extends Component {
    public function mount(int $id): void
    {
        $this->redirectRoute('tresorerie.banques.form', $id, navigate: true);
    }
    public function with(): array { return []; }
}; ?>
<x-layouts::app title="Banque">
    <div></div>
</x-layouts::app>
