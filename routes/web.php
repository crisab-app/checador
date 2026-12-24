<?php

use App\Http\Controllers\Auth\EmployeeLoginController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Company\BranchController;
use App\Http\Controllers\Company\DashboardController as CompanyDashboardController;
use App\Http\Controllers\Company\EmployeeController;
use App\Http\Controllers\Company\KioskController;
use App\Http\Controllers\Employee\CheckInController as EmployeeCheckInController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Superadmin\CompanyController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Company\ReportController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', function () {
    $user = Auth::user();

    if ($user->isSuperadmin()) {
        return redirect()->route('superadmin.companies.index');
    }

    if ($user->hasRole('Admin Empresa')) {
        return redirect()->route('company.dashboard');
    }

    if ($user->hasRole('Empleado')) {
        return redirect()->route('employee.checkin.index');
    }

    return view('dashboard');
})->middleware(['auth', 'active.account'])->name('dashboard');

Route::middleware(['auth', 'active.account'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Zona exclusiva Superadmin
Route::middleware(['auth', 'active.account', 'role:Superadmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::get('/companies', [CompanyController::class, 'index'])->name('companies.index');
        Route::get('/companies/create', [CompanyController::class, 'create'])->name('companies.create');
        Route::post('/companies', [CompanyController::class, 'store'])->name('companies.store');
        Route::patch('/companies/{company}/toggle', [CompanyController::class, 'toggleStatus'])->name('companies.toggle');
        Route::post('/companies/parse-csf', [\App\Http\Controllers\Superadmin\CompanyController::class, 'parseCsf'])
        ->name('companies.parse-csf');
        Route::get('/companies/{company}/edit', [\App\Http\Controllers\Superadmin\CompanyController::class, 'edit'])
        ->name('companies.edit');
        Route::put('/companies/{company}', [\App\Http\Controllers\Superadmin\CompanyController::class, 'update'])
            ->name('companies.update');
        Route::patch('/companies/{company}/admin-password', [\App\Http\Controllers\Superadmin\CompanyController::class, 'resetAdminPassword'])
            ->name('companies.admin-password');
    });

// Zona exclusiva Administrador de Empresa
Route::middleware(['auth', 'active.account', 'role:Admin Empresa'])
    ->prefix('empresa')
    ->name('company.')
    ->group(function () {
        Route::get('/panel', [CompanyDashboardController::class, 'index'])->name('dashboard');
        Route::post('/fiscal/parse-csf', [CompanyDashboardController::class, 'parseCsf'])->name('fiscal.parse');
        Route::put('/fiscal', [CompanyDashboardController::class, 'updateFiscal'])->name('fiscal.update');

        Route::get('/sucursales', [BranchController::class, 'index'])->name('branches.index');
        Route::post('/sucursales', [BranchController::class, 'store'])->name('branches.store');
        Route::patch('/sucursales/{branch}/toggle', [BranchController::class, 'toggleStatus'])->name('branches.toggle');

        Route::get('/empleados', [EmployeeController::class, 'index'])->name('employees.index');
        Route::get('/empleados/crear', [EmployeeController::class, 'create'])->name('employees.create');
        Route::post('/empleados', [EmployeeController::class, 'store'])->name('employees.store');

        // Carga masiva de empleados (CSV)
        Route::get('/empleados/importar', [EmployeeController::class, 'importForm'])->name('employees.import.form');
        Route::get('/empleados/plantilla', [EmployeeController::class, 'downloadTemplate'])->name('employees.template');
        Route::post('/empleados/importar', [EmployeeController::class, 'import'])->name('employees.import');

        Route::get('/empleados/{employee}/editar', [EmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/empleados/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
        Route::patch('/empleados/{employee}/estatus', [EmployeeController::class, 'toggleStatus'])->name('employees.toggle-status');
        Route::delete('/empleados/{employee}', [EmployeeController::class, 'destroy'])->name('employees.destroy');

        Route::get('/kiosco', [KioskController::class, 'index'])->name('kiosk.index');
        Route::post('/kiosco/registrar', [KioskController::class, 'checkIn'])->name('kiosk.checkin');

        Route::get('/reportes', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reportes/dia', [ReportController::class, 'daily'])->name('reports.daily');
        Route::get('/reportes/bitacora', [ReportController::class, 'log'])->name('reports.log');
        Route::get('/reportes/exportar/resumen', [ReportController::class, 'exportSummary'])->name('reports.export.summary');
        Route::get('/reportes/exportar/detalle', [ReportController::class, 'exportDetail'])->name('reports.export.detail');
    });

// Zona exclusiva Empleado (Checador Móvil GPS)
Route::middleware(['auth', 'active.account', 'role:Empleado'])
    ->prefix('empleado')
    ->name('employee.')
    ->group(function () {
        Route::get('/checar', [EmployeeCheckInController::class, 'index'])->name('checkin.index');
        Route::post('/checar', [EmployeeCheckInController::class, 'store'])->name('checkin.store');
    });

Route::middleware('guest')->group(function () {
    Route::get('/acceso-empleado', [EmployeeLoginController::class, 'create'])->name('employee.login');
    Route::post('/acceso-empleado', [EmployeeLoginController::class, 'store'])->name('employee.login.store');
});

Route::get('/auth/google/redirect', [GoogleAuthController::class, 'redirect'])->name('auth.google.redirect');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->name('auth.google.callback');

require __DIR__.'/auth.php';