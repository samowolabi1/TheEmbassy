<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Which tool streams each service: OBS (the app makes the YouTube broadcast) or StreamYard
     * (StreamYard makes it, and the media team pastes its link).
     */
    public function up(): void
    {
        Schema::table('service_setups', function (Blueprint $table) {
            $table->string('stream_tool', 20)->default('obs')->after('stream_description');
        });
    }

    public function down(): void
    {
        Schema::table('service_setups', function (Blueprint $table) {
            $table->dropColumn('stream_tool');
        });
    }
};
