<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class JadwalController extends Controller
{
    public function index(Request $request)
    {
        $title = 'Manajemen Jadwal';
        $tahunAjaranSelected = $request->tahun_ajaran_id;
        $kelasSelected = $request->kelas_id;
        $search = $request->search;

        $query = Jadwal::with(['tahunAjaran', 'kelas', 'guru']);

        if ($tahunAjaranSelected) {
            $query->where('tahun_ajaran_id', $tahunAjaranSelected);
        }

        if ($kelasSelected) {
            $query->where('kelas_id', $kelasSelected);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('guru', fn($subQ) => $subQ->where('name', 'like', "%$search%"))
                    ->orWhere('mata_pelajaran', 'like', "%$search%");
            });
        }

        $jadwal = $query->orderBy('hari')->orderBy('jam_mulai')->paginate(20);
        $tahunAjarans = TahunAjaran::orderBy('id', 'desc')->get();
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $gurus = User::where('role', 'guru')->orderBy('name')->get();

        return view('pages.admin.jadwal.index', compact('jadwal', 'title', 'tahunAjarans', 'kelas', 'gurus', 'tahunAjaranSelected', 'kelasSelected', 'search'));
    }

    public function create()
    {
        $title = 'Tambah Jadwal';
        $tahunAjarans = TahunAjaran::orderBy('id', 'desc')->get();
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $gurus = User::where('role', 'guru')->orderBy('name')->get();

        return view('pages.admin.jadwal.create', compact('title', 'tahunAjarans', 'kelas', 'gurus'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
            'kelas_id' => 'required|exists:kelas,id',
            'guru_id' => 'required|exists:users,id',
            'mata_pelajaran' => 'required|string|max:100',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'ruangan' => 'required|string|max:50',
            'kapasitas' => 'nullable|integer|min:1',
            'semester' => 'required|in:1,2',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'tahun_ajaran_id.required' => 'Tahun Ajaran harus diisi',
            'tahun_ajaran_id.exists' => 'Tahun Ajaran tidak valid',
            'kelas_id.required' => 'Kelas harus diisi',
            'kelas_id.exists' => 'Kelas tidak valid',
            'guru_id.required' => 'Guru harus diisi',
            'guru_id.exists' => 'Guru tidak valid',
            'mata_pelajaran.required' => 'Mata Pelajaran harus diisi',
            'mata_pelajaran.max' => 'Mata Pelajaran maksimal 100 karakter',
            'hari.required' => 'Hari harus diisi',
            'hari.in' => 'Hari harus salah satu dari: Senin, Selasa, Rabu, Kamis, Jumat, Sabtu',
            'jam_mulai.required' => 'Jam Mulai harus diisi',
            'jam_mulai.date_format' => 'Jam Mulai harus format HH:mm',
            'jam_selesai.required' => 'Jam Selesai harus diisi',
            'jam_selesai.date_format' => 'Jam Selesai harus format HH:mm',
            'jam_selesai.after' => 'Jam Selesai harus setelah Jam Mulai',
            'ruangan.required' => 'Ruangan harus diisi',
            'ruangan.max' => 'Ruangan maksimal 50 karakter',
            'kapasitas.integer' => 'Kapasitas harus berupa angka',
            'kapasitas.min' => 'Kapasitas minimal 1',
            'semester.required' => 'Semester harus diisi',
            'semester.in' => 'Semester harus 1 atau 2',
            'keterangan.max' => 'Keterangan maksimal 500 karakter',
        ]);

        Jadwal::create($validated);

        return redirect()->route('jadwal.index')
            ->with('success', 'Jadwal berhasil ditambahkan');
    }

    public function edit(string $id)
    {
        $title = 'Edit Jadwal';
        $jadwal = Jadwal::findOrFail($id);
        $tahunAjarans = TahunAjaran::orderBy('id', 'desc')->get();
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $gurus = User::where('role', 'guru')->orderBy('name')->get();

        return view('pages.admin.jadwal.edit', compact('title', 'jadwal', 'tahunAjarans', 'kelas', 'gurus'));
    }

    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'tahun_ajaran_id' => 'required|exists:tahun_ajaran,id',
            'kelas_id' => 'required|exists:kelas,id',
            'guru_id' => 'required|exists:users,id',
            'mata_pelajaran' => 'required|string|max:100',
            'hari' => 'required|in:Senin,Selasa,Rabu,Kamis,Jumat,Sabtu',
            'jam_mulai' => 'required|date_format:H:i',
            'jam_selesai' => 'required|date_format:H:i|after:jam_mulai',
            'ruangan' => 'required|string|max:50',
            'kapasitas' => 'nullable|integer|min:1',
            'semester' => 'required|in:1,2',
            'keterangan' => 'nullable|string|max:500',
        ], [
            'tahun_ajaran_id.required' => 'Tahun Ajaran harus diisi',
            'tahun_ajaran_id.exists' => 'Tahun Ajaran tidak valid',
            'kelas_id.required' => 'Kelas harus diisi',
            'kelas_id.exists' => 'Kelas tidak valid',
            'guru_id.required' => 'Guru harus diisi',
            'guru_id.exists' => 'Guru tidak valid',
            'mata_pelajaran.required' => 'Mata Pelajaran harus diisi',
            'mata_pelajaran.max' => 'Mata Pelajaran maksimal 100 karakter',
            'hari.required' => 'Hari harus diisi',
            'hari.in' => 'Hari harus salah satu dari: Senin, Selasa, Rabu, Kamis, Jumat, Sabtu',
            'jam_mulai.required' => 'Jam Mulai harus diisi',
            'jam_mulai.date_format' => 'Jam Mulai harus format HH:mm',
            'jam_selesai.required' => 'Jam Selesai harus diisi',
            'jam_selesai.date_format' => 'Jam Selesai harus format HH:mm',
            'jam_selesai.after' => 'Jam Selesai harus setelah Jam Mulai',
            'ruangan.required' => 'Ruangan harus diisi',
            'ruangan.max' => 'Ruangan maksimal 50 karakter',
            'kapasitas.integer' => 'Kapasitas harus berupa angka',
            'kapasitas.min' => 'Kapasitas minimal 1',
            'semester.required' => 'Semester harus diisi',
            'semester.in' => 'Semester harus 1 atau 2',
            'keterangan.max' => 'Keterangan maksimal 500 karakter',
        ]);

        Jadwal::findOrFail($id)->update($validated);

        return redirect()->route('jadwal.index')
            ->with('success', 'Jadwal berhasil diperbarui');
    }

    public function destroy(string $id)
    {
        Jadwal::findOrFail($id)->delete();

        return redirect()->back()
            ->with('success', 'Jadwal berhasil dihapus');
    }

    public function exportPdf(Request $request)
    {
        $tahunAjaranId = $request->tahun_ajaran_id;
        $kelasId = $request->kelas_id;

        $query = Jadwal::with(['tahunAjaran', 'kelas', 'guru']);

        if ($tahunAjaranId) {
            $query->where('tahun_ajaran_id', $tahunAjaranId);
        }

        if ($kelasId) {
            $query->where('kelas_id', $kelasId);
        }

        $jadwal = $query->orderBy('hari')->orderBy('jam_mulai')->get();
        $tahunAjaran = $tahunAjaranId ? TahunAjaran::find($tahunAjaranId) : null;
        $kelas = $kelasId ? Kelas::find($kelasId) : null;

        $pdf = Pdf::loadView('pages.admin.jadwal.export-pdf', [
            'jadwal' => $jadwal,
            'tahunAjaran' => $tahunAjaran,
            'kelas' => $kelas,
        ]);

        $fileName = 'jadwal-' . ($tahunAjaran ? $tahunAjaran->tahun_ajaran : 'semua') . '-' . date('Y-m-d-His') . '.pdf';

        return $pdf->download($fileName);
    }

    public function exportExcel(Request $request)
    {
        $tahunAjaranId = $request->tahun_ajaran_id;
        $kelasId = $request->kelas_id;

        $query = Jadwal::with(['tahunAjaran', 'kelas', 'guru']);

        if ($tahunAjaranId) {
            $query->where('tahun_ajaran_id', $tahunAjaranId);
        }

        if ($kelasId) {
            $query->where('kelas_id', $kelasId);
        }

        $jadwal = $query->orderBy('hari')->orderBy('jam_mulai')->get();

        $headers = ['No.', 'Tahun Ajaran', 'Kelas', 'Guru', 'Mata Pelajaran', 'Hari', 'Jam Mulai', 'Jam Selesai', 'Ruangan', 'Kapasitas', 'Semester'];
        $data = [];

        foreach ($jadwal as $index => $item) {
            $data[] = [
                $index + 1,
                $item->tahunAjaran->tahun_ajaran,
                $item->kelas->nama_kelas,
                $item->guru->name,
                $item->mata_pelajaran,
                $item->hari,
                $item->jam_mulai,
                $item->jam_selesai,
                $item->ruangan,
                $item->kapasitas,
                $item->semester,
            ];
        }

        $csv = "\"" . implode("\",\"", $headers) . "\"\n";
        foreach ($data as $row) {
            $csv .= "\"" . implode("\",\"", $row) . "\"\n";
        }

        $fileName = 'jadwal-' . date('Y-m-d-His') . '.csv';

        return response($csv)
            ->header('Content-Type', 'text/csv; charset=utf-8')
            ->header('Content-Disposition', "attachment; filename=\"$fileName\"");
    }
}
