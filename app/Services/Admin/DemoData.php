<?php

namespace App\Services\Admin;

use App\Models\User;
use Database\Seeders\ChurchNeedDemoSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\LibraryDemoSeeder;
use Database\Seeders\MemberDemoSeeder;
use Database\Seeders\WelfareDemoSeeder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

/**
 * Clears the demo data (from the *DemoSeeder files) and, if asked, the design's starter
 * examples, so the church can start putting in its own content. Settings, staff accounts,
 * units, funds, plans, Bible verses and anything the church added itself are kept.
 *
 * Demo records are found by what the demo made them with: people with an @demo.test email
 * (members, sellers and demo staff) and everything that belongs to them; blog articles and
 * events whose address starts "demo-"; the demo library books, empowerment programme, coupon,
 * first-timer cards and fellowships; the Welfare page's demo needs, items and projects; the demo
 * church needs; and the
 * services that only demo members attended.
 */
class DemoData
{
    /**
     * What would be removed, as label => count (only the ones there are).
     *
     * @return array{demo: array<string, int>, starter: array<string, int>}
     */
    public function summary(): array
    {
        $users = $this->demoUsers();
        $members = $this->demoMembers($users);

        $demo = [
            'Demo members' => $members->count(),
            'Demo sellers and their shops' => DB::table('shops')->whereIn('user_id', $users)->count(),
            'Demo staff logins' => DB::table('users')->whereIn('id', $users)->whereNotNull('role')->count(),
            'Demo blog articles' => DB::table('posts')->where('slug', 'like', 'demo-%')->count(),
            'Demo events' => DB::table('events')->where('slug', 'like', 'demo-%')->count(),
            'Demo library books' => DB::table('books')->whereIn('title', $this->demoBookTitles())->count(),
            'Demo income and expenses' => DB::table('incomes')->whereIn('recorded_by', $users)->count() + DB::table('expenses')->whereIn('requested_by', $users)->count(),
            'Demo youth empowerment programme' => DB::table('empowerment_programmes')->where('slug', 'youth-empowerment-demo')->count(),
            'Services only demo members attended' => count($this->demoServices($members)),
            'Demo first-timer cards' => $this->demoFirstTimers()->count(),
            'Demo church needs' => DB::table('church_needs')->whereIn('title', array_column(ChurchNeedDemoSeeder::NEEDS, 0))->count(),
            'Demo training classes' => DB::table('training_classes')->whereIn('created_by', $users)->count(),
            'Demo welfare needs, items and projects' => DB::table('welfare_needs')->whereIn('title', array_column(WelfareDemoSeeder::NEEDS, 0))->count()
                + DB::table('welfare_items')->whereIn('name', array_column(WelfareDemoSeeder::ITEMS, 0))->count()
                + DB::table('welfare_projects')->whereIn('title', array_column(WelfareDemoSeeder::PROJECTS, 0))->count(),
        ];
        $starter = [
            'Example announcements' => DB::table('announcements')->whereIn('title', array_column(DatabaseSeeder::STARTER_ANNOUNCEMENTS, 'title'))->count(),
            'Example events' => DB::table('events')->whereIn('slug', array_column(DatabaseSeeder::STARTER_EVENTS, 0))->count(),
            'Example blog articles' => DB::table('posts')->whereIn('slug', $this->starterPostSlugs())->count(),
        ];

        return ['demo' => array_filter($demo), 'starter' => array_filter($starter)];
    }

    public function hasAny(): bool
    {
        $summary = $this->summary();

        return $summary['demo'] !== [] || $summary['starter'] !== [];
    }

