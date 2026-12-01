<?php

namespace Database\Seeders;

use App\Models\Member;
use App\Models\Testimony;
use App\Models\User;
use App\Models\WelfareItem;
use App\Models\WelfareNeed;
use App\Models\WelfareProject;
use App\Models\WelfareResponse;
use App\Services\Content\Images;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use RuntimeException;
use Throwable;

/**
 * Demo content for the public Welfare page on a local copy: current needs (one met), an items
 * wishlist, projects past and coming up (with drawn pictures), and, when the demo members are
 * there (run MemberDemoSeeder first), what they sent from the page: item promises (some
 * received), partners, volunteers and messages, plus a welfare testimony.
 *
 *     php artisan db:seed --class=WelfareDemoSeeder
 *
 * Needs never name anyone, as on the real page. Safe to run again: what's already there is left
 * alone. Refuses to run on a live site. Admin › Clear demo data removes all of it.
 */
class WelfareDemoSeeder extends Seeder
{
    /** [title, description, target in naira or null, given by cash or transfer, status] */
    public const NEEDS = [
        ['Hospital bill after surgery', 'A mother of three in our church needs help with the bill for an operation she had last week.', 450000, 185000, 'open'],
        ['School fees for two children', 'Two children in a family going through a hard season need their second-term fees paid.', 160000, 62000, 'open'],
        ['Rent for a family after a job loss', 'A father lost his job in September and the family\'s rent is due at the end of the month.', 300000, 40000, 'open'],
        ['Christmas food packs', 'Food packs for 60 families in the church and around it this Christmas.', null, 210000, 'open'],
        ['Medication for an elderly member', 'Monthly medicine for an elderly member living alone.', 75000, 75000, 'met'],
    ];

    /** [name, counted in, how many we need (null: always welcome), already have, urgent] */
    public const ITEMS = [
        ['Rice (50 kg)', 'bags', 20, 4, true],
        ['Beans', 'bags', 10, 2, false],
        ['Vegetable oil (5 L)', 'kegs', 30, 6, true],
        ['Toiletries', 'packs', 50, 12, false],
        ['Sanitary pads', 'packs', 80, 20, false],
        ['School bags and stationery', 'sets', 40, 5, false],
        ['Clean clothes and shoes', null, null, 0, false],
    ];

