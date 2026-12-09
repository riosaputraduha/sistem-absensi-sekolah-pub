<?php

namespace Database\Seeders;

use App\Models\Absensi;
use App\Models\AcademicCalendar;
use App\Models\Jadwal;
use App\Models\Kelas;
use App\Models\LeaveRequest;
use App\Models\Pengaturan;
use App\Models\Siswa;
use App\Models\TahunAjaran;
use App\Models\Teacher;
use App\Models\TeacherAttendance;
use App\Models\User;
use App\Models\WaliKelas;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

/**
 * Data semester Ganjil 2026/2027 untuk Sekolah Demo Nusantara.
 *
 * Tujuan: mengisi satu semester penuh (Juli-Desember 2026) supaya halaman
 * SPK Pemilihan Guru Terbaik (principal/decision-support) punya data yang
 * bisa dibandingkan antarguru, bukan sekadar beberapa hari.
 *
 * Catatan desain yang penting untuk SPK:
 * - Setiap guru punya jadwal di kelima hari kerja (Senin-Jumat). Penyebut C1
 *   dan C3 dihitung dari hari jadwal, jadi kalau guru A mengajar 5 hari dan
 *   guru B 3 hari, skornya tidak sebanding. Dengan 5 hari untuk semua,
 *   perbedaan C1 murni berasal dari absensi.
 * - Baris teacher_attendances dibuat HANYA pada hari sekolah aktif yang juga
 *   hari mengajar guru. Model check-in harian membuat satu baris per
 *   (teacher_id, tanggal), jadi kalau diisi tiap hari kerja sementara jadwal
 *   lebih sedikit, C1 bisa melebihi 100%.
 * - Absensi siswa adalah data per kelas per tanggal (bukan per guru), jadi C3
 *   secara alami menggambarkan kedisiplinan input tingkat kelas.
 *
 * Semua angka dihasilkan deterministik dari crc32(kunci). Menjalankan ulang
 * seeder ini menghasilkan data yang sama persis.
 *
 * Jalankan dengan:
 *   php artisan db:seed --class=SemesterGanjil2026Seeder
 */
class SemesterGanjil2026Seeder extends Seeder
{
    /** Password untuk akun guru yang BARU dibuat. Akun yang sudah ada tidak disentuh. */
    private const PASSWORD_BARU = 'password';

    /** Ubah ke true hanya kalau memang ingin menimpa password akun guru yang sudah ada. */
    private const RESET_PASSWORD_AKUN_LAMA = false;

    private const TAHUN_AJARAN  = '2026/2027';
    private const SEMESTER      = 'Ganjil';
    private const ENUM_SEMESTER = '1'; // kolom jadwals.semester: '1' atau '2'

    /** Akun kepala sekolah yang dicatat sebagai penyetuju izin/cuti. */
    private const EMAIL_KEPALA = 'kepala@sekolah-demo.test';

    private const MULAI   = '2026-07-13'; // Senin, hari pertama tahun ajaran
    private const SELESAI = '2026-12-18'; // pembagian rapor semester ganjil

    private const HARI_SEKOLAH = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

    /** Mata pelajaran yang dipegang wali kelas pada jam ke-1 dan ke-2. */
    private const MAPEL_WALI = ['Matematika', 'Bahasa Indonesia', 'IPAS', 'PPKn', 'PLBJ'];

    /** Guru yang selain menjadi wali kelas juga mengajar mapel di kelas lain. */
    private const GURU_MAPEL = [
        'nur.latifah@sekolah-demo.test'     => 'Pendidikan Agama Islam',
        'rizal.maulana@sekolah-demo.test'   => 'PJOK',
        'dewi.kurnia@sekolah-demo.test'     => 'Seni Budaya',
        'fitri.handayani@sekolah-demo.test' => 'Bahasa Inggris',
    ];

    /**
     * Satu entri = satu kelas beserta wali kelasnya.
     *
     * Pasangan kelas-wali di bawah SENGAJA dibuat sama dengan akun dan kelas yang
     * sudah ada di database (Candra = I A, Siti = I B, Ahmad = II A, Nur = II B,
     * Budi = III A, Dewi = IV A, Rizal = V A, Fitri = VI A). Kalau diubah, seeder
     * akan menukar wali kelas antarrombel yang sudah berjalan.
     *
     * absen_permil  : peluang guru tidak masuk per 1000 hari sekolah
     * telat_permil  : peluang guru terlambat per 1000 hari hadir
     * gap_permil    : peluang absensi siswa kelas ini tidak diisi sama sekali
     *
     * Angka-angka ini yang membuat ranking SPK punya sebaran wajar: ada guru
     * dengan kehadiran hampir sempurna, ada yang sering terlambat, dan ada
     * kelas yang input absensinya bolong.
     */
    private const KELAS_PROFIL = [
        'Kelas I A' => [
            'wali' => 'candra@sekolah-demo.test', 'nip' => '198701012025011001',
            'nama' => 'Candra Yamin', 'jk' => 'L', 'tempat' => 'Jakarta', 'lahir' => '1987-01-01',
            'telepon' => '081234560001', 'mapel' => 'Guru Kelas',
            'absen_permil' => 0, 'telat_permil' => 30, 'gap_permil' => 0,
        ],
        'Kelas I B' => [
            'wali' => 'siti.aminah@sekolah-demo.test', 'nip' => '198804122025012002',
            'nama' => 'Siti Aminah', 'jk' => 'P', 'tempat' => 'Jakarta', 'lahir' => '1988-04-12',
            'telepon' => '081234560002', 'mapel' => 'Bahasa Indonesia',
            'absen_permil' => 15, 'telat_permil' => 10, 'gap_permil' => 0,
        ],
        'Kelas II A' => [
            'wali' => 'ahmad.fauzi@sekolah-demo.test', 'nip' => '198506182025011003',
            'nama' => 'Ahmad Fauzi', 'jk' => 'L', 'tempat' => 'Jakarta', 'lahir' => '1985-06-18',
            'telepon' => '081234560003', 'mapel' => 'Matematika',
            'absen_permil' => 80, 'telat_permil' => 120, 'gap_permil' => 60,
        ],
        'Kelas II B' => [
            'wali' => 'nur.latifah@sekolah-demo.test', 'nip' => '199002102025012004',
            'nama' => 'Nur Latifah', 'jk' => 'P', 'tempat' => 'Jakarta', 'lahir' => '1990-02-10',
            'telepon' => '081234560004', 'mapel' => 'Pendidikan Agama Islam',
            'absen_permil' => 50, 'telat_permil' => 60, 'gap_permil' => 0,
        ],
        'Kelas III A' => [
            'wali' => 'budi.santoso@sekolah-demo.test', 'nip' => '198911242025011005',
            'nama' => 'Budi Santoso', 'jk' => 'L', 'tempat' => 'Jakarta', 'lahir' => '1989-11-24',
            'telepon' => '081234560005', 'mapel' => 'IPAS',
            'absen_permil' => 120, 'telat_permil' => 90, 'gap_permil' => 100,
        ],
        'Kelas IV A' => [
            'wali' => 'dewi.kurnia@sekolah-demo.test', 'nip' => '199104082025012006',
            'nama' => 'Dewi Kurnia', 'jk' => 'P', 'tempat' => 'Jakarta', 'lahir' => '1991-04-08',
            'telepon' => '081234560006', 'mapel' => 'Seni Budaya',
            'absen_permil' => 30, 'telat_permil' => 40, 'gap_permil' => 0,
        ],
        'Kelas V A' => [
            'wali' => 'rizal.maulana@sekolah-demo.test', 'nip' => '198708152025011007',
            'nama' => 'Rizal Maulana', 'jk' => 'L', 'tempat' => 'Jakarta', 'lahir' => '1987-08-15',
            'telepon' => '081234560007', 'mapel' => 'PJOK',
            'absen_permil' => 100, 'telat_permil' => 150, 'gap_permil' => 40,
        ],
        'Kelas VI A' => [
            'wali' => 'fitri.handayani@sekolah-demo.test', 'nip' => '199203192025012008',
            'nama' => 'Fitri Handayani', 'jk' => 'P', 'tempat' => 'Jakarta', 'lahir' => '1992-03-19',
            'telepon' => '081234560008', 'mapel' => 'Bahasa Inggris',
            'absen_permil' => 10, 'telat_permil' => 20, 'gap_permil' => 0,
        ],
    ];