    /**
     * Remove it. Returns how many records went, all told.
     */
    public function clear(User $by, bool $starter): int
    {
        $files = [];
        $removed = DB::transaction(function () use ($by, $starter, &$files) {
            $users = $this->demoUsers()->reject(fn ($id) => $id === $by->id);
            $members = $this->demoMembers($users);
            $services = $this->demoServices($members);
            $accounts = DB::table('token_accounts')->whereIn('user_id', $users)->pluck('id');
            $count = 0;

            // Pictures go after the records are gone (see below).
            $files = array_merge(
                $this->paths('members', fn ($q) => $q->whereIn('id', $members)),
                $this->paths('shops', fn ($q) => $q->whereIn('user_id', $users)),
                $this->paths('products', fn ($q) => $q->whereIn('shop_id', DB::table('shops')->whereIn('user_id', $users)->select('id'))),
                $this->paths('product_images', fn ($q) => $q->whereIn('product_id', DB::table('products')->whereIn('shop_id', DB::table('shops')->whereIn('user_id', $users)->select('id'))->select('id'))),
                $this->paths('posts', fn ($q) => $q->where('slug', 'like', 'demo-%')->orWhereIn('user_id', $users)),
                $this->paths('books', fn ($q) => $q->whereIn('title', $this->demoBookTitles())),
                $this->paths('empowerment_programmes', fn ($q) => $q->where('slug', 'youth-empowerment-demo')),
                $this->paths('birthday_celebrations', fn ($q) => $q->whereIn('member_id', $members)),
                $this->paths('incomes', fn ($q) => $q->whereIn('recorded_by', $users)),
                $this->paths('expenses', fn ($q) => $q->whereIn('requested_by', $users)),
                $this->paths('church_needs', fn ($q) => $q->whereIn('title', array_column(ChurchNeedDemoSeeder::NEEDS, 0))),
                $this->paths('welfare_projects', fn ($q) => $q->whereIn('title', array_column(WelfareDemoSeeder::PROJECTS, 0))),
            );

            // Crowns moving in or out of demo wallets, and the demo's own minting.
            $count += DB::table('token_transfers')->whereIn('from_account_id', $accounts)->orWhereIn('to_account_id', $accounts)->orWhere('key', 'like', 'demo:%')->delete();

            $hadRealExpenses = DB::table('expenses')->whereNotIn('requested_by', $users)->orWhereNull('requested_by')->exists();
            $count += DB::table('incomes')->whereIn('recorded_by', $users)->delete();
            $count += DB::table('expenses')->whereIn('requested_by', $users)->delete();
            if (! $hadRealExpenses) {
                // The demo's budgets: with no spending of the church's own yet, there are no others.
                $count += DB::table('budgets')->delete();
            }

            $count += DB::table('posts')->where('slug', 'like', 'demo-%')->delete();
            $count += DB::table('events')->where('slug', 'like', 'demo-%')->delete();
            $count += DB::table('empowerment_programmes')->where('slug', 'youth-empowerment-demo')->delete();
            $count += DB::table('books')->whereIn('title', $this->demoBookTitles())->delete();
            $count += DB::table('coupons')->where('code', 'DEMO20')->delete();
            $count += $this->demoFirstTimers()->delete();
            // The demo's church needs (offers for them go too).
            $count += DB::table('church_needs')->whereIn('title', array_column(ChurchNeedDemoSeeder::NEEDS, 0))->delete();
            // Classes the demo Training unit set up (their sessions, students and registers go with them).
            $count += DB::table('training_classes')->whereIn('created_by', $users)->delete();
            // The Welfare page's demo needs, wishlist and projects (what members sent goes with them below).
            $count += DB::table('welfare_needs')->whereIn('title', array_column(WelfareDemoSeeder::NEEDS, 0))->delete();
            $count += DB::table('welfare_items')->whereIn('name', array_column(WelfareDemoSeeder::ITEMS, 0))->delete();
            $count += DB::table('welfare_projects')->whereIn('title', array_column(WelfareDemoSeeder::PROJECTS, 0))->delete();
            $count += DB::table('services')->whereIn('id', $services)->delete();

            // Everything else that belongs to a demo person: attendance, giving, prayer requests,
            // follow-ups, messages, welfare, bookings, shops and so on.
            foreach (Schema::getTableListing() as $table) {
                $table = str_contains($table, '.') ? substr($table, strpos($table, '.') + 1) : $table;
                if (in_array($table, ['members', 'users', 'migrations'], true)) {
                    continue;
                }
                $columns = Schema::getColumnListing($table);
                if (in_array('member_id', $columns, true) && $members->isNotEmpty()) {
                    $count += DB::table($table)->whereIn('member_id', $members)->delete();
                }
                if (in_array('user_id', $columns, true) && $users->isNotEmpty()) {
                    $count += DB::table($table)->whereIn('user_id', $users)->delete();
                }
            }

            $count += DB::table('members')->whereIn('id', $members)->delete();
            $count += DB::table('users')->whereIn('id', $users)->delete();

            // Fellowships the demo made, once nobody is in them.
            $count += DB::table('fellowships')->whereIn('name', MemberDemoSeeder::FELLOWSHIPS)
                ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('members')->whereColumn('members.fellowship_id', 'fellowships.id'))->delete();

            if ($starter) {
                $count += DB::table('announcements')->whereIn('title', array_column(DatabaseSeeder::STARTER_ANNOUNCEMENTS, 'title'))->delete();
                $count += DB::table('events')->whereIn('slug', array_column(DatabaseSeeder::STARTER_EVENTS, 0))->delete();
                $count += DB::table('posts')->whereIn('slug', $this->starterPostSlugs())->delete();
            }

            $this->recountWallets();

            return $count;
        });

