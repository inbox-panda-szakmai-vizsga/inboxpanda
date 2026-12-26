<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\ChatMessageController;
use App\Http\Controllers\CustomerAuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\Internal\WorkspaceController as InternalWorkspaceController;
use App\Http\Controllers\InvitationAcceptController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\StaffAuthController;
use App\Http\Controllers\TicketCategoryController;
use App\Http\Controllers\TicketController;
use App\Http\Controllers\TicketMessageController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WidgetController;
use App\Http\Controllers\WorkspaceController;
use App\Http\Middleware\InternalAPIAuth;
use App\Http\Middleware\ResolveWorkspace;
use Illuminate\Http\Request;

if (app()->environment(['local', 'staging'])) {
    Route::any('/debug', function (Request $request) {
        return response()->json([
            'method' => $request->getRealMethod(),
            'host' => $request->getHost(),
            'url' => $request->fullUrl(),
            'query' => $request->getQueryString(),
            'body' => $request->getContent(),
            'headers' => array_map(fn (array $values): string => implode(', ', $values), $request->headers->all()),
        ]);
    });
}

Route::prefix('v1')->group(function () {

    Route::group([
        'prefix' => 'internal',
        'middleware' => [InternalAPIAuth::class],
        'controller' => InternalWorkspaceController::class,
        'as' => 'internal.',
    ], function () {
        Route::post('/workspaces', 'provision')->name('workspaces.provision');
        Route::post('/workspaces/{workspace:subscription_id}/retry-provisioning-email', 'retry_provision_email')->whereNumber('workspace')->name('workspaces.retry-email');
        Route::get('/workspaces/{workspace:subscription_id}', 'show')->whereNumber('workspace')->name('workspaces.show');
        Route::patch('/workspaces/{workspace:subscription_id}', 'update')->whereNumber('workspace')->name('workspaces.update');
    });

    Route::middleware('throttle:global')->group(function () {

        $domain = Uri::of(config('app.url'))->host();
        $tenant_route = "{tenant}.{$domain}";

        Route::domain($tenant_route)->middleware(ResolveWorkspace::class)->group(function () {

            /*
            * Public: embeddable widgets, contact form and sign-in flows.
            */
            Route::get('/widget', [WidgetController::class, 'show'])->name('widget.show');

            Route::post('/chats', [ChatController::class, 'store'])->name('chats.store');
            Route::post('/tickets', [TicketController::class, 'store'])->name('tickets.store');

            // customer login: login -> create otp -> validate otp
            Route::post('/customer/otp', [CustomerAuthController::class, 'requestOtp'])->middleware('throttle:customer-otp')->name('customer.otp.store');
            Route::post('/customer/login', [CustomerAuthController::class, 'login'])->middleware('throttle:failed-attempts')->name('customer.login');

            // staff login
            Route::post('/login', [StaffAuthController::class, 'store'])->middleware('throttle:failed-attempts')->name('login');
            Route::post('/forgot-password', [StaffAuthController::class, 'forgotPassword'])->name('password.email');
            Route::post('/reset-password', [StaffAuthController::class, 'resetPassword'])->middleware('throttle:failed-attempts')->name('password.store');

            Route::get('/invitations/{token}', [InvitationAcceptController::class, 'show'])->middleware('throttle:failed-attempts')->name('invitations.accept.show');
            Route::post('/invitations/{token}/accept', [InvitationAcceptController::class, 'store'])->middleware('throttle:failed-attempts')->name('invitations.accept.store');

            /*
            * Customer portal, authenticated with the session started by the OTP login.
            */

            Route::prefix('customer')
                ->name('customer.')
                ->middleware('auth:customer')
                ->group(function () {
                    Route::get('/', [CustomerAuthController::class, 'show'])->name('show');
                    Route::post('/logout', [CustomerAuthController::class, 'logout'])->name('logout');

                    Route::apiResource('tickets', TicketController::class)->only(['index', 'show']);
                    Route::apiResource('tickets.messages', TicketMessageController::class)->only(['index', 'store']);
                    Route::post('/attachments', [AttachmentController::class, 'store'])->name('attachments.store');
                });

            /*
            * Staff and chat visitors. The chat message, chat update and attachment
            * upload routes are shared with the visitor token issued by `POST /chats`;
            * policies tell the two apart.
            */
            Route::middleware('auth:staff')->group(function () {
                Route::get('/user', [StaffAuthController::class, 'show'])->name('user');
                Route::post('/logout', [StaffAuthController::class, 'destroy'])->name('logout');

                Route::apiSingleton('workspace', WorkspaceController::class);
                Route::apiResource('users', UserController::class)->except(['store']);
                Route::apiResource('invitations', InvitationController::class)->only(['index', 'store', 'destroy']);
                Route::apiResource('ticket-categories', TicketCategoryController::class);

                Route::apiResource('tickets', TicketController::class)->only(['index', 'show', 'update']);
                Route::apiResource('tickets.messages', TicketMessageController::class)->only(['index', 'store']);

                Route::apiResource('chats', ChatController::class)->only(['index', 'show', 'update']);
                Route::apiResource('chats.messages', ChatMessageController::class)->only(['index', 'store']);

                Route::apiResource('customers', CustomerController::class)->only(['index', 'show']);
                Route::apiResource('attachments', AttachmentController::class)->only(['store', 'show']);
            });
        });
    });
});
