<?php
// Redirect to the form which shows movements
use Livewire\Volt\Component;
new class extends Component {
    public function mount(int $id): void
    {
        $this->redirectRoute('tresorerie.caisses.form', $id, navigate: true);
    }
    public function with(): array { return []; }
}; ?>
<x-layouts::app title="Caisse">
    <div></div>
</x-layouts::app>
