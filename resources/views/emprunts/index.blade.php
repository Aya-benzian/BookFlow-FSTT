<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-primary leading-tight">Loans &amp; History</h2>
    </x-slot>

    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8">
        <section class="rounded-xl bg-slate-900 px-6 py-7 text-white shadow-sm">
            <p class="text-sm font-medium text-amber-300">BookFlow Library</p>
            <h1 class="mt-1 text-2xl font-semibold">My Loans &amp; History</h1>
            <p class="mt-2 text-sm text-slate-200">View your current and returned loans, with their dates.</p>
        </section>

        @if (session('success'))
            <div class="mt-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ session('error') }}</div>
        @endif
        @if ($errors->any())
            <div class="mt-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-900" role="alert">{{ $errors->first() }}</div>
        @endif

        <section class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white shadow-sm" aria-labelledby="history-heading">
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-slate-200 px-5 py-4">
                <h2 id="history-heading" class="text-lg font-semibold text-slate-900">Loan history</h2>
                <nav class="flex flex-wrap gap-2" aria-label="Filter loan history">
                    @foreach (['all' => 'All loans', 'current' => 'Current', 'returned' => 'Returned'] as $value => $label)
                        <a href="{{ route('emprunts.index', $value === 'all' ? [] : ['status' => $value]) }}"
                           @if ($status === $value) aria-current="page" @endif
                           class="rounded-lg border px-3 py-2 text-sm font-medium {{ $status === $value ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:bg-slate-50' }}">
                            {{ $label }}
                        </a>
                    @endforeach
                </nav>
                @if (Auth::user()->role === 'admin' && Route::has('admin.emprunts.create'))
                    <a href="{{ route('admin.emprunts.create') }}" class="rounded-lg bg-slate-900 px-3 py-2 text-sm font-medium text-white">Add New Loan</a>
                @endif
            </div>

            @if ($emprunts->isEmpty())
                <div class="px-6 py-12 text-center">
                    <h3 class="text-lg font-medium text-slate-900">No loan history found</h3>
                    <p class="mt-2 text-sm text-slate-600">No loans match the selected filter.</p>
                    @if ($status !== 'all')
                        <a href="{{ route('emprunts.index') }}" class="mt-4 inline-block font-medium text-blue-800 underline">View all loans</a>
                    @else
                        <a href="{{ route('livres.index') }}" class="mt-4 inline-block font-medium text-blue-800 underline">Browse the catalogue</a>
                    @endif
                </div>
            @else
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-sm">
                        <thead class="bg-slate-50 text-left text-xs font-semibold uppercase tracking-wide text-slate-600">
                            <tr>
                                <th scope="col" class="px-5 py-3">Book title</th>
                                <th scope="col" class="px-5 py-3">Loan date</th>
                                <th scope="col" class="px-5 py-3">Due date</th>
                                <th scope="col" class="px-5 py-3">Returned on</th>
                                <th scope="col" class="px-5 py-3">Status</th>
                                <th scope="col" class="px-5 py-3">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($emprunts as $emprunt)
                                @php $returned = $emprunt->date_retour_effective !== null; @endphp
                                <tr class="hover:bg-slate-50" data-loan-status="{{ $returned ? 'returned' : 'current' }}">
                                    <td class="px-5 py-4 font-medium text-slate-900">{{ $emprunt->livre?->titre ?? 'Book unavailable' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $emprunt->date_emprunt?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $emprunt->date_retour_prevue?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="whitespace-nowrap px-5 py-4 text-slate-700">{{ $emprunt->date_retour_effective?->format('d/m/Y') ?? '—' }}</td>
                                    <td class="px-5 py-4">
                                        <span class="inline-flex whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $returned ? 'bg-emerald-100 text-emerald-800' : 'bg-blue-100 text-blue-800' }}">
                                            {{ $returned ? 'Returned' : 'Current' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if (!$returned && $emprunt->livre)
                                            <form action="{{ route('emprunts.return', $emprunt) }}" method="POST" onsubmit="return confirm('Return this book?');">
                                                @csrf
                                                <button type="submit" class="rounded-lg border border-slate-300 px-3 py-2 font-medium text-slate-800 hover:bg-slate-100">Return</button>
                                            </form>
                                        @else
                                            <span class="text-slate-500">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="border-t border-slate-200 px-5 py-4">{{ $emprunts->links() }}</div>
            @endif
        </section>
    </div>
</x-app-layout>
