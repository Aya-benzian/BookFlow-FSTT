<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-primary-deep-navy leading-tight">{{ $document->titre }}</h2>
    </x-slot>

    <div class="bg-primary-warm-cream shadow-sm sm:rounded-lg p-6 space-y-3">
        <p><strong>Type:</strong> {{ strtoupper($document->type) }}</p>
        <p><strong>Author:</strong> {{ $document->auteur }}</p>
        <p><strong>Program:</strong> {{ $document->filiere ?? '-' }}</p>
        <p><strong>Year:</strong> {{ $document->annee ?? '-' }}</p>
        <p>{{ $document->description }}</p>
        <a href="{{ route('documents.index') }}" class="inline-block underline">Back to list</a>
    </div>
</x-app-layout>