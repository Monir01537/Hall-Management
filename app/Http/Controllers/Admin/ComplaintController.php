<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Complaint;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ComplaintController extends Controller
{
    public function index(Request $request): View
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['active', 'open', 'in_progress', 'resolved', 'all'])],
            'category' => ['nullable', Rule::in(Complaint::CATEGORIES)],
        ]);
        $status = $data['status'] ?? 'active';
        $category = $data['category'] ?? null;

        $complaints = Complaint::with('student.user')
            ->when($status === 'active', fn ($q) => $q->where('status', '<>', 'resolved'))
            ->when(! in_array($status, ['active', 'all']), fn ($q) => $q->where('status', $status))
            ->when($category, fn ($q) => $q->where('category', $category))
            // high priority first, then oldest first (FIELD gives the ENUM a custom order)
            ->orderByRaw("FIELD(priority, 'high', 'medium', 'low')")
            ->orderBy('created_at')
            ->paginate(20)
            ->withQueryString();

        // Number of complaints per status for the filter tabs
        $counts = collect(DB::select('SELECT status, COUNT(*) AS n FROM complaints GROUP BY status'))->pluck('n', 'status');

        return view('admin.complaints.index', compact('complaints', 'status', 'category', 'counts'));
    }

    public function update(Request $request, Complaint $complaint): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'in_progress', 'resolved'])],
            'priority' => ['required', Rule::in(['low', 'medium', 'high'])],
            'admin_note' => ['nullable', 'string', 'max:255'],
        ]);

        // resolved_at is set exactly when the status is 'resolved' (CHECK ck_complaints_resolved)
        $data['resolved_at'] = $data['status'] === 'resolved' ? ($complaint->resolved_at ?? now()) : null;
        $complaint->update($data);

        return back()->with('status', "Complaint #{$complaint->id} updated.");
    }
}
