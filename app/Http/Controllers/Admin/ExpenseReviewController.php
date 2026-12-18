<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ServiceRequestExpense;
use Illuminate\Http\Request;

class ExpenseReviewController extends Controller
{
    /** Approving and rejecting need expense.approve at change level (Company Admin, Operations Manager and Finance, blueprint 7.7a). */
    private function guard(): void
    {
        abort_unless(\App\Services\Permissions\PermissionLevel::canChange(auth()->user(), 'expense.approve'), 403, 'You cannot review expenses.');
    }

    /** The list is open to anyone who can see the permission. */
    private function viewGuard(): void
    {
        abort_unless(\App\Services\Permissions\PermissionLevel::canView(auth()->user(), 'expense.approve'), 403);
    }

    public function index(Request $request)
    {
        $this->viewGuard();

        $tab = $request->input('tab', 'waiting');
        $search = trim((string) $request->input('q', ''));

        $base = fn() => ServiceRequestExpense::query()
            ->with([
                'serviceRequest:id,sr_number',
                'loggedBy:id,name',
                'category:id,name' . (\Schema::hasColumn('expense_categories', 'is_vendor') ? ',is_vendor' : ''),
                'receipt:id,storage_path,original_name',
            ])
            ->when($search !== '', function ($q) use ($search) {
                $like = '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search) . '%';
                $q->where(function ($w) use ($like) {
                    $w->where('description', 'like', $like)
                      ->orWhereHas('serviceRequest', fn ($r) => $r->where('sr_number', 'like', $like))
                      ->orWhereHas('loggedBy', fn ($u) => $u->where('name', 'like', $like))
                      ->orWhereHas('category', fn ($c) => $c->where('name', 'like', $like));
                });
            })
            ->orderByDesc('id');

        $items = match ($tab) {
            'approved' => $base()->where('approval_status', 'approved')->get(),
            'rejected' => $base()->where('approval_status', 'rejected')->get(),
            'all'      => $base()->get(),
            default    => $base()->where('approval_status', 'pending')->get(),
        };

        $counts = [
            'waiting'  => ServiceRequestExpense::where('approval_status', 'pending')->count(),
            'approved' => ServiceRequestExpense::where('approval_status', 'approved')->count(),
            'rejected' => ServiceRequestExpense::where('approval_status', 'rejected')->count(),
            'all'      => ServiceRequestExpense::count(),
        ];

        $stats = [
            'pending_amount'     => (float) ServiceRequestExpense::where('approval_status', 'pending')->sum('total_amount'),
            'approved_this_month' => ServiceRequestExpense::where('approval_status', 'approved')
                ->where('approved_at', '>=', now()->startOfMonth())->count(),
        ];

        return view('admin.expenses-review.index', compact('items', 'tab', 'counts', 'search', 'stats'));
    }

    public function approve(Request $request, ServiceRequestExpense $expense)
    {
        $this->guard();

        $expense->update([
            'approval_status'     => 'approved',
            'approved_by_user_id' => auth()->id(),
            'approved_at'         => now(),
            'rejected_by_user_id' => null,
            'rejected_at'         => null,
            'rejected_reason'     => null,
        ]);

        return back()->with('success', 'Expense approved.');
    }

    public function reject(Request $request, ServiceRequestExpense $expense)
    {
        $this->guard();

        $data = $request->validate([
            'reason' => 'required|string|max:500',
        ], [
            'reason.required' => 'Please give a reason for rejecting this expense.',
        ]);

        $expense->update([
            'approval_status'     => 'rejected',
            'rejected_by_user_id' => auth()->id(),
            'rejected_at'         => now(),
            'rejected_reason'     => $data['reason'],
            'approved_by_user_id' => null,
            'approved_at'         => null,
        ]);

        return back()->with('success', 'Expense rejected.');
    }
}