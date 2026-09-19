<?php

use App\Http\Controllers\Api\AnakPaController;
use App\Http\Controllers\Api\AttendanceReportController;
use App\Http\Controllers\Api\AuditLogController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BlesscomnController;
use App\Http\Controllers\Api\BlesscomnSplitController;
use App\Http\Controllers\Api\BukuController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\LaporanPaController;
use App\Http\Controllers\Api\PembimbingController;
use App\Http\Controllers\Api\PemuridanReportController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WilayahController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware(['auth:sanctum', \App\Http\Middleware\RegionalAccess::class])->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/jemaat/matches', [\App\Http\Controllers\Api\JemaatController::class, 'matches']);
    Route::post('/jemaat/{id}/restore', [\App\Http\Controllers\Api\JemaatController::class, 'restore']);
    Route::post('/jemaat/{jemaat}/transfer', [\App\Http\Controllers\Api\JemaatController::class, 'transfer']);
    Route::apiResource('jemaat', \App\Http\Controllers\Api\JemaatController::class)->parameters(['jemaat' => 'jemaat'])->withTrashed(['show']);
    Route::get('/blesscomns/{blesscomn}/members', [\App\Http\Controllers\Api\JemaatController::class, 'members']);
    Route::post('/blesscomns/{blesscomn}/members', [\App\Http\Controllers\Api\JemaatController::class, 'assignMember']);
    Route::get('/postal', [\App\Http\Controllers\Api\PostalController::class, 'index']);
    Route::get('/postal/imports', [\App\Http\Controllers\Api\PostalController::class, 'imports']);
    Route::post('/postal/imports', [\App\Http\Controllers\Api\PostalController::class, 'store']);
    Route::get('/ignite/analytics', \App\Http\Controllers\Api\IgniteAnalyticsController::class);
    Route::get('/ignite/pending', [\App\Http\Controllers\Api\IgniteController::class, 'pending']);
    Route::post('/ignite/pending/{pending}/resolve', [\App\Http\Controllers\Api\IgniteController::class, 'resolve']);
    Route::get('/ignite/sessions', [\App\Http\Controllers\Api\IgniteController::class, 'index']);
    Route::post('/ignite/sessions', [\App\Http\Controllers\Api\IgniteController::class, 'store']);
    Route::patch('/ignite/sessions/{session}', [\App\Http\Controllers\Api\IgniteController::class, 'update']);
    Route::get('/ignite/sessions/{session}/roster', [\App\Http\Controllers\Api\IgniteController::class, 'roster']);
    Route::get('/ignite/sessions/{session}/attendance/{jemaat}', [\App\Http\Controllers\Api\IgniteController::class, 'attendance'])->withTrashed();
    Route::put('/ignite/sessions/{session}/attendance', [\App\Http\Controllers\Api\IgniteController::class, 'mark']);
    Route::put('/ignite/sessions/{session}/pending', [\App\Http\Controllers\Api\IgniteController::class, 'markPending']);
    Route::post('/ignite/sessions/{session}/complete', [\App\Http\Controllers\Api\IgniteController::class, 'complete']);

    Route::get('/dashboard', [DashboardController::class, 'index']);

    Route::get('/blesscomns/deleted', [BlesscomnController::class, 'deleted']);
    Route::post('/blesscomns/{id}/restore', [BlesscomnController::class, 'restore']);
    Route::apiResource('blesscomns', BlesscomnController::class);

    Route::apiResource('attendance', AttendanceReportController::class);
    Route::apiResource('splits', BlesscomnSplitController::class)->only(['index', 'store', 'show']);

    Route::apiResource('wilayahs', WilayahController::class)->except(['create', 'edit']);

    Route::get('/buku/deleted', [BukuController::class, 'deleted']);
    Route::post('/buku/{id}/restore', [BukuController::class, 'restore']);
    Route::apiResource('buku', BukuController::class);

    Route::get('/pembimbing/options', [PembimbingController::class, 'options']);
    Route::get('/pembimbing/deleted', [PembimbingController::class, 'deleted']);
    Route::post('/pembimbing/{id}/restore', [PembimbingController::class, 'restore']);
    Route::apiResource('pembimbing', PembimbingController::class);

    Route::get('/anak-pa/options', [AnakPaController::class, 'options']);
    Route::get('/anak-pa/deleted', [AnakPaController::class, 'deleted']);
    Route::post('/anak-pa/{id}/restore', [AnakPaController::class, 'restore']);
    Route::apiResource('anak-pa', AnakPaController::class);

    Route::get('/laporan-pa/deleted', [LaporanPaController::class, 'deleted']);
    Route::post('/laporan-pa/{id}/restore', [LaporanPaController::class, 'restore']);
    Route::apiResource('laporan-pa', LaporanPaController::class);

    Route::get('/pemuridan/reports', [PemuridanReportController::class, 'index']);

    Route::get('/reports/activity', [ReportController::class, 'activity']);
    Route::get('/reports/splits', [ReportController::class, 'splits']);
    Route::get('/reports/average-attendance', [ReportController::class, 'averageAttendance']);
    Route::get('/reports/newcomers', [ReportController::class, 'newcomers']);
    Route::get('/reports/inactive', [ReportController::class, 'inactive']);
    Route::get('/reports/deleted', [ReportController::class, 'deleted']);
    Route::get('/reports/new-blesscomn', [ReportController::class, 'newBlesscomn']);

    Route::apiResource('users', UserController::class);
    Route::get('/audit-logs', [AuditLogController::class, 'index']);
});
