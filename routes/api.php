<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\SharedLinkController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

// Document routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('documents', DocumentController::class);
    Route::get('documents/{document}/download', [DocumentController::class, 'download'])
        ->name('documents.download');
    Route::get('documents/statistics/overview', [DocumentController::class, 'statistics'])
        ->name('documents.statistics');
});

// Audit log routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('audit-logs', [AuditLogController::class, 'index'])
        ->name('audit-logs.index');
    Route::get('audit-logs/{auditLog}', [AuditLogController::class, 'show'])
        ->name('audit-logs.show');
    Route::get('audit-logs/statistics/overview', [AuditLogController::class, 'statistics'])
        ->name('audit-logs.statistics');
    Route::get('audit-logs/document/{documentId}', [AuditLogController::class, 'forDocument'])
        ->name('audit-logs.document');
    Route::get('audit-logs/user/{userId}', [AuditLogController::class, 'forUser'])
        ->name('audit-logs.user');
    Route::get('audit-logs/export/csv', [AuditLogController::class, 'export'])
        ->name('audit-logs.export');
    Route::get('audit-logs/export/{filename}', [AuditLogController::class, 'downloadExport'])
        ->name('audit-logs.download-export');
    Route::get('audit-logs/recent/activity', [AuditLogController::class, 'recentActivity'])
        ->name('audit-logs.recent');
});

// Shared link routes
Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('shared-links', SharedLinkController::class)->except(['create', 'edit']);
    Route::post('documents/{document}/shared-links', [SharedLinkController::class, 'store'])
        ->name('shared-links.store');
});

// Public shared link access (no authentication required)
Route::group(['prefix' => 'shared'], function () {
    Route::get('{token}', [SharedLinkController::class, 'access'])
        ->name('shared.access');
    Route::get('{token}/download', [SharedLinkController::class, 'download'])
        ->name('shared.download');
});
