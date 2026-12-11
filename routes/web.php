<?php

use App\Http\Controllers\Admin\JadwalController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\Admin\RekapKehadiranController;
use App\Http\Controllers\Admin\ReportExportController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\TahunAjaranController;
use App\Http\Controllers\Admin\WaliKelasController;
use App\Http\Controllers\Admin\TeacherAttendanceController;
use App\Http\Controllers\Admin\LeaveRequestApprovalController;

use App\Http\Controllers\Guru\AbsensiController;
use App\Http\Controllers\Guru\KehadiranController;
use App\Http\Controllers\Guru\RekapAbsensiController;
use App\Http\Controllers\Guru\StudentAttendanceController;
use App\Http\Controllers\Guru\LeaveRequestController;

use App\Http\Controllers\Principal\DecisionSupportController;
use App\Http\Controllers\HomeController;
use App\Http\Middleware\AdminMiddleware;
use App\Http\Middleware\isGuru;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Auth::routes(['register' => false]);

Route::get('/', [HomeController::class, 'redirectByRole'])->name('dashboard.redirect');

Route::middleware(['auth', isGuru::class])
    ->name('guru.')
    ->group(function () {
        Route::get('/dashboard', [HomeController::class, 'dashboardGuru'])->name('dashboard');
        Route::get('/profile', [HomeController::class, 'profileGuru'])->name('profile');

        Route::get('/attendance', [StudentAttendanceController::class, 'index'])->name('attendance.index');
        Route::get('/attendance/{kelasId}', function ($kelasId) {
            return redirect()->route('guru.attendance.index');
        })->name('attendance.form');
        // Route::post('/attendance', [StudentAttendanceController::class, 'store'])->name('attendance.store');
        Route::post('/attendance', function () {
            return redirect()->route('guru.attendance.index')
                ->with('error', 'Gunakan halaman absensi kelas sesuai jadwal.');
        })->name('attendance.store');
        Route::get('/attendance/{kelasId}/history', [StudentAttendanceController::class, 'history'])->name('attendance.history');
        Route::get('/attendance/{kelasId}/{tanggal}/edit', [StudentAttendanceController::class, 'edit'])->name('attendance.edit');
        Route::put('/attendance/{kelasId}/{tanggal}', [StudentAttendanceController::class, 'update'])->name('attendance.update');
        
        Route::get('/absensi/jadwal/{jadwal}', [AbsensiController::class, 'showByJadwal'])->name('absensi.showByJadwal');
        Route::post('/absensi/storeManual', [AbsensiController::class, 'storeManual'])->name('absensi.storeManual');
        Route::post('/absensi/storeBulk', [AbsensiController::class, 'storeBulk'])->name('absensi.storeBulk');
        Route::post('/absensi/storeQr', [AbsensiController::class, 'storeQr'])->name('absensi.storeQr');
Route::post('/absensi/check-in-harian', [AbsensiController::class, 'checkInHarian'])->name('absensi.checkInHarian');
        
        Route::get('/kehadiran', [KehadiranController::class, 'index'])->name('kehadiran.index');
        Route::get('/kehadiran/{id}', [KehadiranController::class, 'show'])->name('kehadiran.show');
        Route::get('/kehadiran/{id}/detail/{tanggal}', [KehadiranController::class, 'detail'])->name('kehadiran.detail');

        Route::get('/rekap-absensi', [RekapAbsensiController::class, 'index'])->name('rekap-absensi.index');
        Route::get('/rekap-absensi/{id}', [RekapAbsensiController::class, 'show'])->name('rekap-absensi.show');

        Route::resource('/leave-request', LeaveRequestController::class)
            ->only(['index', 'create', 'store', 'show', 'destroy']);
        Route::get('/leave-request/{leaveRequest}/dokumen', [LeaveRequestController::class, 'downloadDokumen'])
            ->name('leave-request.dokumen');
    });

