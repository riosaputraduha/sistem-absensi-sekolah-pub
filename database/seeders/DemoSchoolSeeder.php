<?php

namespace Database\Seeders;

use App\Models\Absensi;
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
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DemoSchoolSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new \RuntimeException('DemoSchoolSeeder tidak boleh dijalankan di lingkungan produksi.');
        }

        Model::unguard();

        DB::transaction(function () {
            $this->prepareRoles();
            $this->seedPengaturan();

            $tahunAjarans = $this->seedTahunAjaran();
            $users = $this->seedUsersAndTeachers();
            $waliKelas = $this->seedWaliKelas($users['teachers']);

            $kelas = $this->seedKelas($tahunAjarans['2026/2027-Ganjil'], $waliKelas);

            $this->seedSiswa($kelas);
            $this->seedJadwal($tahunAjarans, $kelas, $users['teachers']);
            $this->seedTeacherAttendance();
            $this->seedAbsensiSiswa($kelas);
            $this->seedLeaveRequests($users);
        });

        Model::reguard();
    }

    private function prepareRoles(): void
    {
        if (class_exists(\Spatie\Permission\Models\Role::class)) {
            foreach (['admin', 'teacher', 'principal'] as $role) {
                \Spatie\Permission\Models\Role::firstOrCreate([
                    'name' => $role,
                    'guard_name' => 'web',
                ]);
            }
        }
    }

    private function syncUserRole(User $user, string $role): void
    {
        if (method_exists($user, 'syncRoles')) {
            try {
                $user->syncRoles([$role]);
            } catch (\Throwable $e) {
                // Abaikan jika package role belum aktif penuh.
            }
        }
    }

    private function seedPengaturan(): void
    {
        Pengaturan::firstOrCreate(
            ['id' => 1],
            [
                'nama_sekolah' => 'Sekolah Demo Nusantara',
                'alamat' => 'Jl. Pendidikan No. 1, Jakarta',
                'jam_masuk' => '07:00:00',
                'jam_pulang' => '13:00:00',
            ]
        );
    }

    private function seedTahunAjaran(): array
    {
        $items = [
            // tanggal_mulai/tanggal_selesai = masa aktif semester. Kolom ini
            // dipakai SPK untuk memangkas periode ke hari sekolah saja.
            ['key' => '2024/2025-Ganjil', 'tahun_ajaran' => '2024/2025', 'semester' => 'Ganjil', 'mulai' => '2024-07-15', 'selesai' => '2024-12-20'],
            ['key' => '2024/2025-Genap',  'tahun_ajaran' => '2024/2025', 'semester' => 'Genap',  'mulai' => '2025-01-06', 'selesai' => '2025-06-20'],
            ['key' => '2025/2026-Ganjil', 'tahun_ajaran' => '2025/2026', 'semester' => 'Ganjil', 'mulai' => '2025-07-14', 'selesai' => '2025-12-19'],
            ['key' => '2025/2026-Genap',  'tahun_ajaran' => '2025/2026', 'semester' => 'Genap',  'mulai' => '2026-01-05', 'selesai' => '2026-06-19'],
            ['key' => '2026/2027-Ganjil', 'tahun_ajaran' => '2026/2027', 'semester' => 'Ganjil', 'mulai' => '2026-07-13', 'selesai' => '2026-12-18'],
            ['key' => '2026/2027-Genap',  'tahun_ajaran' => '2026/2027', 'semester' => 'Genap',  'mulai' => '2027-01-04', 'selesai' => '2027-06-18'],
        ];

        $result = [];

        foreach ($items as $item) {
            $result[$item['key']] = TahunAjaran::updateOrCreate(
                [
                    'tahun_ajaran' => $item['tahun_ajaran'],
                    'semester' => $item['semester'],
                ],
                [
                    'tahun_ajaran' => $item['tahun_ajaran'],
                    'semester' => $item['semester'],
                    'tanggal_mulai' => $item['mulai'],
                    'tanggal_selesai' => $item['selesai'],
                ]
            );
        }

        return $result;
    }

    private function seedUsersAndTeachers(): array
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@sekolah-demo.test'],
            [
                'name' => 'Administrator',
                'password' => Hash::make('password'),
                'role' => 'admin',
            ]
        );
        $this->syncUserRole($admin, 'admin');

        $principal = User::updateOrCreate(
            ['email' => 'kepala@sekolah-demo.test'],
            [
                'name' => 'Kepala Sekolah',
                'password' => Hash::make('password'),
                'role' => 'principal',
            ]
        );
        $this->syncUserRole($principal, 'principal');

        $teacherData = [
            [
                'name' => 'Candra Yamin',
                'email' => 'candra@sekolah-demo.test',
                'nip' => '198701012025011001',
                'gender' => 'L',
                'mapel' => 'Guru Kelas',
                'phone' => '081234560001',
            ],
            [
                'name' => 'Siti Aminah',
                'email' => 'siti.aminah@sekolah-demo.test',
                'nip' => '198804122025012002',
                'gender' => 'P',
                'mapel' => 'Bahasa Indonesia',
                'phone' => '081234560002',
            ],
            [
                'name' => 'Ahmad Fauzi',
                'email' => 'ahmad.fauzi@sekolah-demo.test',
                'nip' => '198506182025011003',
                'gender' => 'L',
                'mapel' => 'Matematika',
                'phone' => '081234560003',
            ],
            [
                'name' => 'Nur Latifah',
                'email' => 'nur.latifah@sekolah-demo.test',
                'nip' => '199002102025012004',
                'gender' => 'P',
                'mapel' => 'Pendidikan Agama Islam',
                'phone' => '081234560004',
            ],
            [
                'name' => 'Budi Santoso',
                'email' => 'budi.santoso@sekolah-demo.test',
                'nip' => '198911242025011005',
                'gender' => 'L',
                'mapel' => 'IPAS',
                'phone' => '081234560005',
            ],
            [
                'name' => 'Dewi Kurnia',
                'email' => 'dewi.kurnia@sekolah-demo.test',
                'nip' => '199104082025012006',
                'gender' => 'P',
                'mapel' => 'Seni Budaya',
                'phone' => '081234560006',
            ],
            [
                'name' => 'Rizal Maulana',
                'email' => 'rizal.maulana@sekolah-demo.test',
                'nip' => '198708152025011007',
                'gender' => 'L',
                'mapel' => 'PJOK',
                'phone' => '081234560007',
            ],
            [
                'name' => 'Fitri Handayani',
                'email' => 'fitri.handayani@sekolah-demo.test',
                'nip' => '199203192025012008',
                'gender' => 'P',
                'mapel' => 'Bahasa Inggris',
                'phone' => '081234560008',
            ],
        ];

        $teachers = [];

        foreach ($teacherData as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                [
                    'name' => $data['name'],
                    'password' => Hash::make('password'),
                    'role' => 'guru',
                ]
            );

            $this->syncUserRole($user, 'teacher');

            $teacher = Teacher::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nip' => $data['nip'],
                    'nama' => $data['name'],
                    'jenis_kelamin' => $data['gender'],
                    'tempat_lahir' => 'Jakarta',
                    'tanggal_lahir' => '1988-01-01',
                    'alamat' => 'Jl. Pendidikan No. 1, Jakarta',
                    'nomor_telepon' => $data['phone'],
                    'mata_pelajaran' => $data['mapel'],
                ]
            );

            $teachers[] = [
                'user' => $user,
                'teacher' => $teacher,
                'mapel' => $data['mapel'],
            ];
        }

        return [
            'admin' => $admin,
            'principal' => $principal,
            'teachers' => $teachers,
        ];
    }

    private function seedWaliKelas(array $teachers): array
    {
        $result = [];

        foreach ($teachers as $index => $item) {
            $teacher = $item['teacher'];
            $user = $item['user'];

            $wali = WaliKelas::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'nip' => $teacher->nip,
                    'nama' => $teacher->nama,
                    'tempat_lahir' => 'Jakarta',
                    'tanggal_lahir' => $teacher->tanggal_lahir,
                    'alamat' => $teacher->alamat,
                ]
            );

            $result[] = $wali;
        }

        return $result;
    }

    private function seedKelas(TahunAjaran $tahunAjaranGanjil, array $waliKelas): array
    {
        $classNames = [
            'Kelas I A',
            'Kelas I B',
            'Kelas II A',
            'Kelas II B',
            'Kelas III A',
            'Kelas IV A',
            'Kelas V A',
            'Kelas VI A',
        ];

        $result = [];

        foreach ($classNames as $index => $className) {
            $wali = $waliKelas[$index % count($waliKelas)];

            $kelas = Kelas::updateOrCreate(
                [
                    'nama_kelas' => $className,
                    'tahun_ajaran_id' => $tahunAjaranGanjil->id,
                ],
                [
                    'wali_kelas_id' => $wali->id,
                ]
            );

            $result[$className] = $kelas;
        }

        return $result;
    }

    private function seedSiswa(array $kelas): void
    {
        $studentsByClass = [
            'Kelas I A' => [
                'Aisyah Putri Rahma',
                'Muhammad Zidan Alfarizi',
                'Naila Safira Putri',
                'Raka Pratama',
                'Khalisa Nur Aulia',
                'Fathan Maulana',
                'Zahra Azzahra',
                'Rayyan Hafiz',
                'Almira Salsabila',
                'Daffa Ramadhan',
            ],
            'Kelas I B' => [
                'Aqila Humaira',
                'Rafi Akbar',
                'Salma Zahira',
                'Farhan Aditya',
                'Nazwa Kirana',
                'Arkan Mahendra',
                'Nabila Tsania',
                'Haikal Fikri',
                'Syifa Hanum',
                'Rayan Al Ghifari',
            ],
            'Kelas II A' => [
                'Andi Pratama II A',
                'Bunga Maharani II A',
                'Dimas Saputra II A',
                'Eka Putri II A',
                'Fajar Maulana II A',
                'Gita Anggraini II A',
                'Hadi Firmansyah II A',
                'Intan Permata II A',
                'Jihan Aulia II A',
                'Kevin Ramadhan II A',
            ],
            'Kelas II B' => [
                'Luthfi Hakim II B',
                'Maya Safitri II B',
                'Naufal Rizky II B',
                'Olivia Maharani II B',
                'Putra Nugraha II B',
                'Qonita Zahra II B',
                'Rangga Wijaya II B',
                'Salsa Nabila II B',
                'Tegar Saputra II B',
                'Vina Kartika II B',
            ],
            'Kelas III A' => [
                'Aldi Kurniawan III A',
                'Bella Oktaviani III A',
                'Cahya Ramadhan III A',
                'Dina Amalia III A',
                'Evan Prakoso III A',
                'Fina Lestari III A',
                'Gilang Pratama III A',
                'Hana Nuraini III A',
            ],
            'Kelas IV A' => [
                'Irvan Maulana IV A',
                'Jasmine Putri IV A',
                'Kenzi Alfarizi IV A',
                'Larasati Dewi IV A',
                'Miko Firmansyah IV A',
                'Nadia Rahma IV A',
                'Oki Saputra IV A',
                'Putri Anindya IV A',
            ],
            'Kelas V A' => [
                'Rizky Ananda V A',
                'Sabrina Aulia V A',
                'Tio Pratama V A',
                'Ulya Maharani V A',
                'Varel Fadillah V A',
                'Winda Safira V A',
                'Yusuf Ibrahim V A',
                'Zaskia Humaira V A',
            ],
            'Kelas VI A' => [
                'Aditya Nugroho VI A',
                'Bianca Putri VI A',
                'Citra Lestari VI A',
                'Dani Ramadhan VI A',
                'Elsa Maharani VI A',
                'Fikri Maulana VI A',
                'Ghani Prasetyo VI A',
                'Hilda Safitri VI A',
            ],
        ];

        $classIndex = 1;

        foreach ($studentsByClass as $className => $students) {
            if (!isset($kelas[$className])) {
                continue;
            }

            $kelasModel = $kelas[$className];
            $grade = $this->getGradeNumber($className);

            foreach ($students as $index => $studentName) {
                $gender = $index % 2 === 0 ? 'Laki-laki' : 'Perempuan';

                Siswa::updateOrCreate(
                    [
                        'nis' => '2026' . str_pad($classIndex, 2, '0', STR_PAD_LEFT) . str_pad($index + 1, 3, '0', STR_PAD_LEFT),
                    ],
                    [
                        'kelas_id' => $kelasModel->id,
                        'nama' => $studentName,
                        'tempat_lahir' => 'Jakarta',
                        'tanggal_lahir' => Carbon::create(2026 - (6 + $grade), rand(1, 12), rand(1, 25))->format('Y-m-d'),
                        'jenis_kelamin' => $gender,
                        'alamat' => 'Jl. Melati No. 2, Jakarta',
                        'nama_orang_tua' => $gender === 'Laki-laki' ? 'Bapak/Ibu ' . explode(' ', $studentName)[0] : 'Bapak/Ibu ' . explode(' ', $studentName)[0],
                        'no_hp' => '0813' . str_pad($classIndex, 2, '0', STR_PAD_LEFT) . str_pad($index + 1, 6, '0', STR_PAD_LEFT),
                    ]
                );
            }

            $classIndex++;
        }
    }

    private function seedJadwal(array $tahunAjarans, array $kelas, array $teachers): void
    {
        $subjectPlans = [
            [
                'mata_pelajaran' => 'Pendidikan Agama Islam',
                'hari' => 'Senin',
                'jam_mulai' => '07:00',
                'jam_selesai' => '08:10',
                'teacher_index' => 3,
            ],
            [
                'mata_pelajaran' => 'Bahasa Indonesia',
                'hari' => 'Senin',
                'jam_mulai' => '08:10',
                'jam_selesai' => '09:20',
                'teacher_index' => 1,
            ],
            [
                'mata_pelajaran' => 'Matematika',
                'hari' => 'Selasa',
                'jam_mulai' => '07:00',
                'jam_selesai' => '08:10',
                'teacher_index' => 2,
            ],
            [
                'mata_pelajaran' => 'IPAS',
                'hari' => 'Rabu',
                'jam_mulai' => '07:00',
                'jam_selesai' => '08:10',
                'teacher_index' => 4,
            ],
            [
                'mata_pelajaran' => 'Seni Budaya',
                'hari' => 'Kamis',
                'jam_mulai' => '07:00',
                'jam_selesai' => '08:10',
                'teacher_index' => 5,
            ],
            [
                'mata_pelajaran' => 'PJOK',
                'hari' => 'Jumat',
                'jam_mulai' => '07:00',
                'jam_selesai' => '08:10',
                'teacher_index' => 6,
            ],
            [
                'mata_pelajaran' => 'Bahasa Inggris',
                'hari' => 'Jumat',
                'jam_mulai' => '08:10',
                'jam_selesai' => '09:20',
                'teacher_index' => 7,
            ],
        ];

        foreach (['Ganjil' => '1', 'Genap' => '2'] as $semesterName => $semesterNumber) {
            $tahunAjaran = $tahunAjarans['2026/2027-' . $semesterName];

            foreach ($kelas as $className => $kelasModel) {
                foreach ($subjectPlans as $plan) {
                    $teacherUser = $teachers[$plan['teacher_index']]['user'];

                    Jadwal::updateOrCreate(
                        [
                            'tahun_ajaran_id' => $tahunAjaran->id,
                            'kelas_id' => $kelasModel->id,
                            'guru_id' => $teacherUser->id,
                            'mata_pelajaran' => $plan['mata_pelajaran'],
                            'hari' => $plan['hari'],
                            'jam_mulai' => $plan['jam_mulai'],
                            'semester' => $semesterNumber,
                        ],
                        [
                            'jam_selesai' => $plan['jam_selesai'],
                            'ruangan' => str_replace('Kelas ', 'Ruang ', $className),
                            'kapasitas' => 30,
                            'keterangan' => 'Jadwal ' . $semesterName . ' Tahun Ajaran 2026/2027',
                        ]
                    );
                }
            }
        }
    }

    private function seedTeacherAttendance(): void
    {
        // Model harian: 1 record per (teacher_id, tanggal) — jadwal_id/kelas_id null.
        // Status hadir/terlambat deterministik berbasis Pengaturan.jam_masuk.
        $pengaturan = Pengaturan::first();
        $jamMasuk   = $pengaturan ? $pengaturan->jam_masuk : '07:00:00';

        $teachers  = Teacher::all();
        $startDate = Carbon::now('Asia/Jakarta')->subDays(60)->startOfDay();
        $endDate   = Carbon::now('Asia/Jakarta')->subDays(1)->startOfDay();

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            // MVP: Senin–Sabtu aktif; hanya Minggu (dayOfWeekIso === 7) yang non-aktif.
            if ($date->dayOfWeekIso === 7) {
                continue;
            }

            foreach ($teachers as $teacher) {
                // ~9% terlambat, deterministik (tidak pakai rand()).
                $isLate = (($date->day + $teacher->id) % 11 === 0);
                $status = $isLate ? 'terlambat' : 'hadir';

                if ($isLate) {
                    // Terlambat: jam_masuk + 1–20 menit (masih dalam window 09:00).
                    $minuteOffset = 1 + (($teacher->id * 3 + $date->day) % 20);
                    $checkIn = Carbon::parse($date->format('Y-m-d') . ' ' . $jamMasuk)
                        ->addMinutes($minuteOffset);
                } else {
                    // Hadir: 06:30 + 0–24 menit (selalu sebelum jam_masuk).
                    $minuteOffset = ($teacher->id * 7 + $date->day) % 25;
                    $checkIn = Carbon::parse($date->format('Y-m-d') . ' 06:30:00')
                        ->addMinutes($minuteOffset);
                }

                TeacherAttendance::updateOrCreate(
                    [
                        'teacher_id' => $teacher->id,
                        'tanggal'    => $date->format('Y-m-d'),
                    ],
                    [
                        'jadwal_id'      => null,
                        'kelas_id'       => null,
                        'check_in_time'  => $checkIn,
                        'check_out_time' => null,
                        'status'         => $status,
                        'is_late'        => $isLate,
                        'keterangan'     => $isLate
                            ? 'Terlambat masuk kerja (data demo).'
                            : 'Hadir tepat waktu (data demo).',
                    ]
                );
            }
        }
    }

    private function seedAbsensiSiswa(array $kelas): void
    {
        $targetClasses = collect($kelas)->take(4);

        $dates = [];
        $cursor = Carbon::now('Asia/Jakarta')->subDays(20)->startOfDay();

        while (count($dates) < 10) {
            // MVP: Senin–Sabtu aktif; hanya Minggu (dayOfWeekIso === 7) yang non-aktif.
            if ($cursor->dayOfWeekIso !== 7) {
                $dates[] = $cursor->copy();
            }

            $cursor->addDay();
        }

        foreach ($targetClasses as $kelasModel) {
            $students = Siswa::where('kelas_id', $kelasModel->id)->get();

            foreach ($dates as $date) {
                foreach ($students as $index => $student) {
                    $status = 'Hadir';

                    if (($index + $date->day) % 17 === 0) {
                        $status = 'Sakit';
                    } elseif (($index + $date->day) % 13 === 0) {
                        $status = 'Izin';
                    } elseif (($index + $date->day) % 19 === 0) {
                        $status = 'Alfa';
                    }

                    Absensi::updateOrCreate(
                        [
                            'kelas_id' => $kelasModel->id,
                            'siswa_id' => $student->id,
                            'tanggal' => $date->format('Y-m-d'),
                        ],
                        [
                            'jam_masuk' => '07:00:00',
                            'jam_pulang' => null,
                            'status' => $status,
                            'keterangan' => 'Data dummy absensi siswa.',
                        ]
                    );
                }
            }
        }
    }

    private function seedLeaveRequests(array $users): void
    {
        $teachers = collect($users['teachers']);

        $items = [
            [
                'teacher_index' => 0,
                'jenis_izin' => 'cuti',
                'tanggal_mulai' => Carbon::now()->subDays(8)->format('Y-m-d'),
                'tanggal_selesai' => Carbon::now()->subDays(7)->format('Y-m-d'),
                'alasan' => 'Acara keluarga besar.',
                'status' => 'approved',
            ],
            [
                'teacher_index' => 1,
                'jenis_izin' => 'sakit',
                'tanggal_mulai' => Carbon::now()->subDays(3)->format('Y-m-d'),
                'tanggal_selesai' => Carbon::now()->subDays(2)->format('Y-m-d'),
                'alasan' => 'Sakit dan perlu istirahat.',
                'status' => 'approved',
            ],
            [
                'teacher_index' => 2,
                'jenis_izin' => 'izin',
                'tanggal_mulai' => Carbon::now()->addDays(2)->format('Y-m-d'),
                'tanggal_selesai' => Carbon::now()->addDays(2)->format('Y-m-d'),
                'alasan' => 'Keperluan administrasi keluarga.',
                'status' => 'pending',
            ],
            [
                'teacher_index' => 4,
                'jenis_izin' => 'cuti',
                'tanggal_mulai' => Carbon::now()->subDays(15)->format('Y-m-d'),
                'tanggal_selesai' => Carbon::now()->subDays(14)->format('Y-m-d'),
                'alasan' => 'Cuti pribadi.',
                'status' => 'rejected',
            ],
        ];

        foreach ($items as $item) {
            $teacherUser = $teachers[$item['teacher_index']]['user'];

            LeaveRequest::updateOrCreate(
                [
                    'user_id' => $teacherUser->id,
                    'tanggal_mulai' => $item['tanggal_mulai'],
                    'tanggal_selesai' => $item['tanggal_selesai'],
                    'jenis_izin' => $item['jenis_izin'],
                ],
                [
                    'alasan' => $item['alasan'],
                    'dokumen' => null,
                    'status' => $item['status'],
                    'approved_by' => $item['status'] === 'pending' ? null : $users['principal']->id,
                ]
            );
        }
    }

    private function getGradeNumber(string $className): int
    {
        if (str_contains($className, 'VI')) return 6;
        if (str_contains($className, 'V')) return 5;
        if (str_contains($className, 'IV')) return 4;
        if (str_contains($className, 'III')) return 3;
        if (str_contains($className, 'II')) return 2;

        return 1;
    }

    private function hariIndonesia(Carbon $date): string
    {
        return [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ][$date->dayOfWeekIso];
    }
}