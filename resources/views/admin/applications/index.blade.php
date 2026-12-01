<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Seat applications</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">

            <nav class="flex gap-2 text-sm" aria-label="Filter by status">
                @foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label)
                    @php($n = $key === 'all' ? $counts->sum() : ($counts[$key] ?? 0))
                    <a href="{{ route('admin.applications.index', ['status' => $key]) }}"
                       @if ($status === $key) aria-current="page" @endif
                       class="rounded-md px-3 py-1.5 {{ $status === $key ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 shadow-sm hover:bg-gray-50' }}">
                        {{ $label }} <span class="tabular-nums opacity-70">{{ $n }}</span>
                    </a>
                @endforeach
            </nav>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                @if ($applications->isEmpty())
                    <p class="p-6 text-sm text-gray-500">No {{ $status === 'all' ? '' : $status }} applications.</p>
                @else
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-50 text-left text-gray-500">
                            <tr>
                                <th class="px-5 py-3 font-medium">Applied</th>
                                <th class="px-5 py-3 font-medium">Student</th>
                                <th class="px-5 py-3 font-medium">Dept</th>
                                <th class="px-5 py-3 font-medium">Hall</th>
                                <th class="px-5 py-3 font-medium">Status</th>
                                <th class="px-5 py-3"><span class="sr-only">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach ($applications as $application)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-5 py-3 text-gray-600 whitespace-nowrap">{{ $application->created_at->format('d M Y') }}</td>
                                    <td class="px-5 py-3">
                                        <p class="font-medium text-gray-900">{{ $application->student->user->name }}</p>
                                        <p class="text-xs text-gray-500">{{ $application->student->student_no }} · {{ $application->student->session }}</p>
                                    </td>
                                    <td class="px-5 py-3">{{ $application->student->department->code }}</td>
                                    <td class="px-5 py-3">{{ $application->hall->name }}</td>
                                    <td class="px-5 py-3"><x-badge :value="$application->status" /></td>
                                    <td class="px-5 py-3 text-right">
                                        <a href="{{ route('admin.applications.show', $application) }}" class="font-medium text-indigo-700 hover:underline">
                                            {{ $application->status === 'pending' ? 'Review' : 'View' }}
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>

            {{ $applications->links() }}
        </div>
    </div>
</x-app-layout>
