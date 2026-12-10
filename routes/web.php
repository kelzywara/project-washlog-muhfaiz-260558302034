<?php

use App\Http\Middleware\PreventPrivatePageCaching;
use App\Livewire\Account\Password as AccountPassword;
use App\Livewire\Auth\Login;
use App\Livewire\Auth\Register;
use App\Livewire\Cashier\OrderCreate;
use App\Livewire\Cashier\OrderEdit;
use App\Livewire\Cashier\OrderQueue;
use App\Livewire\Cashier\OrderReceipt;
use App\Livewire\Cashier\OrderShow;
use App\Livewire\Customers\Chatbot as CustomerChatbot;
use App\Livewire\Customers\Create as CreateCustomer;
use App\Livewire\Customers\Edit as EditCustomer;
use App\Livewire\Customers\Index as IndexCustomers;
use App\Livewire\Customers\Notifications\Index as CustomerNotifications;
use App\Livewire\Customers\Profile\Edit as CustomerProfile;
use App\Livewire\Customers\Show as ShowCustomer;
use App\Livewire\Customers\Tracking\Index as CustomerOrderTracking;
use App\Livewire\Customers\Tracking\Show as CustomerOrderTrackingShow;
use App\Livewire\DashboardLayoutProbe;
use App\Livewire\Owner\Cashiers\Create as CreateCashier;
use App\Livewire\Owner\Cashiers\Edit as EditCashier;
use App\Livewire\Owner\Cashiers\Index as IndexCashiers;
use App\Livewire\Owner\Cashiers\ResetPassword as ResetCashierPassword;
use App\Livewire\Owner\Dashboard as OwnerDashboard;
use App\Livewire\Owner\Expenses\Index as OwnerExpenses;
use App\Livewire\Owner\Forecasts\Index as OwnerForecasts;
use App\Livewire\Owner\Reports\Index as OwnerReports;
use App\Livewire\Owner\Services\Create as CreateService;
use App\Livewire\Owner\Services\Edit as EditService;
use App\Livewire\Owner\Services\Index as IndexServices;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome');

if (app()->environment('local', 'testing')) {
    Route::view('/__dev/livewire-probe', 'livewire-probe')->name('livewire.probe');
    Route::livewire('/__dev/dashboard-layout-probe', DashboardLayoutProbe::class)
        ->middleware([PreventPrivatePageCaching::class, 'auth'])
        ->name('livewire.dashboard-probe');
}

Route::middleware('guest')->group(function (): void {
    Route::livewire('/login', Login::class)->name('login');
    Route::livewire('/register', Register::class)->name('register');
});

Route::middleware([PreventPrivatePageCaching::class, 'auth'])->group(function (): void {
    Route::livewire('/akun/password', AccountPassword::class)->name('account.password.edit');
});

Route::middleware([PreventPrivatePageCaching::class, 'auth', 'role:owner'])->prefix('owner')->name('owner.')->group(function (): void {
    Route::livewire('/dashboard', OwnerDashboard::class)->name('dashboard');

    Route::livewire('/kasir', IndexCashiers::class)->name('kasir.index');
    Route::livewire('/kasir/create', CreateCashier::class)->name('kasir.create');
    Route::livewire('/kasir/{cashier}/edit', EditCashier::class)->name('kasir.edit');
    Route::livewire('/kasir/{cashier}/password', ResetCashierPassword::class)->name('kasir.password.edit');
    Route::livewire('/laporan', OwnerReports::class)->name('reports.index');
    Route::livewire('/pengeluaran', OwnerExpenses::class)->name('expenses.index');
    Route::livewire('/prediksi', OwnerForecasts::class)->name('forecasts.index');

    Route::livewire('/pelanggan', IndexCustomers::class)->name('pelanggan.index');
    Route::livewire('/pelanggan/create', CreateCustomer::class)->name('pelanggan.create');
    Route::livewire('/pelanggan/{customer}', ShowCustomer::class)->name('pelanggan.show');
    Route::livewire('/pelanggan/{customer}/edit', EditCustomer::class)->name('pelanggan.edit');

    Route::livewire('/layanan', IndexServices::class)->name('layanan.index');
    Route::livewire('/layanan/create', CreateService::class)->name('layanan.create');
    Route::livewire('/layanan/{service}/edit', EditService::class)->name('layanan.edit');
});

Route::middleware([PreventPrivatePageCaching::class, 'auth', 'role:kasir'])->prefix('kasir')->name('kasir.')->group(function (): void {
    Route::livewire('/order/baru', OrderCreate::class)->name('order.create');
    Route::livewire('/pelanggan', IndexCustomers::class)->name('pelanggan.index');
    Route::livewire('/pelanggan/create', CreateCustomer::class)->name('pelanggan.create');
    Route::livewire('/pelanggan/{customer}', ShowCustomer::class)->name('pelanggan.show');
    Route::livewire('/pelanggan/{customer}/edit', EditCustomer::class)->name('pelanggan.edit');
});

Route::middleware([PreventPrivatePageCaching::class, 'auth', 'role:kasir,owner'])->prefix('kasir')->name('kasir.')->group(function (): void {
    Route::livewire('/dashboard', OrderQueue::class)->name('dashboard');
    Route::livewire('/order/{order}/edit', OrderEdit::class)->name('order.edit');
    Route::livewire('/order/{order}/nota', OrderReceipt::class)->name('order.receipt');
    Route::livewire('/order/{order}', OrderShow::class)->name('order.show');
});

Route::middleware([PreventPrivatePageCaching::class, 'auth', 'role:pelanggan'])->prefix('pelanggan')->name('pelanggan.')->group(function (): void {
    Route::livewire('/chatbot', CustomerChatbot::class)->name('chatbot.index');
    Route::livewire('/notifikasi', CustomerNotifications::class)->name('notifikasi');
    Route::livewire('/pesanan', CustomerOrderTracking::class)->name('pesanan');
    Route::livewire('/pesanan/{order}', CustomerOrderTrackingShow::class)->name('pesanan.show');
    Route::livewire('/profil', CustomerProfile::class)->name('profil');
});