    /** [title, summary, starts in days (negative: past), lasts days, status, colours] */
    public const PROJECTS = [
        ['Christmas community outreach', 'Food packs, gifts for children and prayer for families around the church. Members bring items in December, and the welfare unit packs and shares them on the Saturday before Christmas.', 21, 1, 'upcoming', ['#0b2463', '#2a5298']],
        ['Back to school drive', 'School bags, books and uniforms for children of members and neighbours who need them, handed out before the new term.', -3, 14, 'ongoing', ['#8a6304', '#d6a80b']],
        ['Hospital visitation month', 'Every Saturday in October the team visited members and neighbours in three hospitals with prayer, food and help with bills.', -60, 30, 'done', ['#1f7a4d', '#4caf7d']],
        ['Widows\' care day', 'A day of food, health checks and fellowship for widows in the church and the community.', -110, 1, 'done', ['#5b2a86', '#a368d6']],
    ];

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('The welfare demo is for local copies only, not a live site.');
        }

        foreach (self::NEEDS as $i => [$title, $description, $target, $offline, $status]) {
            WelfareNeed::firstOrCreate(['title' => $title], [
                'description' => $description, 'target' => $target ? $target * 100 : null, 'received_offline' => $offline * 100, 'status' => $status, 'position' => $i,
            ]);
        }

        $items = [];
        foreach (self::ITEMS as $i => [$name, $unit, $needed, $have, $urgent]) {
            $items[] = WelfareItem::firstOrCreate(['name' => $name], [
                'unit' => $unit, 'needed' => $needed, 'received_extra' => $have, 'urgent' => $urgent, 'is_active' => true, 'position' => $i,
            ]);
        }

        foreach (self::PROJECTS as [$title, $summary, $starts, $lasts, $status, $colours]) {
            if (WelfareProject::where('title', $title)->exists()) {
                continue;
            }
            $project = new WelfareProject([
                'title' => $title, 'summary' => $summary, 'starts_on' => today()->addDays($starts),
                'ends_on' => $lasts > 1 ? today()->addDays($starts + $lasts - 1) : null, 'status' => $status, 'is_published' => true,
            ]);
            [$project->photo_path, $project->photo_thumb_path] = $this->picture($title, $colours);
            $project->save();
        }

        $this->fromMembers($items);
    }

    /**
     * What the demo members sent from the page, and a testimony.
     *
     * @param  list<WelfareItem>  $items
     */
    private function fromMembers(array $items): void
    {
        $members = Member::where('status', Member::ACTIVE)->whereHas('user', fn ($u) => $u->where('email', 'like', '%@demo.test'))->with('user')->orderBy('id')->get();
        if ($members->count() < 12 || WelfareResponse::whereIn('user_id', $members->pluck('user_id'))->exists()) {
            return;
        }
        $hod = User::where('email', 'member10@demo.test')->first();
        $make = function (Member $m, string $type, array $data, string $status = 'new', int $daysAgo = 2) use ($hod) {
            $r = new WelfareResponse(['type' => $type, 'name' => $m->name, 'phone' => $m->phone ?: '0803 000 0000', 'email' => $m->user->email, 'user_id' => $m->user_id, ...$data]);
            $r->forceFill([
                'status' => $status, 'created_at' => now()->subDays($daysAgo),
                'handled_by' => $status === 'new' ? null : $hod?->id, 'handled_at' => $status === 'new' ? null : now()->subDays(max(0, $daysAgo - 1)),
            ])->save();
        };

        // Item promises: some already brought, some on their way.
        foreach ([[0, 0, 2, 'received', 9], [1, 2, 3, 'received', 7], [2, 3, 10, 'received', 6], [3, 4, 15, 'received', 5], [4, 0, 1, 'new', 1], [5, 5, 4, 'new', 2], [6, 1, 2, 'new', 0], [7, 6, 1, 'cancelled', 12]] as [$who, $item, $qty, $status, $ago]) {
            $make($members[$who], 'pledge', ['welfare_item_id' => $items[$item]->id, 'quantity' => $qty, 'drop_off_on' => $status === 'new' ? today()->next('Sunday') : null], $status, $ago);
        }

        $make($members[8], 'partner', ['gives' => 'money', 'amount' => 1_000_000, 'message' => 'I\'d like to give monthly towards school fees.'], 'active', 20);
        $make($members[9], 'partner', ['gives' => 'items', 'message' => 'I run a provisions shop and can give a carton of noodles each month.'], 'new', 1);
        $make($members[10], 'partner', ['gives' => 'both', 'amount' => 500_000], 'new', 3);

        $make($members[11], 'volunteer', ['areas' => ['Hospital and home visits', 'Counselling and prayer'], 'days' => ['saturdays'], 'message' => 'I\'m a nurse at the general hospital.'], 'approved', 15);
        $make($members[0], 'volunteer', ['areas' => ['Driving and deliveries'], 'days' => ['saturdays', 'sundays'], 'message' => 'I have a car and can help with deliveries.'], 'approved', 10);
        $make($members[3], 'volunteer', ['areas' => ['Packing and sharing food', 'Events and outreaches'], 'days' => ['evenings']], 'new', 1);

        $make($members[5], 'message', ['message' => 'Thank you for the visit when my mother was in hospital. It meant a lot to our family.'], 'answered', 8);
        $make($members[7], 'message', ['message' => 'Is there a list of what goes in the Christmas food packs? Our house fellowship wants to put one together.'], 'new', 0);

        $member = $members[6];
        if (! Testimony::where('member_id', $member->id)->where('category', 'welfare')->exists()) {
            $t = new Testimony([
                'title' => 'The welfare team stood with us',
                'body' => "When I lost my job last year, we didn't know how we would pay the rent. The welfare team visited, prayed with us and helped with two months' rent.\n\nGod opened a new door in March, and today I give to welfare so another family can be helped too.",
                'category' => 'welfare', 'name_display' => 'first', 'share_publicly' => true, 'share_in_church' => true,
            ]);
            $t->forceFill(['member_id' => $member->id, 'status' => 'published', 'published_at' => now()->subDays(6), 'praises' => 14])->save();
        }
    }

    /**
     * A simple drawn picture for a project, like the blog demo's covers.
     *
     * @param  array{0: string, 1: string}  $colours
     * @return array{0: ?string, 1: ?string}
     */
    private function picture(string $title, array $colours): array
    {
        if (! function_exists('imagettftext')) {
            return [null, null];
        }
        $w = 1600;
        $h = 900;
        $img = imagecreatetruecolor($w, $h);
        $a = sscanf(ltrim($colours[0], '#'), '%02x%02x%02x');
        $b = sscanf(ltrim($colours[1], '#'), '%02x%02x%02x');
        for ($x = 0; $x < $w; $x++) {
            $t = $x / $w;
            imageline($img, $x, 0, $x, $h, imagecolorallocate($img, ...array_map(fn ($p, $q) => (int) ($p + ($q - $p) * $t), $a, $b)));
        }
        mt_srand(crc32($title));
        for ($i = 0; $i < 9; $i++) {
            $d = mt_rand(200, 700);
            imagefilledellipse($img, mt_rand(-100, $w + 100), mt_rand(-100, $h + 100), $d, $d, imagecolorallocatealpha($img, 255, 255, 255, mt_rand(108, 120)));
        }
        mt_srand();
        $font = resource_path('fonts/Poppins-Black.ttf');
        imagettftext($img, 30, 0, 110, 200, imagecolorallocatealpha($img, 255, 255, 255, 25), resource_path('fonts/Poppins-SemiBold.ttf'), 'WELFARE');
        $y = 340;
        foreach (array_slice(explode("\n", wordwrap($title, 22)), 0, 3) as $line) {
            imagettftext($img, 84, 0, 104, $y, imagecolorallocate($img, 255, 255, 255), $font, $line);
            $y += 116;
        }
        imagefilledrectangle($img, 110, $y + 10, 290, $y + 22, imagecolorallocate($img, 214, 168, 11));

        $tmp = tempnam(sys_get_temp_dir(), 'welfare').'.jpg';
        imagejpeg($img, $tmp, 88);
        try {
            $saved = app(Images::class)->store(new UploadedFile($tmp, 'project.jpg', 'image/jpeg', null, true), 'welfare', 1600, 640);

            return [$saved['path'], $saved['thumb_path']];
        } catch (Throwable) {
            return [null, null];
        } finally {
            @unlink($tmp);
        }
    }
}
