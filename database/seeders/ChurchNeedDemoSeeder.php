<?php

namespace Database\Seeders;

use App\Models\ChurchNeed;
use App\Models\ChurchNeedPledge;
use App\Models\Fund;
use App\Models\Member;
use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Demo church needs for the Give page on a local copy: chairs, a generator, a projector, roof
 * repairs (one met), with money given towards them and, when the demo members are there (run
 * MemberDemoSeeder first), items offered and some received.
 *
 *     php artisan db:seed --class=ChurchNeedDemoSeeder
 *
 * Safe to run again. Refuses to run on a live site. Admin › Clear demo data removes it.
 */
class ChurchNeedDemoSeeder extends Seeder
{
    /** [title, description, target in naira, given by transfer, items: [quantity, unit] or null, status] */
    public const NEEDS = [
        ['Plastic chairs for the main hall', 'We regularly run out of seats on Sundays. 100 more chairs means nobody stands at the back.', 750000, 210000, [100, 'chairs'], 'open'],
        ['A new generator', 'Our generator is old and breaks down during services. A new 20 kVA set keeps the sound and the stream running.', 3500000, 1250000, null, 'open'],
        ['Projector and screen', 'For songs, scripture and announcements in the overflow room.', 650000, 95000, [1, 'projector'], 'open'],
        ['Hymn books and Bibles', 'Bibles and hymn books for first-timers and new believers.', null, 0, [200, 'books'], 'open'],
        ['Roof repairs before the rains', 'The leaking roof over the children\'s hall has been fixed. Thank you!', 480000, 480000, null, 'met'],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The church needs demo is for local copies only, not a live site.');
        }
        Fund::ensureDefaults();
        $fund = Fund::firstWhere('name', 'Building fund') ?? Fund::where('online', true)->first();

        $needs = [];
        foreach (self::NEEDS as $i => [$title, $description, $target, $given, $items, $status]) {
            $needs[] = ChurchNeed::firstOrCreate(['title' => $title], [
                'description' => $description, 'fund_id' => $fund?->id, 'target' => $target ? $target * 100 : null, 'received_offline' => $given * 100,
                'accepts_items' => $items !== null, 'quantity' => $items[0] ?? null, 'unit' => $items[1] ?? null, 'status' => $status, 'position' => $i,
            ]);
        }

        $members = Member::where('status', Member::ACTIVE)->whereHas('user', fn ($u) => $u->where('email', 'like', '%@demo.test'))->with('user')->orderBy('id')->get();
        if ($members->count() < 8 || ChurchNeedPledge::whereIn('user_id', $members->pluck('user_id'))->exists()) {
            return;
        }
        foreach ([[2, 0, 20, 'received', 'Our house fellowship bought 20 together.'], [5, 0, 10, 'new', 'I\'ll bring them next Sunday.'], [6, 3, 50, 'received', null], [7, 3, 30, 'new', 'From my bookshop.'], [1, 2, 1, 'new', 'My company can donate a projector we no longer use.']] as [$who, $need, $qty, $status, $note]) {
            $m = $members[$who];
            $pledge = ChurchNeedPledge::create(['church_need_id' => $needs[$need]->id, 'user_id' => $m->user_id, 'name' => $m->name, 'phone' => $m->phone ?: '0803 000 0000', 'email' => $m->user->email, 'quantity' => $qty, 'message' => $note]);
            $pledge->forceFill(['status' => $status, 'handled_at' => $status === 'new' ? null : now()->subDays(3), 'created_at' => now()->subDays(mt_rand(1, 12))])->save();
        }
    }
}
