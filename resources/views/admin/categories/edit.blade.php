<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Modifier une catégorie</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white p-6 shadow-sm sm:rounded-lg text-gray-900">
                <form method="POST" action="{{ route('admin.categories.update', $categorie) }}">
                    @csrf
                    @method('PUT')
                    <label for="nom" class="block text-sm font-medium">Nom</label>
                    <input id="nom" name="nom" type="text" maxlength="100" value="{{ old('nom', $categorie->nom) }}" required autofocus class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">
                    <x-input-error :messages="$errors->get('nom')" class="mt-2" />
                    <div class="mt-4 flex items-center gap-3">
                        <x-primary-button>Enregistrer</x-primary-button>
                        <a href="{{ route('admin.categories.index') }}" class="text-sm text-gray-600">Annuler</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
