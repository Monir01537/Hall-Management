<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Complaints</h2>
    </x-slot>

    <div class="py-8">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <nav class="flex flex-wrap gap-2 text-sm" aria-label="Filter by status">
                    @foreach (['active' => 'Not resolved', 'open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved', 'all' => 'All'] as $key => $label)
                        @php($n = match ($key) { 'active' => ($counts['open'] ?? 0) + ($counts['in_progress'] ?? 0), 'all' => $counts->sum(), default => $counts[$key] ?? 0 })
                        <a href="{{ route('admin.complaints.index', ['status' => $key, 'category' => $category]) }}"
                           @if ($status === $key) aria-current="page" @endif
                           class="rounded-md px-3 py-1.5 {{ $status === $key ? 'bg-gray-800 text-white' : 'bg-white text-gray-700 shadow-sm hover:bg-gray-50' }}">
                            {{ $label }} <span class="tabular-nums opacity-70">{{ $n }}</span>
                        </a>
                    @endforeach
                </nav>
                <form method="GET">
                    <input type="hidden" name="status" value="{{ $status }}">
                    <x-select-input name="category" aria-label="Category" onchange="this.form.submit()">
                        <option value="">All categories</option>
                        @foreach (\App\Models\Complaint::CATEGORIES as $c)
                            <option value="{{ $c }}" @selected($category === $c)>{{ ucfirst($c) }}</option>
                        @endforeach
                    </x-select-input>
                </form>
            </div>

            @forelse ($complaints as $complaint)
                <article class="bg-white shadow-sm sm:rounded-lg p-5 text-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="font-medium text-gray-900">
                                #{{ $complaint->id }} · <span class="capitalize">{{ $complaint->category }}</span>
                                <x-badge :value="$complaint->status" class="ms-1" />
                                @if ($complaint->priority === 'high')
                                    <span class="ms-1 text-xs font-medium text-red-600">High priority</span>
                                @endif
                            </p>
                            <p class="text-gray-500">
                                {{ $complaint->student->user->name }} ({{ $complaint->student->student_no }}) · {{ $complaint->created_at->format('d M Y, h:i A') }}
                                @if ($complaint->resolved_at) · resolved {{ $complaint->resolved_at->format('d M Y') }} @endif
                            </p>
                        </div>
                    </div>
                    <p class="mt-2 whitespace-pre-line text-gray-800">{{ $complaint->details }}</p>

                    <form method="POST" action="{{ route('admin.complaints.update', $complaint) }}" class="mt-4 flex flex-wrap items-end gap-3 border-t border-gray-100 pt-4">
                        @csrf @method('PATCH')
                        <div>
                            <label class="block text-xs text-gray-500" for="status_{{ $complaint->id }}">Status</label>
                            <x-select-input id="status_{{ $complaint->id }}" name="status" class="text-sm py-1.5">
                                @foreach (['open' => 'Open', 'in_progress' => 'In progress', 'resolved' => 'Resolved'] as $v => $l)
                                    <option value="{{ $v }}" @selected($complaint->status === $v)>{{ $l }}</option>
                                @endforeach
                            </x-select-input>
                        </div>
                        <div>
                            <label class="block text-xs text-gray-500" for="priority_{{ $complaint->id }}">Priority</label>
                            <x-select-input id="priority_{{ $complaint->id }}" name="priority" class="text-sm py-1.5">
                                @foreach (['low', 'medium', 'high'] as $p)
                                    <option value="{{ $p }}" @selected($complaint->priority === $p)>{{ ucfirst($p) }}</option>
                                @endforeach
                            </x-select-input>
                        </div>
                        <div class="flex-1 min-w-48">
                            <label class="block text-xs text-gray-500" for="note_{{ $complaint->id }}">Note to the student</label>
                            <x-text-input id="note_{{ $complaint->id }}" name="admin_note" class="block w-full text-sm py-1.5" :value="$complaint->admin_note" />
                        </div>
                        <x-secondary-button type="submit">Save</x-secondary-button>
                    </form>
                </article>
            @empty
                <p class="text-sm text-gray-500">No complaints here.</p>
            @endforelse

            {{ $complaints->links() }}
        </div>
    </div>
</x-app-layout>
