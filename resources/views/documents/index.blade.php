<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-primary-deep-navy leading-tight">Courses and PFE Reports</h2>
    </x-slot>

    <div class="bg-primary-warm-cream shadow-sm sm:rounded-lg p-6">
        <form action="{{ route('documents.index') }}" method="GET" class="flex items-center space-x-2 mb-6">
            <input type="text" name="q" value="{{ $q }}" placeholder="Search by title or author..."
                   class="flex-grow px-4 py-2 border-secondary-light-gray rounded-md bg-primary-warm-cream text-secondary-charcoal-gray">
            <button type="submit" class="px-4 py-2 bg-primary-deep-navy rounded-md font-semibold text-xs text-primary-warm-cream uppercase">Search</button>
            @if ($q)
                <a href="{{ route('documents.index') }}" class="px-4 py-2 bg-secondary-light-gray rounded-md font-semibold text-xs uppercase">Clear</a>
            @endif
        </form>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            @forelse ($documents as $document)
                <div class="border border-gray-200 rounded-xl shadow-lg flex flex-col p-6">
                    <p class="text-secondary-blue text-sm uppercase">{{ $document->type }}</p>
                    <h4 class="text-xl font-bold text-primary-deep-navy mb-2">{{ $document->titre }}</h4>
                    <p class="text-gray-700 mb-4 flex-grow"><strong>Author:</strong> {{ $document->auteur }}</p>
                    <a href="{{ route('documents.show', $document) }}" class="self-end px-4 py-2 bg-primary-deep-navy rounded-md font-semibold text-xs text-primary-warm-cream uppercase">View Details</a>
                </div>
            @empty
                <p class="col-span-full text-center p-8">No documents found.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>