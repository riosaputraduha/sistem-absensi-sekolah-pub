<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pengaturan;
use Illuminate\Http\Request;

class PengaturanController extends Controller
{
    public function index()
    {
        $title = 'Pengaturan';

        $pengaturan = Pengaturan::firstOrCreate(
            ['id' => 1],
            [
                'nama_sekolah' => 'Sistem Absensi Sekolah',
                'alamat' => '-',
                'jam_masuk' => '07:00',
                'jam_pulang' => '15:00',
            ]
        );

        return view('pages.admin.pengaturan', compact('title', 'pengaturan'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'nama_sekolah' => 'required|string|max:255',
            'alamat' => 'required|string|max:500',
            'jam_masuk' => 'required',
            'jam_pulang' => 'required',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ], [
            'nama_sekolah.required' => 'Nama Sekolah harus diisi',
            'alamat.required' => 'Alamat harus diisi',
            'jam_masuk.required' => 'Jam Masuk harus diisi',
            'jam_pulang.required' => 'Jam Pulang harus diisi',
            'logo.image' => 'Logo harus berupa gambar',
            'logo.mimes' => 'Logo harus berformat JPG, JPEG, PNG, atau WEBP',
            'logo.max' => 'Ukuran logo maksimal 2MB',
        ]);

        $pengaturan = Pengaturan::firstOrCreate(
            ['id' => 1],
            [
                'nama_sekolah' => 'Sistem Absensi Sekolah',
                'alamat' => '-',
                'jam_masuk' => '07:00',
                'jam_pulang' => '15:00',
            ]
        );

        $data = [
            'nama_sekolah' => $validated['nama_sekolah'],
            'alamat' => $validated['alamat'],
            'jam_masuk' => $validated['jam_masuk'],
            'jam_pulang' => $validated['jam_pulang'],
            // Checkbox tidak terkirim saat tidak dicentang, jadi selalu ambil boolean.
            'mode_demo_absensi' => $request->boolean('mode_demo_absensi'),
        ];

        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store('logo', 'public');
        }

        $pengaturan->update($data);

        return redirect()
            ->back()
            ->with('success', 'Pengaturan berhasil diperbarui');
    }
}