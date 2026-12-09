<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class TahunAjaranController extends Controller
{
    // Untuk menampilkan semua data tahun ajaran
    public function index()
    {
        $tahun_ajaran = TahunAjaran::orderBy('tahun_ajaran', 'DESC')->get();
        $title = 'Data Tahun Ajaran';
        return view('pages.admin.tahun-ajaran.index', compact('tahun_ajaran', 'title'));
    }

    // untuk menambah data tahun ajaran
    public function store(Request $request)
    {
        $request->validate([
            'tahun_ajaran' => 'required',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ], [
            'tahun_ajaran.required' => 'Tahun Ajaran harus diisi',
            'tanggal_mulai.date' => 'Tanggal Mulai harus berupa tanggal yang valid',
            'tanggal_selesai.date' => 'Tanggal Selesai harus berupa tanggal yang valid',
            'tanggal_selesai.after_or_equal' => 'Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai',
        ]);

        TahunAjaran::create($request->all());
        return redirect()->back()->with('success', 'Tahun Ajaran berhasil ditambahkan');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tahun_ajaran' => 'required',
            'tanggal_mulai' => 'nullable|date',
            'tanggal_selesai' => 'nullable|date|after_or_equal:tanggal_mulai',
        ], [
            'tahun_ajaran.required' => 'Tahun Ajaran harus diisi',
            'tanggal_mulai.date' => 'Tanggal Mulai harus berupa tanggal yang valid',
            'tanggal_selesai.date' => 'Tanggal Selesai harus berupa tanggal yang valid',
            'tanggal_selesai.after_or_equal' => 'Tanggal Selesai tidak boleh lebih awal dari Tanggal Mulai',
        ]);

        TahunAjaran::findOrFail($id)->update($request->all());
        return redirect()->back()->with('success', 'Tahun Ajaran berhasil diperbarui');
    }

    public function destroy($id)
    {
        TahunAjaran::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Tahun Ajaran berhasil dihapus');
    }
}
