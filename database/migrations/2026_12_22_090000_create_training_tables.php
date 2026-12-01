<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The Training unit's classes: courses (the five the church's ranks need, plus any others), each
 * time a course runs, its sessions, who's in it, who came, and who passed. The exam happens
 * outside the app; the Training HOD records the result.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('training_courses', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            // Passing a course with one of these sets that record on the member (baptised, believers_class...).
            $table->string('milestone')->nullable()->unique();
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('training_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_course_id')->constrained()->restrictOnDelete();
            $table->string('title');
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->string('schedule')->nullable();
            $table->string('venue')->nullable();
            $table->string('online_url')->nullable();
            $table->string('status')->default('planned'); // planned, running, finished
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['status', 'starts_on']);
        });

        Schema::create('training_class_teacher', function (Blueprint $table) {
            $table->foreignId('training_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->primary(['training_class_id', 'member_id']);
        });

        Schema::create('training_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_class_id')->constrained()->cascadeOnDelete();
            $table->dateTime('starts_at');
            $table->string('topic')->nullable();
            $table->boolean('cancelled')->default(false);
            $table->timestamps();
        });

        Schema::create('training_enrolments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('training_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('enrolled'); // enrolled, passed, not_passed, withdrawn
            $table->string('result_note')->nullable();
            // What the member's record said before passing, so a mistaken pass can be undone cleanly.
            $table->boolean('milestone_before')->nullable();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
            $table->unique(['training_class_id', 'member_id']);
        });

        Schema::create('training_attendance', function (Blueprint $table) {
            $table->foreignId('training_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('marked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->primary(['training_session_id', 'member_id']);
        });

        // The five classes the app already records on every member.
        $now = now();
        foreach ([
            ['baptised', 'Baptismal class', 'Prepares believers for water baptism.'],
            ['believers_class', 'Believers\' class', 'The foundations of the faith for new believers and new members.'],
            ['workers_training', 'Workers\' in training', 'For members preparing to serve as workers in a unit.'],
            ['sod', 'School of Disciples (SOD)', 'Deeper discipleship for workers preparing for ministry.'],
            ['bible_college', 'Bible college', 'Bible college for ministers.'],
        ] as $i => [$milestone, $name, $description]) {
            DB::table('training_courses')->insert(['name' => $name, 'milestone' => $milestone, 'description' => $description, 'position' => $i, 'created_at' => $now, 'updated_at' => $now]);
        }

        // The Training unit gets the Training area.
        DB::table('units')->whereRaw('lower(name) = ?', ['training'])->where('kind', 'general')->update(['kind' => 'training']);
    }

    public function down(): void
    {
        DB::table('units')->where('kind', 'training')->update(['kind' => 'general']);
        Schema::dropIfExists('training_attendance');
        Schema::dropIfExists('training_enrolments');
        Schema::dropIfExists('training_sessions');
        Schema::dropIfExists('training_class_teacher');
        Schema::dropIfExists('training_classes');
        Schema::dropIfExists('training_courses');
    }
};
