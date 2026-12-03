<?php

namespace Tests\Feature;

use App\Models\Announcement;
use App\Models\Book;
use App\Models\Event;
use App\Models\Member;
use App\Models\Post;
use App\Models\Service;
use App\Models\Testimony;
use App\Models\Unit;
use App\Models\User;
use App\Models\Verse;
use App\Models\WelfareItem;
use App\Models\WelfareNeed;
use App\Models\WelfareProject;
use App\Models\WelfareResponse;
use App\Services\Tokens\Ledger;
use Database\Seeders\BlogDemoSeeder;
use Database\Seeders\ChurchNeedDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EmpowermentDemoSeeder;
use Database\Seeders\EventDemoSeeder;
use Database\Seeders\LibraryDemoSeeder;
use Database\Seeders\MarketDemoSeeder;
use Database\Seeders\MemberDemoSeeder;
use Database\Seeders\MoneyDemoSeeder;
use Database\Seeders\TrainingDemoSeeder;
use Database\Seeders\WelfareDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DemoDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_demo_goes_and_the_churchs_own_things_stay(): void
    {
        Mail::fake();
        Storage::fake('public', ['url' => config('filesystems.disks.public.url')]);
        $this->seed([DatabaseSeeder::class, MemberDemoSeeder::class, MoneyDemoSeeder::class, EventDemoSeeder::class, MarketDemoSeeder::class, LibraryDemoSeeder::class, BlogDemoSeeder::class, EmpowermentDemoSeeder::class, WelfareDemoSeeder::class, TrainingDemoSeeder::class, ChurchNeedDemoSeeder::class]);

        // The church's own: its admin, a real member who came to a demo-era service, an article, Crowns.
        $admin = User::factory()->staff('super')->create(['email' => 'pastor@church.org']);
        $real = Member::factory()->active()->create(['email' => 'ada@church.org']);
        $shared = Service::orderByDesc('held_on')->first();
        $shared->members()->attach($real->id, ['mode' => 'in_person', 'checked_in_at' => now()]);
        $ownNeed = WelfareNeed::create(['title' => 'Our own real need', 'status' => 'open']);
        $this->assertSame(16, WelfareResponse::count());
        $this->assertSame(3, DB::table('training_classes')->count());
        $this->assertSame(5, DB::table('church_needs')->count());
        $this->assertSame(5, DB::table('church_need_pledges')->count());
        $this->assertGreaterThan(10, DB::table('training_enrolments')->count());
        $post = Post::create(['title' => 'Our first real article', 'slug' => 'our-first-real-article', 'topic' => 'Faith', 'swatch' => 'navy', 'published_at' => now()]);
        $ledger = app(Ledger::class);
        $ledger->move(null, $ledger->treasury(), 500, 'mint', 'Real tokens', 'real-mint', $admin);
        $ledger->move($ledger->treasury(), $ledger->account($real->user), 50, 'gift', 'Welcome', 'real-gift', $admin);

        $demoPictures = collect(Storage::disk('public')->allFiles())->count();
        $this->assertGreaterThan(0, $demoPictures);

        $this->actingAs($admin)->get(route('admin.demo-data'))->assertOk()->assertSee('Demo members')->assertSee('Demo sellers and their shops')->assertSee('Example announcements')->assertSee('Demo welfare needs, items and projects')->assertSee('Demo training classes')->assertSee('Demo church needs');
        $this->delete(route('admin.demo-data.clear'), ['confirm' => 'clear'])->assertSessionHasErrors('confirm');
        $this->delete(route('admin.demo-data.clear'), ['confirm' => 'CLEAR', 'starter' => '1'])->assertSessionHasNoErrors();

        // The demo is gone.
        $this->assertSame(0, User::where('email', 'like', '%@demo.test')->count());
        $this->assertSame(0, Member::where('email', 'like', '%@demo.test')->count());
        $this->assertSame(0, Post::where('slug', 'like', 'demo-%')->count());
        $this->assertSame(0, Event::count());
        $this->assertSame(0, Book::count());
        $this->assertSame(0, DB::table('shops')->count());
        $this->assertSame(0, DB::table('incomes')->count() + DB::table('expenses')->count());
        $this->assertSame(0, DB::table('empowerment_programmes')->count());
        $this->assertSame(0, Announcement::count());
        $this->assertSame(0, WelfareItem::count() + WelfareProject::count() + WelfareResponse::count());
        $this->assertSame(0, DB::table('training_classes')->count() + DB::table('training_enrolments')->count() + DB::table('training_attendance')->count());
        $this->assertSame(5, DB::table('training_courses')->count(), 'The built-in courses stay.');
        $this->assertSame(0, DB::table('church_needs')->count() + DB::table('church_need_pledges')->count());
        $this->assertSame(0, Testimony::where('category', 'welfare')->count());
        $this->assertSame(0, DB::table('coupons')->where('code', 'DEMO20')->count());
        $this->assertSame(0, Storage::disk('public')->allFiles() === [] ? 0 : count(Storage::disk('public')->allFiles()));

        // The church's own is kept.
        $this->assertTrue($admin->fresh() !== null && $real->fresh() !== null && $post->fresh() !== null);
        $this->assertSame(['Our own real need'], WelfareNeed::pluck('title')->all());
        $this->assertTrue($shared->fresh()?->members()->whereKey($real->id)->exists());
        $this->assertSame(count(DatabaseSeeder::STARTING_UNITS), Unit::count());
        $this->assertGreaterThan(300, Verse::count());

        // Crowns still add up: the real member keeps 50, the treasury the other 450.
        $this->assertSame(50, $real->user->fresh()->tokenBalance());
        $this->assertSame(450, (int) DB::table('token_accounts')->where('id', $ledger->treasury()->id)->value('balance'));
        $this->assertSame(500, (int) DB::table('token_accounts')->sum('balance'));
        $this->assertSame([], $ledger->audit()['problems']);

        $this->get(route('admin.demo-data'))->assertSee('Nothing to clear');
    }

    public function test_only_administrators_can_clear(): void
    {
        $this->actingAs(User::factory()->staff('secretary')->create())->get(route('admin.demo-data'))->assertForbidden();
        $this->delete(route('admin.demo-data.clear'), ['confirm' => 'CLEAR'])->assertForbidden();
        $this->actingAs(User::factory()->staff('pastor')->create())->get(route('admin.demo-data'))->assertForbidden();
    }

    public function test_settings_links_to_it(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.settings.edit'))->assertSee(route('admin.demo-data'), false);
    }
}
