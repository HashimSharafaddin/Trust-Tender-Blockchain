<?php

use App\Http\Controllers\Contractor\BidController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WelcomeController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\Admin\Auth\LoginController as AdminLoginController;
use App\Http\Controllers\Admin\ClientController as AdminClientController;
use App\Http\Controllers\Admin\ContractorController as AdminContractorController;
use App\Http\Controllers\Admin\ProjectController as AdminProjectController;
use App\Http\Controllers\Admin\AdminController as AdminAdminController;
use App\Http\Controllers\Admin\AdminRoleController as AdminAdminRoleController;
use App\Http\Controllers\Admin\ProfileController as AdminProfileController;
use App\Http\Controllers\Admin\AlertController as AdminAlertController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Client\DashboardController as ClientDashboardController;
use App\Http\Controllers\Client\Auth\LoginController as ClientLoginController;
use App\Http\Controllers\Client\Auth\RegisterController as ClientRegisterController;
use App\Http\Controllers\Client\ProjectController as ClientProjectController;
use App\Http\Controllers\Client\ProfileController as ClientProfileController;
use App\Http\Controllers\Client\AlertController as ClientAlertController;
use App\Http\Controllers\Contractor\DashboardController as ContractorDashboardController;
use App\Http\Controllers\Contractor\Auth\LoginController as ContractorLoginController;
use App\Http\Controllers\Contractor\Auth\RegisterController as ContractorRegisterController;
use App\Http\Controllers\Contractor\ProfileController as ContractorProfileController;
use App\Http\Controllers\Contractor\ProjectController as ContractorProjectController;
use App\Http\Controllers\Contractor\AlertController as ContractorAlertController;
use App\Http\Controllers\NotificationRedirectController;
use App\Http\Controllers\BlockchainConfigController;
use App\Http\Controllers\CheckWalletController;

// Blockchain config for client-side Web3 (Connect Wallet, signing)
Route::get('/api/blockchain-config', BlockchainConfigController::class)->name('api.blockchain-config');

// Check if EVM wallet address is already registered (for registration duplicate check)
Route::get('/api/check-wallet', CheckWalletController::class)->name('api.check-wallet');

// Locale switching route (must be before other routes)
Route::get('/locale/{locale}', [LocaleController::class, 'switchLocale'])->name('locale.switch');

// Favicon: serve app logo (browsers often request /favicon.ico)
Route::get('/favicon.ico', function () {
    $path = public_path('favicon.ico');
    if (!file_exists($path)) {
        $path = public_path('images/logo/logo-icon.png');
    }
    if (!file_exists($path)) {
        return abort(404);
    }
    return response()->file($path, [
        'Content-Type' => 'image/png',
        'Cache-Control' => 'public, max-age=86400',
    ]);
});

// Welcome Page (Public)
Route::get('/', [WelcomeController::class, 'index'])->name('welcome');



