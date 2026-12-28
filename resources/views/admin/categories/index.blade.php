<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Catégories</h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg p-6 text-gray-900">
                @if (session('success'))
                    <div class="mb-4 rounded bg-green-100 px-4 py-3 text-green-700" role="alert">{{ session('success') }}</div>
                @endif
                @if (session('error'))
                    <div class="mb-4 rounded bg-red-100 px-4 py-3 text-red-700" role="alert">{{ session('error') }}</div>
                @endif

                <a href="{{ route('admin.categories.create') }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-500">
                    Ajouter une catégorie
                </a>

                @if ($categories->isEmpty())
                    <p class="mt-6">Aucune catégorie pour le moment.</p>
                @else
                    <table class="mt-6 min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase">Nom</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            @foreach ($categories as $categorie)
                                <tr>
                                    <td class="px-6 py-4">{{ $categorie->nom }}</td>
                                    <td class="px-6 py-4 text-right">
                                        <a href="{{ route('admin.categories.edit', $categorie) }}" class="text-indigo-600 hover:text-indigo-900">Modifier</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
