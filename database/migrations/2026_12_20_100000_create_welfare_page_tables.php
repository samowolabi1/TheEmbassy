<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The public Welfare page: needs people can give towards, items people can bring, projects,
 * and what people send in (item pledges, partners, volunteers, messages). The page's own
 * words live in page_contents under "welfare".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('welfare_needs', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->text('description')->nullable();
            $table->unsignedBigInteger('target')->nullable(); // kobo
            $table->unsignedBigInteger('received_offline')->default(0); // kobo, given another way
            $table->string('status', 10)->default('open'); // open, met, closed
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('welfare_items', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('unit', 30)->nullable(); // bags, cartons, packs
            $table->unsignedInteger('needed')->nullable(); // empty: always welcome
            $table->unsignedInteger('received_extra')->default(0); // came in without a pledge
            $table->boolean('urgent')->default(false);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('welfare_projects', function (Blueprint $table) {
            $table->id();
            $table->string('title', 120);
            $table->text('summary')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('photo_thumb_path')->nullable();
            $table->date('starts_on')->nullable();
            $table->date('ends_on')->nullable();
            $table->string('status', 10)->default('upcoming'); // upcoming, ongoing, done
            $table->foreignId('gallery_album_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_published')->default(true);
            $table->timestamps();
        });

        Schema::create('welfare_responses', function (Blueprint $table) {
            $table->id();
            $table->string('type', 12); // pledge, partner, volunteer, message
            $table->string('name', 100);
            $table->string('phone', 40)->nullable();
            $table->string('email')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('welfare_item_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('quantity')->nullable();
            $table->date('drop_off_on')->nullable();
            $table->unsignedBigInteger('amount')->nullable(); // kobo a month, for partners
            $table->string('gives', 10)->nullable(); // partners: money, items, both
            $table->json('areas')->nullable(); // volunteers
            $table->json('days')->nullable(); // volunteers
            $table->text('message')->nullable();
            $table->string('status', 12)->default('new'); // new, then: received/cancelled, active/paused, approved/declined, answered
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
            $table->index(['type', 'status']);
        });

        Schema::table('gifts', function (Blueprint $table) {
            $table->foreignId('welfare_need_id')->nullable()->after('fund_id')->constrained()->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('gifts', fn (Blueprint $table) => $table->dropConstrainedForeignId('welfare_need_id'));
        Schema::dropIfExists('welfare_responses');
        Schema::dropIfExists('welfare_projects');
        Schema::dropIfExists('welfare_items');
        Schema::dropIfExists('welfare_needs');
    }
};
