<?php

namespace App\Services\Welfare;

use App\Mail\ReminderMail;
use App\Models\Event;
use App\Models\Fund;
use App\Models\PageContent;
use App\Models\PushSubscription;
use App\Models\Testimony;
use App\Models\Unit;
use App\Models\User;
use App\Models\WelfareCase;
use App\Models\WelfareItem;
use App\Models\WelfarePackage;
use App\Models\WelfarePackageApplication;
use App\Models\WelfareProject;
use App\Models\WelfareResponse;
use App\Services\Messaging\Reminders;
use App\Services\Messaging\WebPush;
use App\Services\Messaging\WhatsApp;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * The public Welfare page: what it shows, and telling the welfare team about what people send
 * in from it. Nobody who has been helped is ever named: impact is shown as totals only.
 */
class WelfarePage
{
    public function __construct(private WebPush $push, private Reminders $reminders, private WhatsApp $whatsapp) {}

    /**
     * @return array<string, mixed>
     */
    public function content(): array
    {
        return PageContent::for('welfare');
    }

    /**
     * The fund welfare gifts go into: the one chosen on the page settings, else the first
     * online fund with "welfare" in its name.
     */
    public function fund(): ?Fund
    {
        $chosen = $this->content()['fund_id'] ?? null;
        $online = Fund::active()->where('online', true);

        return ($chosen ? (clone $online)->find($chosen) : null)
            ?? (clone $online)->where('name', 'like', '%welfare%')->first();
    }

    /**
     * What the welfare unit has done this year, in numbers. Only numbers above nought are shown.
     *
     * @return array<string, int>
     */
    public function impact(): array
    {
        $year = now()->year;

        return array_filter([
            'requests answered with help' => WelfareCase::whereYear('created_at', $year)
                ->where(fn ($q) => $q->whereIn('status', ['approved', 'supported'])->orWhere(fn ($c) => $c->where('status', 'closed')->where('amount_approved', '>', 0)))->count(),
            'welfare packages collected' => WelfarePackageApplication::where('status', 'collected')->whereYear('updated_at', $year)->count(),
            'items given by members' => (int) WelfareResponse::where('type', 'pledge')->where('status', 'received')->whereYear('handled_at', $year)->sum('quantity')
                + (int) WelfareItem::whereYear('updated_at', $year)->sum('received_extra'),
            'volunteers serving' => WelfareResponse::where('type', 'volunteer')->where('status', 'approved')->count(),
        ]);
    }

    /**
     * Testimonies of welfare help that the person agreed to share on the website.
     *
     * @return Collection<int, Testimony>
     */
    public function testimonies(): Collection
    {
        return Testimony::public()->with('member')->where('category', 'welfare')->latest('published_at')->take(3)->get();
    }

    /**
     * What's coming up for welfare: projects, package applications and welfare or outreach events.
     *
     * @return Collection<int, array{date: Carbon, title: string, detail: ?string, url: ?string}>
     */
    public function calendar(): Collection
    {
        $items = collect();
        foreach (WelfareProject::where('is_published', true)->where('status', '!=', 'done')->whereNotNull('starts_on')->get() as $p) {
            $items->push(['date' => $p->starts_on, 'title' => $p->title, 'detail' => $p->when(), 'url' => '#projects']);
        }
        foreach (WelfarePackage::where('is_published', true)->where('closes_at', '>=', now())->get() as $pkg) {
            $items->push(['date' => $pkg->opens_at ?? now(), 'title' => $pkg->title, 'detail' => 'Members apply in their account until '.$pkg->closes_at->format('j M'), 'url' => route('welfare').'#request']);
        }
        foreach (Event::where('is_published', true)->where('starts_at', '>=', now())
            ->where(fn ($q) => $q->where('tag', 'like', '%welfare%')->orWhere('tag', 'like', '%outreach%')->orWhere('title', 'like', '%welfare%'))->get() as $e) {
            $items->push(['date' => $e->starts_at, 'title' => $e->title, 'detail' => $e->starts_at->format('D j M, g:i A').($e->venue ? ' · '.$e->venue : ''), 'url' => route('events.show', $e)]);
        }

        return $items->filter(fn ($i) => $i['date']->gte(today()->subDays(1)) || str_starts_with((string) $i['detail'], 'Members apply'))
            ->sortBy(fn ($i) => $i['date']->timestamp)->take(8)->values();
    }

    /**
     * Tell the welfare unit's leaders that something came in.
     */
    public function arrived(WelfareResponse $response): void
    {
        $what = match ($response->type) {
            'pledge' => $response->name.' promised '.$response->item?->amountOf((int) $response->quantity).' of '.Str::lower((string) $response->item?->name).($response->drop_off_on ? ', bringing it on '.$response->drop_off_on->format('D j M') : '').'.',
            'partner' => $response->name.' would like to become a welfare partner.',
            'volunteer' => $response->name.' would like to volunteer with the welfare unit.',
            default => $response->name.' sent the welfare unit a message.',
        };
        $unit = Unit::where('kind', 'welfare')->first();
        $url = $unit ? route('unit.welfare.responses', [$unit, 'type' => $response->type]) : route('welfare');

        foreach ($this->leaders() as $user) {
            if ($this->push->configured()) {
                $this->push->send(PushSubscription::where('user_id', $user->id)->get(), ['title' => 'From the Welfare page', 'body' => $what, 'url' => $url, 'tag' => 'welfare-page']);
            }
            if ($user->email) {
                $this->reminders->mail($user->email, new ReminderMail('From the Welfare page', $what, $url, 'Open it'));
            }
        }
    }

    /**
     * Thank someone whose items have arrived.
     */
    public function thank(WelfareResponse $pledge): void
    {
        $body = 'Thank you, '.Str::before($pledge->name, ' ').'! Your '.$pledge->item?->amountOf((int) $pledge->quantity).' of '.Str::lower((string) $pledge->item?->name).' arrived. God bless you for caring for His people.';
        if ($pledge->email) {
            $this->reminders->mail($pledge->email, new ReminderMail('Thank you for your gift', $body, route('welfare'), 'See current needs'));
        }
        if ($pledge->phone) {
            $this->whatsapp->send([$pledge->phone], 'Thank you for your gift', $body, route('welfare'));
        }
    }

    /**
     * The welfare unit's HOD and assistant.
     *
     * @return Collection<int, User>
     */
    private function leaders(): Collection
    {
        return Unit::where('kind', 'welfare')->with('hod.user', 'assistant.user')->get()
            ->flatMap(fn (Unit $u) => [$u->hod?->user, $u->assistant?->user])->filter()->unique('id')->values();
    }
}