Route::middleware(['auth', AdminMiddleware::class])
    ->prefix('admin')
    ->group(function () {
        Route::get('/', [HomeController::class, 'dashboardAdmin'])->name('admin.dashboard');
        Route::get('profile', [HomeController::class, 'profileAdmin'])->name('admin.profile');
        /*
         * ->only() / ->except() di sini bukan sekadar rapi: Route::resource
         * mendaftarkan SEMUA method bawaan, termasuk yang tidak ada di
         * controller (jadwal.show, teacher-attendance.show) atau yang
         * isinya kosong (kelas.show, wali-kelas.show). Route semacam itu
         * mengembalikan 500 begitu ada yang membukanya, dan tidak ada satu
         * pun view yang menautkannya.
         */
        Route::resource('tahun-ajaran', TahunAjaranController::class)
            ->only(['index', 'store', 'update', 'destroy']); // create/edit/show pakai modal di index
        Route::resource('wali-kelas', WaliKelasController::class)
            ->except(['show']);
        Route::resource('kelas', KelasController::class)
            ->except(['show']);
        Route::resource('jadwal', JadwalController::class)
            ->except(['show']);
        Route::get('jadwal/export/pdf', [JadwalController::class, 'exportPdf'])->name('jadwal.export.pdf');
        Route::get('jadwal/export/excel', [JadwalController::class, 'exportExcel'])->name('jadwal.export.excel');
        Route::resource('siswa', SiswaController::class);
        Route::get('siswa/kelas/{id}', [SiswaController::class, 'filterKelas'])->name('siswa.filter');
        Route::get('siswa/download-qr-code/{id}', [SiswaController::class, 'qrCodedownload'])->name('siswa.qr-code.download');
        Route::get('siswa/download-kartu-pelajar/{id}', [SiswaController::class, 'kartuPelajarDownload'])->name('siswa.kartu-pelajar.download');

        Route::resource('teacher-attendance', TeacherAttendanceController::class)
            ->except(['show']);
        Route::get('teacher-attendance-recap', [TeacherAttendanceController::class, 'recap'])->name('admin.teacher-attendance.recap');

        Route::get('leave-request', [LeaveRequestApprovalController::class, 'index'])->name('admin.leave-request.index');
        Route::get('leave-request/{leaveRequest}', [LeaveRequestApprovalController::class, 'show'])->name('admin.leave-request.show');
        Route::get('leave-request/{leaveRequest}/dokumen', [LeaveRequestApprovalController::class, 'downloadDokumen'])->name('admin.leave-request.dokumen');
        Route::post('leave-request/{leaveRequest}/approve', [LeaveRequestApprovalController::class, 'approve'])->name('admin.leave-request.approve');
        Route::post('leave-request/{leaveRequest}/reject', [LeaveRequestApprovalController::class, 'reject'])->name('admin.leave-request.reject');

        Route::prefix('reports')->group(function () {
            Route::get('teacher-attendance', [ReportExportController::class, 'teacherAttendanceReport'])->name('admin.report.teacher-attendance');
            Route::get('student-attendance', [ReportExportController::class, 'studentAttendanceReport'])->name('admin.report.student-attendance');
            Route::get('leave-requests', [ReportExportController::class, 'leaveRequestReport'])->name('admin.report.leave-requests');
            Route::get('teacher-discipline', [ReportExportController::class, 'teacherDisciplineReport'])->name('admin.report.teacher-discipline');
        });

        Route::get('pengaturan', [PengaturanController::class, 'index'])->name('pengaturan.index');
        Route::post('pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');

        Route::get('kehadiran', [RekapKehadiranController::class, 'kehadiran'])->name('admin.kehadiran');
        Route::get('kehadiran/{id}', [RekapKehadiranController::class, 'showKehadiran'])->name('admin.kehadiran.show');
        Route::get('kehadiran/{id}/detail/{tanggal}', [RekapKehadiranController::class, 'detailKehadiran'])->name('admin.kehadiran.detail');

        Route::get('rekap-absensi', [RekapKehadiranController::class, 'rekap'])->name('admin.rekap-absensi.index');
        Route::get('rekap-absensi/{id}', [RekapKehadiranController::class, 'showRekap'])->name('admin.rekap-absensi.show');
    });

Route::middleware(['auth', 'principal'])
    ->prefix('principal')
    ->group(function () {
        Route::get('/', [HomeController::class, 'dashboardPrincipal'])->name('principal.dashboard');
        Route::get('decision-support', [DecisionSupportController::class, 'index'])->name('principal.decision-support.index');
        Route::get('profile', [HomeController::class, 'profilePrincipal'])->name('principal.profile');
        Route::get('teacher-attendance', [TeacherAttendanceController::class, 'index'])->name('principal.teacher-attendance.index');
        Route::get('leave-request', [LeaveRequestApprovalController::class, 'index'])->name('principal.leave-request.index');
        Route::get('leave-request/{leaveRequest}', [LeaveRequestApprovalController::class, 'show'])->name('principal.leave-request.show');
        Route::get('leave-request/{leaveRequest}/dokumen', [LeaveRequestApprovalController::class, 'downloadDokumen'])->name('principal.leave-request.dokumen');

        Route::post('leave-request/{leaveRequest}/approve', [LeaveRequestApprovalController::class, 'approve'])->name('principal.leave-request.approve');
        Route::post('leave-request/{leaveRequest}/reject', [LeaveRequestApprovalController::class, 'reject'])->name('principal.leave-request.reject');
    });
