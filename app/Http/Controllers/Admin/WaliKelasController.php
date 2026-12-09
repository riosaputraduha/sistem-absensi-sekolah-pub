<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\WaliKelas;
use App\Models\Teacher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;

class WaliKelasController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $wali_kelas = WaliKelas::orderBy('nama', 'ASC')->get();
        $title = 'Data Wali Kelas';
        return view('pages.admin.wali-kelas.index', compact('wali_kelas', 'title'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $title = 'Tambah Wali Kelas';
        return view('pages.admin.wali-kelas.create', compact('title'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nip' => 'required|unique:wali_kelas,nip|unique:teachers,nip',
            'nama' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required',
            'alamat' => 'required',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|min:8',
        ], [
            'nip.required' => 'NIP harus diisi',
            'nip.unique' => 'NIP sudah terdaftar',
            'nama.required' => 'Nama Lengkap harus diisi',
            'tempat_lahir.required' => 'Tempat Lahir harus diisi',
            'tanggal_lahir.required' => 'Tanggal Lahir harus diisi',
            'alamat.required' => 'Alamat harus diisi',
            'email.required' => 'Email harus diisi',
            'email.email' => 'Format email tidak valid',
            'email.unique' => 'Email sudah terdaftar',
            'password.required' => 'Password harus diisi',
            'password.min' => 'Password minimal 8 karakter',
        ]);

        DB::transaction(function () use ($validated) {
            $user = User::create([
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => 'guru',
            ]);

            $user->assignRole('teacher');

            WaliKelas::create([
                'user_id' => $user->id,
                'nip' => $validated['nip'],
                'nama' => $validated['nama'],
                'tempat_lahir' => $validated['tempat_lahir'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'alamat' => $validated['alamat'],
            ]);

            Teacher::create([
                'user_id' => $user->id,
                'nip' => $validated['nip'],
                'nama' => $validated['nama'],
                'tempat_lahir' => $validated['tempat_lahir'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'alamat' => $validated['alamat'],
            ]);
        });

        return redirect()->route('wali-kelas.index')
            ->with('success', 'Data Wali Kelas berhasil ditambahkan');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $title = 'Edit Wali Kelas';
        $wali_kelas = WaliKelas::findOrFail($id);
        return view('pages.admin.wali-kelas.edit', compact('title', 'wali_kelas'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $wali_kelas = WaliKelas::findOrFail($id);

        $validated = $request->validate([
            'nip' => 'required|unique:wali_kelas,nip,' . $id,
            'nama' => 'required',
            'tempat_lahir' => 'required',
            'tanggal_lahir' => 'required',
            'alamat' => 'required',
            'email' => 'required|email|unique:users,email,' . $wali_kelas->user_id,
            'password' => 'nullable|min:8',
        ]);

        DB::transaction(function () use ($validated, $wali_kelas) {
            $user = User::findOrFail($wali_kelas->user_id);

            $userData = [
                'name' => $validated['nama'],
                'email' => $validated['email'],
                'role' => 'guru',
            ];

            if (!empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $user->update($userData);

            if (!$user->hasRole('teacher')) {
                $user->assignRole('teacher');
            }

            $wali_kelas->update([
                'nip' => $validated['nip'],
                'nama' => $validated['nama'],
                'tempat_lahir' => $validated['tempat_lahir'],
                'tanggal_lahir' => $validated['tanggal_lahir'],
                'alamat' => $validated['alamat'],
            ]);

            Teacher::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nip' => $validated['nip'],
                    'nama' => $validated['nama'],
                    'tempat_lahir' => $validated['tempat_lahir'],
                    'tanggal_lahir' => $validated['tanggal_lahir'],
                    'alamat' => $validated['alamat'],
                ]
            );
        });

        return redirect()->route('wali-kelas.index')
            ->with('success', 'Data Wali Kelas berhasil diperbarui');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        WaliKelas::findOrFail($id)->delete();
        return redirect()->back()->with('success', 'Wali Kelas berhasil dihapus');
    }
}
