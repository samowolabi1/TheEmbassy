<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds the Protocol, Sunday school and Training units to a church that's already set up. A new
 * install gets them from the starting units when it's seeded, so this only runs where units exist.
 * Units the church already has with these names are left alone.
 */
return new class extends Migration
{
    private const UNITS = ['Protocol', 'Sunday school', 'Training'];

    public function up(): void
    {
        if (! DB::table('units')->exists()) {
            return;
        }
        foreach (self::UNITS as $name) {
            if (! DB::table('units')->whereRaw('lower(name) = ?', [strtolower($name)])->exists()) {
                DB::table('units')->insert(['name' => $name, 'kind' => 'general', 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    public function down(): void
    {
        // Only the ones nobody has joined or been made head of.
        DB::table('units')->whereIn('name', self::UNITS)->whereNull('hod_member_id')->whereNull('assistant_member_id')
            ->whereNotExists(fn ($q) => $q->select(DB::raw(1))->from('members')->whereColumn('members.unit_id', 'units.id'))
            ->delete();
    }
};