    /** Rencana izin/cuti. Yang approved dipakai juga saat membuat absensi guru. */
    private const IZIN = [
        ['email' => 'ahmad.fauzi@sekolah-demo.test', 'jenis' => 'sakit', 'mulai' => '2026-09-14', 'selesai' => '2026-09-15', 'status' => 'approved', 'alasan' => 'Demam dan radang tenggorokan, istirahat sesuai anjuran dokter.'],
        ['email' => 'fitri.handayani@sekolah-demo.test', 'jenis' => 'izin', 'mulai' => '2026-09-21', 'selesai' => '2026-09-21', 'status' => 'approved', 'alasan' => 'Kontrol kesehatan rutin di rumah sakit.'],
        ['email' => 'budi.santoso@sekolah-demo.test', 'jenis' => 'cuti', 'mulai' => '2026-10-05', 'selesai' => '2026-10-07', 'status' => 'approved', 'alasan' => 'Cuti keperluan keluarga di luar kota.'],
        ['email' => 'nur.latifah@sekolah-demo.test', 'jenis' => 'izin', 'mulai' => '2026-11-09', 'selesai' => '2026-11-09', 'status' => 'approved', 'alasan' => 'Menghadiri acara keluarga besar.'],
        ['email' => 'dewi.kurnia@sekolah-demo.test', 'jenis' => 'cuti', 'mulai' => '2026-10-19', 'selesai' => '2026-10-21', 'status' => 'rejected', 'alasan' => 'Acara keluarga di Bandung.', 'rejection_reason' => 'Bertepatan dengan Penilaian Tengah Semester; mohon ajukan di luar pekan ujian.'],
        ['email' => 'rizal.maulana@sekolah-demo.test', 'jenis' => 'izin', 'mulai' => '2026-12-14', 'selesai' => '2026-12-15', 'status' => 'pending', 'alasan' => 'Mengurus administrasi kepesertaan di kantor kecamatan.'],
        ['email' => 'siti.aminah@sekolah-demo.test', 'jenis' => 'izin', 'mulai' => '2026-08-10', 'selesai' => '2026-08-10', 'status' => 'rejected', 'alasan' => 'Keperluan pribadi.', 'rejection_reason' => 'Bertepatan dengan hari pertama pekan Maulid; ajukan ulang dengan surat keterangan.'],
    ];

    /** Kalender pendidikan semester ganjil. */
    private const KALENDER = [
        ['nama_event' => 'Masa Pengenalan Lingkungan Sekolah (MPLS)', 'tipe' => 'kegiatan', 'mulai' => '2026-07-13', 'selesai' => '2026-07-15', 'keterangan' => 'Orientasi peserta didik baru.'],
        ['nama_event' => 'HUT Kemerdekaan Republik Indonesia', 'tipe' => 'libur', 'mulai' => '2026-08-17', 'selesai' => '2026-08-17', 'keterangan' => 'Libur nasional.'],
        ['nama_event' => 'Maulid Nabi Muhammad SAW', 'tipe' => 'libur', 'mulai' => '2026-08-25', 'selesai' => '2026-08-25', 'keterangan' => 'Perkiraan tanggal; sesuaikan dengan SKB 3 Menteri.'],
        ['nama_event' => 'Penilaian Tengah Semester Ganjil', 'tipe' => 'ujian', 'mulai' => '2026-09-21', 'selesai' => '2026-09-25', 'keterangan' => 'Pekan ujian, jam pelajaran tetap berjalan sesuai jadwal ujian.'],
        ['nama_event' => 'Peringatan Bulan Bahasa', 'tipe' => 'kegiatan', 'mulai' => '2026-10-28', 'selesai' => '2026-10-28', 'keterangan' => 'Lomba pidato, puisi, dan mading antarkelas.'],
        ['nama_event' => 'Hari Guru Nasional', 'tipe' => 'kegiatan', 'mulai' => '2026-11-25', 'selesai' => '2026-11-25', 'keterangan' => 'Upacara dan pentas seni siswa.'],
        ['nama_event' => 'Penilaian Akhir Semester Ganjil', 'tipe' => 'ujian', 'mulai' => '2026-12-01', 'selesai' => '2026-12-11', 'keterangan' => 'Pekan ujian akhir semester.'],
        ['nama_event' => 'Pembagian Rapor Semester Ganjil', 'tipe' => 'kegiatan', 'mulai' => '2026-12-18', 'selesai' => '2026-12-18', 'keterangan' => 'Penyerahan rapor kepada orang tua/wali.'],
        ['nama_event' => 'Libur Semester Ganjil', 'tipe' => 'libur', 'mulai' => '2026-12-21', 'selesai' => '2026-12-31', 'keterangan' => 'Libur akhir semester ganjil.'],
    ];

