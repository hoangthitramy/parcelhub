<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CodController;
use App\Http\Controllers\DriverController;
use App\Http\Controllers\HubController;
use App\Http\Controllers\PostmanController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\ShipmentController;
use Illuminate\Support\Facades\Route;

// Công khai: tra cứu hành trình, tính cước.
Route::get('/', [PublicController::class, 'home'])->name('home');
Route::get('/tra-cuu', [PublicController::class, 'track'])->name('track');
Route::post('/tinh-cuoc', [PublicController::class, 'quote'])->name('quote')->middleware('throttle:30,1');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/demo-login/{role}', [AuthController::class, 'demo'])->name('demo-login');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');

    // Khách hàng, nhân viên tiếp nhận: tạo / hủy / sửa bưu gửi.
    Route::middleware('role:customer,receptionist,admin')->group(function () {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
        Route::post('/shipments/{shipment}/cancel', [ShipmentController::class, 'cancel'])->name('shipments.cancel');
    });
    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');
    Route::get('/shipments/{shipment}/label', [ShipmentController::class, 'label'])->name('shipments.label');

    // Bưu tá.
    Route::middleware('role:postman')->prefix('postman')->name('postman.')->group(function () {
        Route::get('/', [PostmanController::class, 'index'])->name('index');
        Route::post('/tasks/{task}/pickup', [PostmanController::class, 'pickup'])->name('pickup');
        Route::post('/tasks/{task}/deliver', [PostmanController::class, 'deliver'])->name('deliver');
        Route::post('/tasks/{task}/fail', [PostmanController::class, 'fail'])->name('fail');
    });

    // Nhân viên bưu cục.
    Route::middleware('role:hub_staff')->prefix('hub')->name('hub.')->group(function () {
        Route::get('/', [HubController::class, 'index'])->name('index');
        Route::post('/receive', [HubController::class, 'receiveShipment'])->name('receive');
        Route::post('/bags', [HubController::class, 'openBag'])->name('bags.open');
        Route::get('/bags/{bag}', [HubController::class, 'showBag'])->name('bags.show');
        Route::post('/bags/{bag}/receive', [HubController::class, 'receiveBag'])->name('bags.receive');
        Route::post('/bags/{bag}/items', [HubController::class, 'addToBag'])->name('bags.add');
        Route::delete('/bags/{bag}/items/{shipment:id}', [HubController::class, 'removeFromBag'])->name('bags.remove');
        Route::post('/bags/{bag}/seal', [HubController::class, 'sealBag'])->name('bags.seal');
        Route::post('/bags/{bag}/handover', [HubController::class, 'handOver'])->name('bags.handover');
    });

    // Tài xế.
    // Đối soát tiền thu hộ: nhân viên bưu cục và quản trị viên.
    Route::middleware('role:hub_staff,admin')->prefix('cod')->name('cod.')->group(function () {
        Route::get('/', [CodController::class, 'index'])->name('index');
        Route::post('/postmen/{postman}', [CodController::class, 'remit'])->name('remit');
        Route::get('/receipts/{remittance}', [CodController::class, 'receipt'])->name('receipt');
    });

    Route::middleware('role:driver')->prefix('driver')->name('driver.')->group(function () {
        Route::get('/', [DriverController::class, 'index'])->name('index');
        Route::get('/trips/{trip}', [DriverController::class, 'show'])->name('trips.show');
        Route::post('/trips/{trip}/depart', [DriverController::class, 'depart'])->name('trips.depart');
        Route::post('/trips/{trip}/arrive', [DriverController::class, 'arrive'])->name('trips.arrive');
        Route::post('/trips/{trip}/incidents', [DriverController::class, 'incident'])->name('trips.incident');
    });

    // Quản trị viên.
    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\ReportController::class)->name('reports');

        Route::get('/network', [Admin\NetworkController::class, 'index'])->name('network');
        Route::post('/offices', [Admin\NetworkController::class, 'storeOffice'])->name('offices.store');
        Route::put('/offices/{office}', [Admin\NetworkController::class, 'updateOffice'])->name('offices.update');
        Route::post('/offices/{office}/toggle', [Admin\NetworkController::class, 'toggleOffice'])->name('offices.toggle');
        Route::post('/links', [Admin\NetworkController::class, 'storeLink'])->name('links.store');
        Route::post('/links/{link}/toggle', [Admin\NetworkController::class, 'toggleLink'])->name('links.toggle');

        Route::get('/users', [Admin\UserController::class, 'index'])->name('users');
        Route::post('/users', [Admin\UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [Admin\UserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/toggle', [Admin\UserController::class, 'toggle'])->name('users.toggle');

        Route::get('/assignments', [Admin\AssignmentController::class, 'index'])->name('assignments');
        Route::post('/assignments/pickup', [Admin\AssignmentController::class, 'pickup'])->name('assignments.pickup');
        Route::post('/assignments/delivery', [Admin\AssignmentController::class, 'delivery'])->name('assignments.delivery');
        Route::post('/assignments/trips', [Admin\AssignmentController::class, 'trip'])->name('assignments.trip');
    });
});