        $disk = Storage::disk('public');
        foreach (array_unique(array_filter($files)) as $path) {
            $disk->delete($path);
        }

        return $removed;
    }

    /**
     * @return Collection<int, int>
     */
    private function demoUsers(): Collection
    {
        return DB::table('users')->where('email', 'like', '%@demo.test')->pluck('id');
    }

    /**
     * @param  Collection<int, int>  $users
     * @return Collection<int, int>
     */
    private function demoMembers(Collection $users): Collection
    {
        return DB::table('members')->whereIn('user_id', $users)->orWhere('email', 'like', '%@demo.test')->pluck('id');
    }

    /**
     * Services that demo members attended and nobody else did.
     *
     * @param  Collection<int, int>  $members
     * @return list<int>
     */
    private function demoServices(Collection $members): array
    {
        if ($members->isEmpty()) {
            return [];
        }

        return DB::table('member_service')->whereIn('member_id', $members)->distinct()->pluck('service_id')
            ->reject(fn ($id) => DB::table('member_service')->where('service_id', $id)->whereNotIn('member_id', $members)->exists())
            ->values()->all();
    }

    private function demoFirstTimers(): Builder
    {
        return DB::table('first_timers')->whereIn('name', array_column(MemberDemoSeeder::FIRST_TIMERS, 0))->where('phone', 'like', '0809 %');
    }

    /**
     * @return list<string>
     */
    private function demoBookTitles(): array
    {
        return array_column(LibraryDemoSeeder::BOOKS, 0);
    }

    /**
     * @return list<string>
     */
    private function starterPostSlugs(): array
    {
        return array_values(array_filter(array_column(config('content.posts.posts', []), 'slug')));
    }

    /**
     * Every file path held by the matching rows (columns ending in _path).
     *
     * @return list<string>
     */
    private function paths(string $table, callable $where): array
    {
        $columns = array_values(array_filter(Schema::getColumnListing($table), fn ($c) => str_ends_with($c, '_path') || $c === 'path'));
        if ($columns === []) {
            return [];
        }
        $query = DB::table($table)->select($columns);
        $where($query);

        return $query->get()->flatMap(fn ($row) => array_values((array) $row))->filter()->values()->all();
    }

    /**
     * Each wallet's balance is what came in less what went out, so with demo transfers gone the
     * treasury and everyone's balances still add up.
     */
    private function recountWallets(): void
    {
        foreach (DB::table('token_accounts')->pluck('id') as $id) {
            $in = (int) DB::table('token_transfers')->where('to_account_id', $id)->sum('amount');
            $out = (int) DB::table('token_transfers')->where('from_account_id', $id)->sum('amount');
            DB::table('token_accounts')->where('id', $id)->update(['balance' => $in - $out]);
        }
    }
}