    /** Nama depan laki-laki. */
    private const NAMA_L = [
        'Ahmad', 'Muhammad', 'Rizky', 'Fajar', 'Dimas', 'Bagas', 'Rangga', 'Alif',
        'Hafiz', 'Farhan', 'Naufal', 'Raka', 'Aditya', 'Bayu', 'Gilang', 'Yusuf',
        'Zaki', 'Arkan', 'Rafi', 'Daffa', 'Fikri', 'Ghani', 'Haikal', 'Irfan',
        'Rayyan', 'Satria', 'Tegar', 'Bintang', 'Danu', 'Reza',
    ];

    /** Nama depan perempuan. */
    private const NAMA_P = [
        'Aisyah', 'Naila', 'Zahra', 'Almira', 'Khalisa', 'Salma', 'Nazwa', 'Syifa',
        'Nabila', 'Aqila', 'Bunga', 'Citra', 'Dewi', 'Elsa', 'Fitri', 'Gita',
        'Hana', 'Intan', 'Jasmine', 'Kirana', 'Larasati', 'Maharani', 'Nadia', 'Putri',
        'Qonita', 'Sabrina', 'Tsania', 'Vina', 'Winda', 'Zaskia',
    ];

    /**
     * Marga/name belakang. Hanya yang netral gender, supaya tidak muncul
     * "Bapak Lestari" atau "Ibu Pratama" saat dirangkai dengan nama orang tua.
     */
    private const NAMA_BELAKANG = [
        'Pratama', 'Nugroho', 'Saputra', 'Maulana', 'Firmansyah', 'Ramadhan',
        'Alfarizi', 'Hidayat', 'Setiawan', 'Wicaksono', 'Kurniawan', 'Wijaya',
        'Susanto', 'Handoko', 'Prasetyo', 'Siregar', 'Halim', 'Gunawan',
        'Suryana', 'Ardiansyah', 'Hutapea', 'Nasution', 'Lubis', 'Simanjuntak',
    ];

    private const NAMA_AYAH = [
        'Sutrisno', 'Bambang', 'Joko', 'Hendra', 'Agus', 'Dedi', 'Yudi', 'Slamet',
        'Wahyu', 'Eko', 'Asep', 'Iwan', 'Rudi', 'Hartono', 'Gunadi', 'Suryadi',
        'Mulyadi', 'Triyono', 'Samsul', 'Bahar',
    ];

    private const NAMA_IBU = [
        'Ratna', 'Sri', 'Yuni', 'Endang', 'Lilis', 'Wati', 'Rina', 'Sari',
        'Ani', 'Dwi', 'Ningsih', 'Sumarni', 'Rohmah', 'Fitriyani', 'Yuliana',
        'Kristin', 'Melati', 'Susanti', 'Hartini', 'Puspita',
    ];

    /** Dominan Jakarta, sebagian kecil luar kota. */
    private const TEMPAT_LAHIR = [
        'Jakarta', 'Jakarta', 'Jakarta', 'Jakarta', 'Jakarta', 'Jakarta',
        'Jakarta', 'Jakarta', 'Jakarta', 'Jakarta',
        'Bogor', 'Depok', 'Tangerang', 'Bekasi', 'Cirebon', 'Bandung',
        'Semarang', 'Solo', 'Medan', 'Padang', 'Palembang', 'Surabaya',
    ];

    /** Jalan fiktif untuk data demo. */
    private const JALAN = [
        'Jl. Pendidikan', 'Jl. Melati', 'Jl. Mawar', 'Jl. Anggrek',
        'Jl. Kenanga', 'Jl. Cempaka', 'Jl. Flamboyan', 'Jl. Dahlia',
    ];

    private const PREFIX_HP = [
        '0812', '0813', '0821', '0822', '0851', '0856', '0857', '0858',
        '0877', '0878', '0881', '0882', '0895', '0896', '0898', '0899',
    ];