Route::group(['prefix' => 'template', 'namespace' => 'template', 'as' => 'template.'], function () {


    Route::get('/', function () {
        return view('pages.dashboard.index', ['title' => 'Tenderer Dashboard']);
    })->name('dashboard');



// form pages
//    Route::get('/form-elements', function () {
//        return view('pages.form.form-elements', ['title' => 'Form Elements']);
//    })->name('form-elements');



// calender pages
//    Route::get('/calendar', function () {
//        return view('pages.calender', ['title' => 'Calendar']);
//    })->name('calendar');

// profile pages
    Route::get('/profile', function () {
        return view('pages.profile', ['title' => 'Profile']);
    })->name('profile');


// tables pages
//    Route::get('/basic-tables', function () {
//        return view('pages.tables.basic-tables', ['title' => 'Basic Tables']);
//    })->name('basic-tables');

// pages
//    Route::get('/blank', function () {
//        return view('pages.blank', ['title' => 'Blank']);
//    })->name('blank');

// error pages
    Route::get('/error-404', function () {
        return view('pages.errors.error-404', ['title' => 'Error 404']);
    })->name('error-404');

// chart pages
//    Route::get('/line-chart', function () {
//        return view('pages.chart.line-chart', ['title' => 'Line Chart']);
//    })->name('line-chart');
//
//    Route::get('/bar-chart', function () {
//        return view('pages.chart.bar-chart', ['title' => 'Bar Chart']);
//    })->name('bar-chart');







// ui elements pages
//    Route::get('/alerts', function () {
//        return view('pages.ui-elements.alerts', ['title' => 'Alerts']);
//    })->name('alerts');
//
//    Route::get('/avatars', function () {
//        return view('pages.ui-elements.avatars', ['title' => 'Avatars']);
//    })->name('avatars');
//
//    Route::get('/badge', function () {
//        return view('pages.ui-elements.badges', ['title' => 'Badges']);
//    })->name('badges');
//
//    Route::get('/buttons', function () {
//        return view('pages.ui-elements.buttons', ['title' => 'Buttons']);
//    })->name('buttons');
//
//    Route::get('/image', function () {
//        return view('pages.ui-elements.images', ['title' => 'Images']);
//    })->name('images');
//
//    Route::get('/videos', function () {
//        return view('pages.ui-elements.videos', ['title' => 'Videos']);
//    })->name('videos');







});




Route::group(['prefix' => 'admin', 'namespace' => 'Admin', 'as' => 'admin.'], function () {

    // Authentication routes (guest only) - accessible only via direct URL
    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [AdminLoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [AdminLoginController::class, 'login']);
    });

    // Logout route
    Route::post('/logout', [AdminLoginController::class, 'logout'])->name('logout');

    // Protected routes (authenticated admin only)
    Route::middleware(['auth.admin'])->group(function () {
        // dashboard pages
        Route::get('/dashboard', [AdminDashboardController::class, 'index'])->name('dashboard');



        Route::group(['prefix' => 'clients', 'as' => 'clients.'], function () {
            Route::get('/list', [AdminClientController::class, 'index'])->name('list');
            Route::get('/pending', [AdminClientController::class, 'pending'])->name('pending');
            Route::get('/{id}', [AdminClientController::class, 'show'])->name('show');
            Route::post('/{id}/approve', [AdminClientController::class, 'approve'])->name('approve');
            Route::get('/documents/{id}/view', [AdminClientController::class, 'viewDocument'])->name('document.view');
        });


        Route::group(['prefix' => 'projects', 'as' => 'projects.'], function () {
            Route::get('/list', [AdminProjectController::class, 'index'])->name('list');
            Route::get('/active', [AdminProjectController::class, 'active'])->name('active');
            Route::get('/evaluation', [AdminProjectController::class, 'evaluation'])->name('evaluation');
            Route::get('/ready', [AdminProjectController::class, 'ready'])->name('ready');
            Route::get('/completed', [AdminProjectController::class, 'completed'])->name('completed');
            Route::get('/{id}', [AdminProjectController::class, 'show'])->name('show');


            Route::get('/bids/{bidId}/details', [AdminProjectController::class, 'bidInfo'])->name('bids.details');
            Route::get('/bids/{bidId}/download', [AdminProjectController::class, 'downloadBidFile'])->name('bids.download');



        });



        Route::group(['prefix' => 'contractors', 'as' => 'contractors.'], function () {
            Route::get('/list', [AdminContractorController::class, 'index'])->name('list');
            Route::get('/pending', [AdminContractorController::class, 'pending'])->name('pending');
            Route::get('/{id}', [AdminContractorController::class, 'show'])->name('show');
            Route::post('/{id}/approve', [AdminContractorController::class, 'approve'])->name('approve');
            Route::get('/documents/{id}/view', [AdminContractorController::class, 'viewDocument'])->name('document.view');
        });

        // Profile
        Route::get('/profile', [AdminProfileController::class, 'index'])->name('profile');
        Route::post('/profile/update-password', [AdminProfileController::class, 'updatePassword'])->name('profile.update-password');

        // Alerts
        Route::get('/alerts', [AdminAlertController::class, 'index'])->name('alerts');
        Route::get('/notifications/{notification}/go', [NotificationRedirectController::class, 'go'])->name('notifications.go');

        // Super Admin Only Routes
        Route::middleware(['super.admin'])->group(function () {
            // Admin Management
            Route::group(['prefix' => 'admins', 'as' => 'admins.'], function () {
                Route::get('/list', [AdminAdminController::class, 'index'])->name('list');
                Route::get('/create', [AdminAdminController::class, 'create'])->name('create');
                Route::post('/store', [AdminAdminController::class, 'store'])->name('store');
                Route::patch('/{id}/update-status', [AdminAdminController::class, 'updateStatus'])->name('update-status');
            });

            // Admin Role Management
            Route::group(['prefix' => 'admin-roles', 'as' => 'admin-roles.'], function () {
                Route::get('/list', [AdminAdminRoleController::class, 'index'])->name('list');
                Route::get('/create', [AdminAdminRoleController::class, 'create'])->name('create');
                Route::post('/store', [AdminAdminRoleController::class, 'store'])->name('store');
                Route::get('/{id}/edit', [AdminAdminRoleController::class, 'edit'])->name('edit');
                Route::put('/{id}/update', [AdminAdminRoleController::class, 'update'])->name('update');
            });
        });
    });

});





