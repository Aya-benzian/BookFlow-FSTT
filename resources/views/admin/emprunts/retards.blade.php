<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Emprunts en retard
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    @forelse ($emprunts as $emprunt)
                        @if ($loop->first)
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-200">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Emprunteur</th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Livre</th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Retour prévu</th>
                                            <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Statut</th>
                                        </tr>
                                    </thead>
                                    <tbody class="bg-white divide-y divide-gray-200">
                        @endif
                                        <tr>
                                            <td class="px-6 py-4 whitespace-nowrap">{{ $emprunt->user->nom }} {{ $emprunt->user->prenom }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">{{ $emprunt->livre->titre }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap">{{ $emprunt->date_retour_prevue->format('d/m/Y') }}</td>
                                            <td class="px-6 py-4 whitespace-nowrap"><span class="font-semibold text-red-700">En retard</span></td>
                                        </tr>
                        @if ($loop->last)
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    @empty
                        <p role="status">Aucun emprunt en retard.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
