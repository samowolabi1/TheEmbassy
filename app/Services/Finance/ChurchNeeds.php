<?php

namespace App\Services\Finance;

use App\Mail\ReminderMail;
use App\Models\ChurchNeedPledge;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\Messaging\Reminders;
use App\Services\Messaging\WebPush;
use App\Services\Messaging\WhatsApp;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

use function Illuminate\Support\defer;

/**
 * Messages about church needs: staff who look after the church's money hear when someone offers
 * an item, and the giver is thanked when it arrives.
 */
class ChurchNeeds
{
    public function __construct(private WebPush $push, private Reminders $reminders, private WhatsApp $whatsapp) {}

    public function offered(ChurchNeedPledge $pledge): void
    {
        $need = $pledge->need;
        $what = $pledge->name.' will provide '.($need->unit || $pledge->quantity > 1 ? $need->amountOf($pledge->quantity).' for ' : '').'"'.$need->title.'".';
        $url = route('admin.church-needs.index', ['need' => $need->id]);

        defer(function () use ($what, $url) {
            foreach ($this->staff() as $user) {
                if ($this->push->configured()) {
                    $this->push->send(PushSubscription::where('user_id', $user->id)->get(), ['title' => 'A church need was offered', 'body' => $what, 'url' => $url, 'tag' => 'church-need']);
                }
                $this->reminders->mail($user->email, new ReminderMail('A church need was offered', $what.' Mark it received when it arrives, and they\'ll be thanked.', $url, 'Open church needs'));
            }
        });
    }

    public function thank(ChurchNeedPledge $pledge): void
    {
        $need = $pledge->need;
        $body = 'Thank you, '.Str::before($pledge->name, ' ').'! What you gave for "'.$need->title.'" has arrived. God bless you for giving to His house.';
        defer(function () use ($pledge, $body) {
            if ($pledge->email) {
                $this->reminders->mail($pledge->email, new ReminderMail('Thank you for your gift', $body, route('give').'#church-needs', 'See church needs'));
            }
            if ($pledge->phone) {
                $this->whatsapp->send([$pledge->phone], 'Thank you for your gift', $body, route('give').'#church-needs');
            }
        });
    }

    /**
     * Staff who can see the church's finances.
     *
     * @return Collection<int, User>
     */
    private function staff(): Collection
    {
        $roles = collect(config('roles.roles'))->filter(fn ($r) => in_array('*', $r['areas'], true) || in_array('finance', $r['areas'], true))->keys();

        return User::whereIn('role', $roles)->whereNotNull('email')->get();
    }
}
