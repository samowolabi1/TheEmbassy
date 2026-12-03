<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The church's own needs, listed on the Give page: things like chairs, a generator or roof repairs.
 * People give money towards one (online, linked to it) or promise to provide the item itself.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('church_needs', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('photo_thumb_path')->nullable();
            $table->foreignId('fund_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('target')->nullable(); // kobo
            $table->unsignedBigInteger('received_offline')->default(0); // kobo, given by cash or transfer
            // The item itself, for people who'd rather provide it: "40 chairs".
            $table->boolean('accepts_items')->default(false);
            $table->unsignedInteger('quantity')->nullable();
            $table->string('unit')->nullable();
            $table->string('status')->default('open'); // open, met, closed
            $table->unsignedSmallInteger('position')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('church_need_pledges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('church_need_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->string('phone');
            $table->string('email')->nullable();
            $table->unsignedInteger('quantity')->default(1);
            $table->text('message')->nullable();
            $table->string('status')->default('new'); // new, received, cancelled
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['church_need_id', 'status']);
        });

        Schema::table('gifts', function (Blueprint $table) {
            $table->foreignId('church_need_id')->nullable()->after('welfare_need_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gifts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('church_need_id');
        });
        Schema::dropIfExists('church_need_pledges');
        Schema::dropIfExists('church_needs');
    }
};
