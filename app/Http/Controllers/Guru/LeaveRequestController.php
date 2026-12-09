<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\LeaveRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class LeaveRequestController extends Controller
{
    public function index()
    {
        $leaves = LeaveRequest::where('user_id', auth()->id())
            ->orderByDesc('created_at')
            ->paginate(10);

        return view('pages.guru.leave-request.index', compact('leaves'));
    }

    public function create()
    {
        return view('pages.guru.leave-request.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'jenis_izin' => 'required|in:izin,sakit,cuti',
            'tanggal_mulai' => 'required|date|after_or_equal:today',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'alasan' => 'required|string|min:10|max:500',
            'dokumen' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        $path = null;
        if ($request->hasFile('dokumen')) {
            // M4 Slice 5: simpan di disk local (private) bukan public
            $path = $request->file('dokumen')->store('leave-documents', 'local');
        }

        LeaveRequest::create([
            'user_id' => auth()->id(),
            'jenis_izin' => $validated['jenis_izin'],
            'tanggal_mulai' => $validated['tanggal_mulai'],
            'tanggal_selesai' => $validated['tanggal_selesai'],
            'alasan' => $validated['alasan'],
            'dokumen' => $path,
            'status' => 'pending',
        ]);

        return redirect()->route('guru.leave-request.index')
            ->with('success', 'Pengajuan izin berhasil dikirim');
    }

    public function show(LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->user_id !== auth()->id()) {
            abort(403);
        }

        return view('pages.guru.leave-request.show', compact('leaveRequest'));
    }

    /**
     * Download dokumen pendukung izin.
     * Resolusi disk: local terlebih dahulu, kemudian fallback ke public (legacy).
     */
    public function downloadDokumen(LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->user_id !== auth()->id()) {
            abort(403);
        }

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

    public function destroy(LeaveRequest $leaveRequest)
    {
        if ($leaveRequest->user_id !== auth()->id()) {
            abort(403);
        }

        if ($leaveRequest->status !== 'pending') {
            return back()->with('error', 'Hanya dapat menghapus izin yang masih pending');
        }

        if ($leaveRequest->dokumen) {
            $path = $leaveRequest->dokumen;
            // M4 Slice 5: hapus dari disk manapun yang menyimpan file
            if (Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            } elseif (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }

        $leaveRequest->delete();

        return redirect()->route('guru.leave-request.index')
            ->with('success', 'Pengajuan izin berhasil dihapus');
    }
}