Route::group(['prefix' => 'client', 'namespace' => 'Client', 'as' => 'client.'], function () {

    // Authentication routes (guest only)
    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [ClientLoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [ClientLoginController::class, 'login']);

        Route::get('/register', [ClientRegisterController::class, 'showRegistrationForm'])->name('register');
        Route::post('/register', [ClientRegisterController::class, 'register']);
    });

    // Logout route
    Route::post('/logout', [ClientLoginController::class, 'logout'])->name('logout');

    // Protected routes (authenticated client only)
    Route::middleware(['auth.client', 'verify.client'])->group(function () {

        Route::get('/dashboard', [ClientDashboardController::class, 'index'])->name('dashboard');


        Route::group(['prefix' => 'projects', 'as' => 'projects.'], function () {
            Route::get('/list', [ClientProjectController::class, 'index'])->name('list');
            Route::get('/create', [ClientProjectController::class, 'create'])->name('create');
            Route::post('/prepare', [ClientProjectController::class, 'prepareProject'])->name('prepare');
            Route::post('/store', [ClientProjectController::class, 'store'])->name('store');
            Route::post('/confirm-blockchain-tx', [ClientProjectController::class, 'confirmProjectBlockchainTx'])->name('confirm-blockchain-tx');
            Route::get('/{id}/edit', [ClientProjectController::class, 'edit'])->name('edit');
            Route::put('/{id}', [ClientProjectController::class, 'update'])->name('update');
            Route::get('/attachment/{id}/download', [ClientProjectController::class, 'downloadAttachment'])->name('attachment.download');




            // Bid details Routes
            Route::get('/bids/{bidId}/details', [ClientProjectController::class, 'bidInfo'])->name('bids.details');
            Route::get('/bids/{bidId}/download', [ClientProjectController::class, 'downloadBidFile'])->name('bids.download');



            // Technical Evaluation Routes
            Route::post('/{id}/start-technical-evaluation', [ClientProjectController::class, 'startTechnicalEvaluation'])->name('start-technical-evaluation');
            Route::get('/{id}/bids-for-evaluation', [ClientProjectController::class, 'bidsForEvaluation'])->name('bids-for-evaluation');
            Route::get('/bids/{bidId}/evaluate', [ClientProjectController::class, 'evaluateBid'])->name('bids.evaluate');
            Route::post('/bids/{bidId}/update-technical-status', [ClientProjectController::class, 'updateBidTechnicalStatus'])->name('bids.update-technical-status');

            // Open Tender (GET fallback renders auto-POST form, POST does the actual opening)
            Route::get('/{id}/open', [ClientProjectController::class, 'openViaGet']);
            Route::post('/{id}/open', [ClientProjectController::class, 'open'])->name('open');

            Route::get('/{id}', [ClientProjectController::class, 'show'])->name('show');
        });

        // Profile
        Route::get('/profile', [ClientProfileController::class, 'index'])->name('profile');
        Route::post('/profile/update-password', [ClientProfileController::class, 'updatePassword'])->name('profile.update-password');
        Route::post('/profile/update-logo', [ClientProfileController::class, 'updateLogo'])->name('profile.update-logo');

        // Alerts
        Route::get('/alerts', [ClientAlertController::class, 'index'])->name('alerts');
        Route::get('/notifications/{notification}/go', [NotificationRedirectController::class, 'go'])->name('notifications.go');
    });

});



