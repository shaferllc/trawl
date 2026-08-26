<?php

use App\Http\Controllers\BillingController;
use App\Http\Controllers\HealthController;
use App\Models\Organization;
use App\Models\OrganizationInvitation;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Laravel\Cashier\Http\Controllers\WebhookController;

Route::view('/', 'marketing.home')->name('home');
Route::view('/pricing', 'marketing.pricing')->name('pricing');
Route::view('/docs', 'marketing.docs')->name('docs');
Route::view('/reference', 'marketing.reference')->name('reference');
Route::view('/aup', 'marketing.aup')->name('aup');
Route::view('/terms', 'marketing.terms')->name('terms');
Route::view('/status', 'marketing.status')->name('status');

// Deep health check (db + cache) for uptime monitors and silent-killer alerting.
Route::get('/health', HealthController::class)->name('health');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('dashboard', 'pages::dashboard')->name('dashboard');
    Route::livewire('playground', 'pages::playground')->name('playground');
    Route::livewire('api-keys', 'pages::api-keys')->name('api-keys');
    Route::livewire('billing', 'pages::billing')->name('billing');
    Route::livewire('organizations', 'pages::organizations')->name('organizations');

    // Internal admin area — gated to configured admin emails (see the 'admin' Gate).
    Route::middleware('can:admin')->group(function () {
        Route::livewire('admin/organizations', 'pages::admin-organizations')->name('admin.organizations');
    });

    // Accept an organization invitation: attaches the logged-in user when their
    // email matches the invite. The tokenised link is emailed to the invitee.
    Route::get('invitations/{token}', function (string $token) {
        $invitation = OrganizationInvitation::where('token', $token)->firstOrFail();
        $user = Auth::user();

        abort_if($invitation->isExpired(), 410, 'This invitation has expired.');
        abort_unless(Str::lower($user->email) === Str::lower($invitation->email), 403, 'This invitation was sent to a different email address.');

        if ($invitation->organization->users()->whereKey($user->id)->doesntExist()) {
            $invitation->organization->users()->attach($user, ['role' => $invitation->role]);
        }

        $user->switchOrganization($invitation->organization);
        $invitation->delete();

        return redirect()->route('organizations')->with('status', 'invitation-accepted');
    })->name('invitations.accept');

    Route::get('billing/checkout/{plan}', [BillingController::class, 'checkout'])->name('billing.checkout');
    Route::get('billing/success/{plan}', [BillingController::class, 'success'])->name('billing.success');
    Route::get('billing/portal', [BillingController::class, 'portal'])->name('billing.portal');
});

Route::post('stripe/webhook', [WebhookController::class, 'handleWebhook'])->name('cashier.webhook');

// Dev-only tooling for testing as a user. Never available in production.
if (! app()->isProduction()) {
    Route::prefix('dev')->group(function () {
        // One-click login as the demo account.
        Route::get('quick-login', function () {
            $user = User::firstOrCreate(
                ['email' => 'tj@tjhafer.com'],
                [
                    'name' => 'TJ Hafer',
                    'password' => Hash::make('password'),
                    'email_verified_at' => now(),
                ],
            );

            if ($user->organizations()->doesntExist()) {
                $org = Organization::create(['name' => $user->name."'s Organization", 'plan' => 'pro']);
                $org->users()->attach($user, ['role' => 'owner']);
            }

            Auth::login($user);

            return redirect()->route('dashboard');
        })->name('dev.quick-login');

        // Internal user testing panel: log in as anyone, or spin up test users.
        Route::get('users', function () {
            return view('dev.users', [
                'users' => User::latest()->get(),
                'plans' => config('plans.plans'),
            ]);
        })->name('dev.users');

        // Impersonate an existing user.
        Route::get('login-as/{user}', function (User $user) {
            Auth::login($user);

            return redirect()->route('dashboard');
        })->name('dev.login-as');

        // Create a fresh, verified test user on the given plan and log in as them.
        Route::post('test-user/{plan}', function (string $plan) {
            abort_unless(array_key_exists($plan, config('plans.plans')), 404);

            $user = User::factory()->create([
                'name' => ucfirst($plan).' Tester',
            ]);

            $org = Organization::create(['name' => $user->name."'s Organization", 'plan' => $plan]);
            $org->users()->attach($user, ['role' => 'owner']);

            Auth::login($user);

            return redirect()->route('dashboard');
        })->name('dev.test-user');
    });
}

require __DIR__.'/settings.php';
