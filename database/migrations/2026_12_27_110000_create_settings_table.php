<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// CMS-175. From the release that ships this migration, page views are
// reported by the visitor's browser instead of counted on the page request,
// so programs that only fetch pages drop out. The old figures stay, and the
// dashboard and the weekly email say from when the figures count people only.
// That moment is when this migration runs: the deploy migrates right before
// it switches to the new release. It is a fact about the data, not about the
// code, so it is stored here rather than in a config value.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->string('name')->primary();
            $table->text('value')->nullable();
        });

        DB::table('settings')->insert([
            'name' => 'page_views.people_only_since',
            'value' => now()->utc()->toDateTimeString(),
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