Route::group(['prefix' => 'contractor', 'namespace' => 'Contractor', 'as' => 'contractor.'], function () {

    // Authentication routes (guest only)
    Route::middleware(['guest'])->group(function () {
        Route::get('/login', [ContractorLoginController::class, 'showLoginForm'])->name('login');
        Route::post('/login', [ContractorLoginController::class, 'login']);

        Route::get('/register', [ContractorRegisterController::class, 'showRegistrationForm'])->name('register');
        Route::post('/register', [ContractorRegisterController::class, 'register']);
    });

    // Logout route
    Route::post('/logout', [ContractorLoginController::class, 'logout'])->name('logout');

    // Protected routes (authenticated contractor only)
    Route::middleware(['auth.contractor', 'verify.contractor'])->group(function () {
        // dashboard pages

//        Route::get('/dashboard', function () {
//            return view('contractor-views.pages.dashboard.index', ['title' => 'Contractor Dashboard']);
//        })->name('dashboard');

        Route::get('/dashboard', [ContractorDashboardController::class, 'index'])->name('dashboard');


        Route::group(['prefix' => 'projects', 'as' => 'projects.'], function () {
            Route::get('/available', [ContractorProjectController::class, 'available'])->name('available');
            Route::get('/current', [ContractorProjectController::class, 'current'])->name('current');
            Route::get('/ongoing', [ContractorProjectController::class, 'ongoing'])->name('ongoing');
            Route::get('/completed', [ContractorProjectController::class, 'completed'])->name('completed');
            Route::get('/{id}', [ContractorProjectController::class, 'show'])->name('show');


            // Bid details Routes
            Route::get('/bids/{bidId}', [ContractorProjectController::class, 'bidInfo'])->name('bids.details');
            Route::get('/bids/{bidId}/download', [ContractorProjectController::class, 'downloadBidFile'])->name('bids.download');



        });

        // Bids
        Route::group(['prefix' => 'bids', 'as' => 'bids.'], function () {
            Route::get('/create/{project}', [BidController::class, 'create'])->name('create');
            Route::post('/store', [BidController::class, 'store'])->name('store');
            Route::post('/confirm-blockchain-tx', [BidController::class, 'confirmBidBlockchainTx'])->name('confirm-blockchain-tx');
        });

        // Profile
        Route::get('/profile', [ContractorProfileController::class, 'index'])->name('profile');
        Route::post('/profile/update-password', [ContractorProfileController::class, 'updatePassword'])->name('profile.update-password');
        Route::post('/profile/update-logo', [ContractorProfileController::class, 'updateLogo'])->name('profile.update-logo');

        // Alerts
        Route::get('/alerts', [ContractorAlertController::class, 'index'])->name('alerts');
        Route::get('/notifications/{notification}/go', [NotificationRedirectController::class, 'go'])->name('notifications.go');
    });

});