    private const SISWA_PER_KELAS = 28;

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('SemesterGanjil2026Seeder tidak boleh dijalankan di lingkungan produksi.');
        }

        if (!$this->konfirmasi()) {
            return;
        }

        $mulai   = Carbon::parse(self::MULAI, 'Asia/Jakarta')->startOfDay();
        $selesai = Carbon::parse(self::SELESAI, 'Asia/Jakarta')->startOfDay();
        $hariIni = Carbon::today('Asia/Jakarta');

        // Jangan membuat absensi untuk hari yang belum terjadi.
        if ($hariIni->lt($selesai)) {
            $selesai = $hariIni->copy();
        }

        $tahunAjaran = $this->tahunAjaran();
        $this->siapkanRole();

        DB::transaction(function () use ($tahunAjaran, $mulai, $selesai) {
            $this->bersihkan($tahunAjaran, $mulai, $selesai);
            $this->seedPengaturan();
            $this->seedKalender($tahunAjaran);

            $guru   = $this->seedAkunGuru();
            $wali   = $this->seedWaliKelas($guru);
            $kelas  = $this->seedKelas($tahunAjaran, $wali, $guru);

            $this->seedSiswa($kelas);
            $this->seedJadwal($tahunAjaran, $kelas, $guru);

            $izin = $this->seedIzin($guru);

            $hariAktif = $this->hariAktif($mulai, $selesai);
            $this->seedAbsensiGuru($guru, $hariAktif, $izin);
            $this->seedAbsensiSiswa($kelas, $hariAktif);
        });

        $this->laporan($tahunAjaran, $mulai, $selesai);
    }

    private function konfirmasi(): bool
    {
        if (!app()->environment('production') || $this->command === null) {
            return true;
        }

        $lanjut = $this->command->confirm(
            'Seeder ini MENGHAPUS absensi, jadwal, kalender, dan izin 2026/2027 Ganjil lalu membuat ulang. Lanjut?',
            false
        );

        if (!$lanjut) {
            $this->command->warn('Dibatalkan.');
        }

        return $lanjut;
    }

    private function tahunAjaran(): TahunAjaran
    {
        return TahunAjaran::updateOrCreate(
            ['tahun_ajaran' => self::TAHUN_AJARAN, 'semester' => self::SEMESTER],
            [
                'tahun_ajaran'   => self::TAHUN_AJARAN,
                'semester'       => self::SEMESTER,
                // Rentang masa aktif: dipakai SPK untuk memangkas periode agar
                // hari sebelum tahun ajaran dibuka / sesudahnya ditutup tidak
                // menjadi penyebut C1 dan C3.
                'tanggal_mulai'  => self::MULAI,
                'tanggal_selesai'=> self::SELESAI,
            ]
        );
    }

    /** Role Spatie diperlukan middleware admin/principal/teacher. */
    private function siapkanRole(): void
    {
        if (!class_exists(\Spatie\Permission\Models\Role::class)) {
            return;
        }

        foreach (['admin', 'teacher', 'principal'] as $nama) {
            \Spatie\Permission\Models\Role::firstOrCreate([
                'name'       => $nama,
                'guard_name' => 'web',
            ]);
        }
    }

    /**
     * Hapus data semester ini saja. Akun, guru, dan kelas tidak dihapus,
     * hanya isinya yang dibangun ulang.
     */
    private function bersihkan(TahunAjaran $tahunAjaran, Carbon $mulai, Carbon $selesai): void
    {
        $kelasIds = Kelas::where('tahun_ajaran_id', $tahunAjaran->id)->pluck('id');

        Absensi::whereIn('kelas_id', $kelasIds)->delete();
        Siswa::whereIn('kelas_id', $kelasIds)->delete();

        /*
         * Absensi guru dihapus untuk SELURUH tahun kalender semester, bukan hanya
         * rentang $mulai..$selesai. Alasannya: data demo lama bisa punya baris
         * sebelum 13 Juli (seeder lama mengisi 60 hari ke belakang). Kalau baris
         * itu dibiarkan, C1 bulan Juli menjadi (lama + baru) / hari jadwal dan
         * bisa melebihi 100%.
         */
        $guruIds = $this->idGuru();

        TeacherAttendance::whereIn('teacher_id', $guruIds)
            ->whereBetween('tanggal', [
                $mulai->copy()->startOfYear()->toDateString(),
                $selesai->copy()->endOfYear()->toDateString(),
            ])
            ->delete();

        LeaveRequest::whereIn(
            'user_id',
            User::whereIn('email', array_column(self::KELAS_PROFIL, 'wali'))->pluck('id')
        )->delete();

        /*
         * Jadwal dihapus tidak hanya untuk tahun ajaran ini, tetapi juga semua
         * jadwal yang menempel ke kelas-kelas tersebut (mis. jadwal semester
         * Genap data lama). SPK menjumlahkan hari terjadwal dari SELURUH baris
         * jadwals milik guru tanpa memfilter tahun ajaran, jadi jadwal sisa akan
         * menggelembungkan penyebut C1/C3 dan menurunkan skor semua guru.
         */
        Jadwal::where(function ($q) use ($tahunAjaran, $kelasIds) {
            $q->where('tahun_ajaran_id', $tahunAjaran->id);

            if ($kelasIds->isNotEmpty()) {
                $q->orWhereIn('kelas_id', $kelasIds);
            }
        })->delete();

        AcademicCalendar::where('tahun_ajaran_id', $tahunAjaran->id)->delete();
    }

    private function seedPengaturan(): void
    {
        Pengaturan::updateOrCreate(
            ['id' => 1],
            [
                'nama_sekolah' => 'Sekolah Demo Nusantara',
                'alamat'       => 'Jl. Pendidikan No. 1, Jakarta',
                'jam_masuk'    => '07:00:00',
                'jam_pulang'   => '13:00:00',
            ]
        );
    }

    private function seedKalender(TahunAjaran $tahunAjaran): void
    {
        foreach (self::KALENDER as $event) {
            AcademicCalendar::create([
                'tahun_ajaran_id' => $tahunAjaran->id,
                'nama_event'      => $event['nama_event'],
                'tipe'            => $event['tipe'],
                'tanggal_mulai'   => $event['mulai'],
                'tanggal_selesai' => $event['selesai'],
                'keterangan'      => $event['keterangan'],
            ]);
        }
    }

    /**
     * Buat akun + baris teachers untuk tiap wali kelas.
     * Password akun yang sudah ada TIDAK diubah kecuali RESET_PASSWORD_AKUN_LAMA.
     *
     * @return array<string, User>  email => User
     */
    private function seedAkunGuru(): array
    {
        $hasil = [];

        foreach (self::KELAS_PROFIL as $profil) {
            $email = $profil['wali'];

            $user = User::where('email', $email)->first();

            if ($user === null) {
                $user = User::create([
                    'name'     => $profil['nama'],
                    'email'    => $email,
                    'password' => Hash::make(self::PASSWORD_BARU),
                    'role'     => 'guru',
                ]);
            } elseif (self::RESET_PASSWORD_AKUN_LAMA) {
                $user->password = Hash::make(self::PASSWORD_BARU);
                $user->save();
            }

            try {
                $user->syncRoles(['teacher']);
            } catch (\Throwable $e) {
                // Paket role belum aktif penuh; abaikan seperti DemoSchoolSeeder.
            }

            Teacher::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nip'            => $profil['nip'],
                    'nama'           => $profil['nama'],
                    'jenis_kelamin'  => $profil['jk'],
                    'tanggal_lahir'  => $profil['lahir'],
                    'tempat_lahir'   => $profil['tempat'],
                    'alamat'         => 'Jl. Pendidikan No. 1, Jakarta',
                    'nomor_telepon'  => $profil['telepon'],
                    'mata_pelajaran' => $profil['mapel'],
                ]
            );

            $hasil[$email] = $user;
        }

        return $hasil;
    }

    /**
     * @param  array<string, User>  $guru
     * @return array<string, WaliKelas>  email => WaliKelas
     */
    private function seedWaliKelas(array $guru): array
    {
        WaliKelas::whereIn('user_id', array_map(fn (User $u) => $u->id, $guru))->delete();

        $hasil = [];

        foreach (self::KELAS_PROFIL as $profil) {
            $user = $guru[$profil['wali']];

            $hasil[$profil['wali']] = WaliKelas::create([
                'user_id'        => $user->id,
                'nip'            => $profil['nip'],
                'nama'           => $profil['nama'],
                'jenis_kelamin'  => $profil['jk'] === 'L' ? 'Laki-laki' : 'Perempuan',
                'tempat_lahir'   => $profil['tempat'],
                'tanggal_lahir'  => $profil['lahir'],
                'alamat'         => 'Jl. Pendidikan No. 1, Jakarta',
            ]);
        }

        return $hasil;
    }

    /**
     * @param  array<string, WaliKelas>  $wali
     * @param  array<string, User>       $guru
     * @return array<string, Kelas>  nama kelas => Kelas
     */
    private function seedKelas(TahunAjaran $tahunAjaran, array $wali, array $guru): array
    {
        $hasil = [];

        foreach (self::KELAS_PROFIL as $namaKelas => $profil) {
            $hasil[$namaKelas] = Kelas::updateOrCreate(
                ['nama_kelas' => $namaKelas, 'tahun_ajaran_id' => $tahunAjaran->id],
                ['wali_kelas_id' => $wali[$profil['wali']]->id]
            );
        }

        return $hasil;
    }

    /**
     * @param  array<string, Kelas>  $kelas
     */
    private function seedSiswa(array $kelas): void
    {
        $rombelPerTingkat = [];

        foreach (array_keys(self::KELAS_PROFIL) as $namaKelas) {
            $model      = $kelas[$namaKelas];
            $tingkat    = $this->tingkatKelas($namaKelas);
            $rombel     = ($rombelPerTingkat[$tingkat] ?? 0) + 1;
            $tahunMasuk = 2026 - ($tingkat - 1);
            $terpakai   = [];

            $rombelPerTingkat[$tingkat] = $rombel;

            for ($i = 0; $i < self::SISWA_PER_KELAS; $i++) {
                $kunci = $namaKelas . '|' . $i;

                // Mendekati 50:50, tetapi tidak bergantian persis seperti daftar kelas asli.
                $jk = $this->acak($kunci . '|jk') < 500 ? 'Laki-laki' : 'Perempuan';

                $nama  = $this->namaSiswa($kunci, $jk);
                $geser = 0;

                while (in_array($nama, $terpakai, true) && $geser < 200) {
                    $geser++;
                    $nama = $this->namaSiswa($kunci . '|' . $geser, $jk);
                }

                $terpakai[] = $nama;

                // Kebanyakan diwakili ayah, sebagian ibu/wali tunggal.
                $orangTua = $this->acak($kunci . '|wali') < 800
                    ? 'Bapak ' . self::NAMA_AYAH[$this->acak($kunci . '|ayah', count(self::NAMA_AYAH))]
                    : 'Ibu ' . self::NAMA_IBU[$this->acak($kunci . '|ibu', count(self::NAMA_IBU))];

                Siswa::create([
                    // NIS 9 digit: tahun masuk + tingkat + rombel + nomor urut.
                    'nis'            => $tahunMasuk . $tingkat . $rombel . str_pad((string) ($i + 1), 3, '0', STR_PAD_LEFT),
                    'nama'           => $nama,
                    'kelas_id'       => $model->id,
                    'tempat_lahir'   => self::TEMPAT_LAHIR[$this->acak($kunci . '|tempat', count(self::TEMPAT_LAHIR))],
                    'tanggal_lahir'  => $this->tanggalLahirSiswa($kunci, $tingkat),
                    'jenis_kelamin'  => $jk,
                    'alamat'         => self::JALAN[$this->acak($kunci . '|jalan', count(self::JALAN))]
                                        . ' No. ' . (1 + $this->acak($kunci . '|nomor', 80))
                                        . ' RT ' . str_pad((string) (1 + $this->acak($kunci . '|rt', 12)), 2, '0', STR_PAD_LEFT)
                                        . '/RW ' . str_pad((string) (1 + $this->acak($kunci . '|rw', 9)), 2, '0', STR_PAD_LEFT)
                                        . ', Jakarta',
                    'nama_orang_tua' => $orangTua,
                    'no_hp'          => self::PREFIX_HP[$this->acak($kunci . '|prefix', count(self::PREFIX_HP))]
                                        . str_pad((string) $this->acak($kunci . '|hp', 100000000), 8, '0', STR_PAD_LEFT),
                ]);
            }
        }
    }

    /**
     * Jadwal per kelas:
     * - jam ke-1 dan ke-2 (07:00 dan 08:10) diisi wali kelas,
     * - empat guru mapel masuk pada jam ke-3/ke-4 dengan pola yang dijamin
     *   tidak bentrok: tidak ada guru mengajar dua kelas pada jam yang sama,
     *   dan tiap guru mapel tetap mengajar di kelima hari kerja.
     *
     * @param  array<string, Kelas>  $kelas
     * @param  array<string, User>   $guru
     */
    private function seedJadwal(TahunAjaran $tahunAjaran, array $kelas, array $guru): void
    {
        foreach (self::KELAS_PROFIL as $namaKelas => $profil) {
            $model = $kelas[$namaKelas];
            $wali  = $guru[$profil['wali']];

            foreach (self::HARI_SEKOLAH as $indexHari => $hari) {
                Jadwal::create([
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'kelas_id'        => $model->id,
                    'guru_id'         => $wali->id,
                    'mata_pelajaran'  => self::MAPEL_WALI[$indexHari],
                    'hari'            => $hari,
                    'jam_mulai'       => '07:00',
                    'jam_selesai'     => '08:10',
                    'ruangan'         => 'Ruang ' . str_replace('Kelas ', '', $namaKelas),
                    'kapasitas'       => self::SISWA_PER_KELAS,
                    'semester'        => self::ENUM_SEMESTER,
                    'keterangan'      => 'Jadwal semester ganjil 2026/2027',
                ]);

                Jadwal::create([
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'kelas_id'        => $model->id,
                    'guru_id'         => $wali->id,
                    'mata_pelajaran'  => self::MAPEL_WALI[($indexHari + 2) % count(self::MAPEL_WALI)],
                    'hari'            => $hari,
                    'jam_mulai'       => '08:10',
                    'jam_selesai'     => '09:20',
                    'ruangan'         => 'Ruang ' . str_replace('Kelas ', '', $namaKelas),
                    'kapasitas'       => self::SISWA_PER_KELAS,
                    'semester'        => self::ENUM_SEMESTER,
                    'keterangan'      => 'Jadwal semester ganjil 2026/2027',
                ]);
            }
        }

        $this->seedJadwalMapel($tahunAjaran, $kelas, $guru);
    }

    /**
     * Pola kolom: 10 slot (5 hari x 2 jam). Guru mapel ke-t mulai dari kolom
     * 1, 3, 5, 7 lalu bergeser satu kolom per kelas. Karena selisih awal 2 dan
     * modulus 10, keempat guru tidak pernah berebut kelas yang sama pada slot
     * yang sama, dan tiap guru memakai 8 kolom berbeda yang mencakup kelima hari.
     *
     * @param  array<string, Kelas>  $kelas
     * @param  array<string, User>   $guru
     */
    private function seedJadwalMapel(TahunAjaran $tahunAjaran, array $kelas, array $guru): void
    {
        $slot = [
            ['Senin', '09:35', '10:45'],
            ['Senin', '10:45', '11:55'],
            ['Selasa', '09:35', '10:45'],
            ['Selasa', '10:45', '11:55'],
            ['Rabu', '09:35', '10:45'],
            ['Rabu', '10:45', '11:55'],
            ['Kamis', '09:35', '10:45'],
            ['Kamis', '10:45', '11:55'],
            ['Jumat', '09:35', '10:45'],
            ['Jumat', '10:45', '11:55'],
        ];

        $awal        = [1, 3, 5, 7];
        $guruMapel   = array_keys(self::GURU_MAPEL);
        $urutanKelas = array_keys(self::KELAS_PROFIL);

        foreach ($guruMapel as $indexGuru => $email) {
            foreach ($urutanKelas as $indexKelas => $namaKelas) {
                $kolom      = ($awal[$indexGuru] + $indexKelas) % count($slot);
                [$hari, $jamMulai, $jamSelesai] = $slot[$kolom];

                Jadwal::create([
                    'tahun_ajaran_id' => $tahunAjaran->id,
                    'kelas_id'        => $kelas[$namaKelas]->id,
                    'guru_id'         => $guru[$email]->id,
                    'mata_pelajaran'  => self::GURU_MAPEL[$email],
                    'hari'            => $hari,
                    'jam_mulai'       => $jamMulai,
                    'jam_selesai'     => $jamSelesai,
                    'ruangan'         => 'Ruang ' . str_replace('Kelas ', '', $namaKelas),
                    'kapasitas'       => self::SISWA_PER_KELAS,
                    'semester'        => self::ENUM_SEMESTER,
                    'keterangan'      => 'Jadwal semester ganjil 2026/2027',
                ]);
            }
        }
    }

    /**
     * @param  array<string, User>  $guru
     * @return array<string, array<string, string>>  email => [tanggal => status absensi guru]
     */
    private function seedIzin(array $guru): array
    {
        $peta = [];

        foreach (self::IZIN as $izin) {
            $user  = $guru[$izin['email']];
            $mulai = Carbon::parse($izin['mulai']);
            $akhir = Carbon::parse($izin['selesai']);

            LeaveRequest::create([
                'user_id'          => $user->id,
                'jenis_izin'       => $izin['jenis'],
                'tanggal_mulai'    => $izin['mulai'],
                'tanggal_selesai'  => $izin['selesai'],
                'alasan'           => $izin['alasan'],
                'dokumen'          => null,
                'status'           => $izin['status'],
                'approved_by'      => $izin['status'] === 'pending' ? null : $this->principalId(),
                'rejection_reason' => $izin['rejection_reason'] ?? null,
                'decided_at'       => $izin['status'] === 'pending'
                    ? null
                    : $mulai->copy()->subDays(2)->setTime(9, 15),
            ]);

            if ($izin['status'] !== 'approved') {
                continue;
            }

            for ($tanggal = $mulai->copy(); $tanggal->lte($akhir); $tanggal->addDay()) {
                if ($tanggal->dayOfWeekIso >= 6) {
                    continue;
                }

                $peta[$izin['email']][$tanggal->toDateString()] = $izin['jenis'] === 'sakit' ? 'sakit' : 'izin';
            }
        }

        return $peta;
    }

    /**
     * @return Carbon[]  hari sekolah aktif (Senin-Jumat, bukan libur kalender)
     */
    private function hariAktif(Carbon $mulai, Carbon $selesai): array
    {
        $libur = AcademicCalendar::where('tipe', 'libur')
            ->where('tanggal_mulai', '<=', $selesai->toDateString())
            ->where('tanggal_selesai', '>=', $mulai->toDateString())
            ->get(['tanggal_mulai', 'tanggal_selesai']);

        $tanggalLibur = [];

        foreach ($libur as $event) {
            for ($d = $event->tanggal_mulai->copy(); $d->lte($event->tanggal_selesai); $d->addDay()) {
                $tanggalLibur[$d->toDateString()] = true;
            }
        }

        $hasil = [];

        for ($d = $mulai->copy(); $d->lte($selesai); $d->addDay()) {
            if ($d->dayOfWeekIso >= 6) {
                continue; // Sabtu & Minggu bukan hari sekolah
            }

            if (isset($tanggalLibur[$d->toDateString()])) {
                continue;
            }

            $hasil[] = $d->copy();
        }

        return $hasil;
    }

    /**
     * Satu baris per guru per hari sekolah — sama seperti model check-in harian
     * di AbsensiController::checkInHarian (jadwal_id & kelas_id null).
     *
     * @param  array<string, User>                   $guru
     * @param  Carbon[]                              $hariAktif
     * @param  array<string, array<string, string>>  $izin
     */
    private function seedAbsensiGuru(array $guru, array $hariAktif, array $izin): void
    {
        $baris = [];
        $idGuru = Teacher::whereIn(
            'user_id',
            array_map(fn (User $u) => $u->id, $guru)
        )->pluck('id', 'user_id');

        foreach ($hariAktif as $tanggal) {
            $tgl = $tanggal->toDateString();

            foreach (self::KELAS_PROFIL as $profil) {
                $email = $profil['wali'];
                $kunci = $email . '|' . $tgl;

                $status    = null;
                $checkIn   = null;
                $checkOut  = null;
                $terlambat = false;
                $catatan   = null;

                if (isset($izin[$email][$tgl])) {
                    $status  = $izin[$email][$tgl];
                    $catatan = $status === 'sakit' ? 'Sakit, surat keterangan dokter terlampir.' : 'Izin, surat permohonan telah disetujui.';
                } elseif ($this->acak($kunci . '|absen') < $profil['absen_permil']) {
                    $undian = $this->acak($kunci . '|jenis', 100);

                    if ($undian < 55) {
                        $status  = 'izin';
                        $catatan = 'Izin keperluan keluarga.';
                    } elseif ($undian < 90) {
                        $status  = 'sakit';
                        $catatan = 'Sakit, tidak masuk.';
                    } else {
                        $status  = 'alpha';
                        $catatan = 'Tanpa keterangan.';
                    }
                } else {
                    $terlambat = $this->acak($kunci . '|telat') < $profil['telat_permil'];

                    if ($terlambat) {
                        $status  = 'terlambat';
                        $menit   = 1 + $this->acak($kunci . '|menit', 24);
                        $checkIn = $tanggal->copy()->setTime(7, 0)->addMinutes($menit);
                        $catatan = 'Terlambat ' . $menit . ' menit.';
                    } else {
                        $status  = 'hadir';
                        $checkIn = $tanggal->copy()->setTime(6, 35)->addMinutes($this->acak($kunci . '|masuk', 24));
                    }

                    $checkOut = $tanggal->copy()->setTime(13, 0)->addMinutes($this->acak($kunci . '|pulang', 40));
                }

                $baris[] = [
                    'teacher_id'     => $idGuru[$guru[$email]->id],
                    'jadwal_id'      => null,
                    'kelas_id'       => null,
                    'tanggal'        => $tgl,
                    'check_in_time'  => $checkIn?->format('Y-m-d H:i:s'),
                    'check_out_time' => $checkOut?->format('Y-m-d H:i:s'),
                    'status'         => $status,
                    'is_late'        => $terlambat,
                    'keterangan'     => $catatan,
                    'created_at'     => $tgl . ' 13:05:00',
                    'updated_at'     => $tgl . ' 13:05:00',
                ];
            }
        }

        foreach (array_chunk($baris, 500) as $potong) {
            DB::table('teacher_attendances')->insert($potong);
        }
    }

    /**
     * Absensi siswa per kelas per hari. Sebagian hari sengaja tidak diisi
     * untuk kelas dengan gap_permil > 0 — inilah yang membuat C3 berbeda
     * antarkelas (dan karenanya antarguru).
     *
     * @param  array<string, Kelas>  $kelas
     * @param  Carbon[]              $hariAktif
     */
    private function seedAbsensiSiswa(array $kelas, array $hariAktif): void
    {
        $baris = [];

        foreach (self::KELAS_PROFIL as $namaKelas => $profil) {
            $model   = $kelas[$namaKelas];
            $siswa   = Siswa::where('kelas_id', $model->id)->orderBy('id')->get(['id']);

            foreach ($hariAktif as $tanggal) {
                $tgl = $tanggal->toDateString();

                if ($this->acak($namaKelas . '|' . $tgl . '|input') < $profil['gap_permil']) {
                    continue; // absensi kelas ini tidak diisi pada hari tersebut
                }

                // Kunci memakai nama kelas + nomor urut, bukan siswa.id: id berubah
                // setiap kali seeder dijalankan ulang, sehingga hasilnya tidak stabil.
                foreach ($siswa as $indexSiswa => $murid) {
                    $kunciSiswa = $namaKelas . '|' . $indexSiswa . '|' . $tgl;
                    $undian     = $this->acak($kunciSiswa . '|status');

                    if ($undian < 15) {
                        $status     = 'Sakit';
                        $keterangan = 'Surat keterangan orang tua.';
                        $jamMasuk   = null;
                    } elseif ($undian < 30) {
                        $status     = 'Izin';
                        $keterangan = 'Izin keperluan keluarga.';
                        $jamMasuk   = null;
                    } elseif ($undian < 40) {
                        $status     = 'Alfa';
                        $keterangan = 'Tanpa keterangan.';
                        $jamMasuk   = null;
                    } else {
                        $status     = 'Hadir';
                        $keterangan = null;
                        $jamMasuk   = sprintf('06:%02d:00', 25 + $this->acak($kunciSiswa . '|jam', 35));
                    }

                    $baris[] = [
                        'kelas_id'   => $model->id,
                        'siswa_id'   => $murid->id,
                        'tanggal'    => $tgl,
                        'jam_masuk'  => $jamMasuk,
                        'jam_pulang' => null,
                        'status'     => $status,
                        'keterangan' => $keterangan,
                        'created_at' => $tgl . ' 07:30:00',
                        'updated_at' => $tgl . ' 07:30:00',
                    ];
                }
            }

            if (count($baris) >= 2000) {
                foreach (array_chunk($baris, 1000) as $potong) {
                    DB::table('absensi')->insert($potong);
                }
                $baris = [];
            }
        }

        foreach (array_chunk($baris, 1000) as $potong) {
            DB::table('absensi')->insert($potong);
        }
    }

    private function laporan(TahunAjaran $tahunAjaran, Carbon $mulai, Carbon $selesai): void
    {
        if ($this->command === null) {
            return;
        }

        $jumlahEventLibur = AcademicCalendar::where('tipe', 'libur')
            ->where('tahun_ajaran_id', $tahunAjaran->id)
            ->count();

        /*
         * Hitung hanya baris milik 8 guru yang di-seed. Tanpa filter ini, angka
         * yang tampil ikut menghitung absensi guru lain yang kebetulan ada di
         * database, sehingga laporan bisa terlihat "lebih banyak dari seharusnya"
         * (8 guru x 106 hari = 848).
         */
        $idGuru = $this->idGuru();

        $jumlahAbsensiGuru = TeacherAttendance::whereIn('teacher_id', $idGuru)
            ->whereBetween('tanggal', [$mulai->toDateString(), $selesai->toDateString()])
            ->count();

        $guruDiluarSeeder = Teacher::whereNotIn('id', $idGuru)->count();

        $this->command->newLine();
        $this->command->info('Data semester ganjil 2026/2027 selesai dibuat.');
        $this->command->table(
            ['Item', 'Jumlah'],
            [
                ['Tahun ajaran', self::TAHUN_AJARAN . ' ' . self::SEMESTER . ' (id ' . $tahunAjaran->id . ')'],
                ['Rentang data', $mulai->toDateString() . ' s.d. ' . $selesai->toDateString()],
                ['Hari sekolah', (string) $this->hitungHariAktif($mulai, $selesai)],
                ['Kelas', (string) Kelas::where('tahun_ajaran_id', $tahunAjaran->id)->count()],
                ['Siswa', (string) Siswa::whereIn('kelas_id', Kelas::where('tahun_ajaran_id', $tahunAjaran->id)->pluck('id'))->count()],
                ['Jadwal', (string) Jadwal::where('tahun_ajaran_id', $tahunAjaran->id)->count()],
                ['Absensi guru', (string) $jumlahAbsensiGuru],
                ['Absensi siswa', (string) Absensi::whereIn('kelas_id', Kelas::where('tahun_ajaran_id', $tahunAjaran->id)->pluck('id'))->count()],
                ['Izin/cuti', (string) LeaveRequest::whereIn('user_id', User::whereIn('email', array_column(self::KELAS_PROFIL, 'wali'))->pluck('id'))->count()],
                ['Event kalender libur', (string) $jumlahEventLibur],
            ]
        );

        if ($guruDiluarSeeder > 0) {
            $this->command->warn(
                'Ada ' . $guruDiluarSeeder . ' guru lain di luar 8 wali kelas yang tidak disentuh seeder ini. '
                . 'SPK menampilkan SEMUA guru, jadi mereka tetap muncul di ranking. '
                . 'Kalau guru tersebut tidak dipakai lagi, nonaktifkan/hapus akunnya supaya ranking bersih.'
            );
        }
    }

    /**
     * ID baris `teachers` milik 8 wali kelas yang dikelola seeder ini.
     *
     * @return \Illuminate\Support\Collection<int, int>
     */
    private function idGuru()
    {
        return Teacher::whereIn(
            'user_id',
            User::whereIn('email', array_column(self::KELAS_PROFIL, 'wali'))->pluck('id')
        )->pluck('id');
    }

    private function hitungHariAktif(Carbon $mulai, Carbon $selesai): int
    {
        return count($this->hariAktif($mulai, $selesai));
    }

    private function principalId(): ?int
    {
        /*
         * Jangan memakai `value('id')` saja: itu mengambil id terkecil, dan id
         * terkecil bisa milik akun kepala sekolah lama yang sudah tidak dipakai.
         * Di produksi hal ini membuat 6 izin/cuti tercatat disetujui akun lama.
         */
        return User::where('email', self::EMAIL_KEPALA)->value('id')
            ?? User::where('role', 'principal')->orderBy('id')->value('id');
    }

    private function tingkatKelas(string $namaKelas): int
    {
        // Jangan memakai str_contains('V '): 'Kelas IV A' mengandung 'V '
        // dan akan salah terbaca sebagai kelas 5.
        preg_match('/^Kelas\s+([IVX]+)/', $namaKelas, $cocok);

        return [
            'I' => 1, 'II' => 2, 'III' => 3, 'IV' => 4, 'V' => 5, 'VI' => 6,
        ][$cocok[1] ?? 'I'];
    }

    /**
     * Usia SD: kelas I lahir sekitar 2020, kelas VI sekitar 2015.
     * Bulan dan tanggal diambil dari hash terpisah supaya sebarannya tidak berpola.
     */
    private function tanggalLahirSiswa(string $kunci, int $tingkat): string
    {
        $tahun = 2026 - (5 + $tingkat);

        return sprintf(
            '%04d-%02d-%02d',
            $tahun,
            1 + $this->acak($kunci . '|bulan', 12),
            1 + $this->acak($kunci . '|hari', 28)
        );
    }

    /**
     * Nama depan sesuai gender digabung marga. Keduanya memakai hash berbeda
     * supaya tidak terbentuk pola "Ahmad Maulana, Naufal Maulana, Kenzi Maulana"
     * yang berulang tiap kelas.
     */
    private function namaSiswa(string $kunci, string $jenisKelamin): string
    {
        $depan = $jenisKelamin === 'Laki-laki' ? self::NAMA_L : self::NAMA_P;

        return $depan[$this->acak($kunci . '|depan', count($depan))]
            . ' '
            . self::NAMA_BELAKANG[$this->acak($kunci . '|belakang', count(self::NAMA_BELAKANG))];
    }

    /** Bilangan deterministik 0..($mod-1) dari sebuah kunci. */
    private function acak(string $kunci, int $mod = 1000): int
    {
        return crc32($kunci) % $mod;
    }
}
