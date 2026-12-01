<?php

namespace App\Providers;

use App\Models\Setting;
use App\Models\Unit;
use App\Models\User;
use App\Support\Notify;
use App\Support\TokenName;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\AliasLoader;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Setting::applyToConfig();

        // On an https site, links and redirects are always https, even behind a hosting proxy
        // (such as Cloudflare) that talks to the server over plain http.
        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
        // The reward currency's name in Blade: TokenName::many(), TokenName::count(5)…
        AliasLoader::getInstance()->alias('TokenName', TokenName::class);

        // Email notifications can be switched off church-wide; receipts, tickets and the like still go.
        Event::listen(MessageSending::class, fn (MessageSending $e) => ! $e->message->getHeaders()->has('X-Church-Notification') || Notify::on('email') ? null : false);

        Gate::define('access-admin', fn (User $user) => $user->isStaff());
        Gate::define('manage', fn (User $user, string $area) => $user->canManage($area));
        // A unit's HOD and assistant run its area; staff who manage units can open any of them.
        Gate::define('lead-unit', fn (User $user, Unit $unit) => $unit->isLedBy($user->member) || $user->canManage('units'));
        // The media unit's tools: its members draft, report faults and tick tasks; its leaders (and
        // staff with the media role) manage kit, stream keys, going live and publishing.
        Gate::define('media-team', fn (User $user, Unit $unit) => $unit->isMedia()
            && (($user->member && $user->member->status === 'active' && $user->member->inUnit($unit)) || $unit->isLedBy($user->member) || $user->canManage('sermons')));
        Gate::define('lead-media', fn (User $user, Unit $unit) => $unit->isMedia() && ($unit->isLedBy($user->member) || $user->canManage('sermons') || $user->canManage('units')));
        // Welfare cases are confidential: the welfare unit's leaders and staff with the welfare area only.
        // Asking the media unit for a flyer, video or coverage: staff and unit heads.
        Gate::define('request-media', fn (User $user) => $user->canRequestMedia());
        Gate::define('manage-welfare', fn (User $user, Unit $unit) => $unit->isWelfare() && ($unit->isLedBy($user->member) || $user->canManage('welfare')));
        // Giving records and totals, and control of the token currency, belong to the pastor in charge (super admin) alone.
        // The Training unit: its HOD and assistant (and staff who manage members or units) run the
        // classes; the unit's members teach, and take the register for the classes they teach.
        Gate::define('manage-training', fn (User $user, Unit $unit) => $unit->isTraining() && ($unit->isLedBy($user->member) || $user->canManage('members') || $user->canManage('units')));
        Gate::define('teach', fn (User $user, Unit $unit) => $unit->isTraining()
            && (Gate::forUser($user)->allows('manage-training', $unit) || ($user->member !== null && $unit->members()->whereKey($user->member->id)->exists())));
        Gate::define('see-giving', fn (User $user) => $user->isSuperAdmin());
        // Reports across the whole church, exported to Excel: administrators and the pastor in charge only.
        Gate::define('run-reports', fn (User $user) => $user->isAdmin());
        Gate::define('manage-treasury', fn (User $user) => $user->isSuperAdmin());
        Gate::define('join-community', fn (User $user) => $user->canJoinCommunity());
        Gate::define('run-shop', fn (User $user) => $user->shop?->isApproved() ?? false);

        // Sellers reset their password on the seller pages; everyone else on the member pages.
        ResetPassword::createUrlUsing(fn (User $user, string $token) => route(
            $user->can('run-shop') && ! $user->member && ! $user->isStaff() ? 'vendor.password.edit' : 'password.reset',
            ['token' => $token, 'email' => $user->email],
        ));
    }
}
