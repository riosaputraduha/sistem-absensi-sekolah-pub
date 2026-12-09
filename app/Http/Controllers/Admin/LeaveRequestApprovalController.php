<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LeaveRequestApprovalController extends Controller
{
    public function index(Request $request)
    {
        $query = LeaveRequest::with('user', 'approver');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('jenis_izin')) {
            $query->where('jenis_izin', $request->jenis_izin);
        }

        $leaves = $query->orderByDesc('created_at')->paginate(15);

        return view('pages.admin.leave-request.index', compact('leaves'));
    }

    public function show(LeaveRequest $leaveRequest)
    {
        return view('pages.admin.leave-request.show', compact('leaveRequest'));
    }

    /**
     * Download dokumen pendukung izin (admin/principal).
     * Resolusi disk: local terlebih dahulu, kemudian fallback ke public (legacy).
     */
    public function downloadDokumen(LeaveRequest $leaveRequest)
    {
        if (! $leaveRequest->dokumen) {
            abort(404);
        }

        $path = $leaveRequest->dokumen;

        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->download($path, basename($path));
        }

        if (Storage::disk('public')->exists($path)) {
            return Storage::disk('public')->download($path, basename($path));
        }

        abort(404);
    }

    public function approve(Request $request, LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Hanya dapat menyetujui izin yang masih pending');
        }

        $leaveRequest->update([
            'status' => 'approved',
            'approved_by' => auth()->id(),
            'decided_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan izin telah disetujui');
    }

    public function reject(Request $request, LeaveRequest $leaveRequest)
    {
        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Hanya dapat menolak izin yang masih pending');
        }

        $leaveRequest->update([
            'status' => 'rejected',
            'approved_by' => auth()->id(),
            'rejection_reason' => $validated['rejection_reason'] ?? null,
            'decided_at' => now(),
        ]);

        return back()->with('success', 'Pengajuan izin telah ditolak');
    }
}
