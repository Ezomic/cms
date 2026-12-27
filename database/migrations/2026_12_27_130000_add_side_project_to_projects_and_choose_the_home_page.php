<?php

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// CMS-173. /work gets a third group, "Side projects", after client work and
// own products, and the home page stops listing every case study.
//
// Content decided on 2026-12-27: Hablas and Overdub are side projects, and
// the home page shows BlueVi, the Data-Exchange Portal, Bioscape, Tracker and
// ID. The home page already shows only featured projects once at least one is
// featured, so those five are marked featured, but only while nothing is
// featured yet: a choice made in the admin since then is left alone.
// The model is used so BustsHomeCache clears the cached home page.
return new class extends Migration
{
    private const SIDE_PROJECTS = ['hablas', 'overdub'];

    private const HOME_PAGE = ['bluevi', 'data-exchange-portal', 'bioscape', 'tracker', 'id'];

    public function up(): void
    {
        Schema::table('projects', function (Blueprint $table) {
            $table->boolean('side_project')->default(false)->after('own_product');
        });

        Project::withTrashed()->whereIn('slug', self::SIDE_PROJECTS)->get()
            ->each(fn (Project $project) => $project->update(['side_project' => true]));

        if (Project::withTrashed()->where('featured', true)->exists()) {
            return;
        }

        Project::withTrashed()->whereIn('slug', self::HOME_PAGE)->get()
            ->each(fn (Project $project) => $project->update(['featured' => true]));
    }

    /**
     * Takes the five back off the home page as well, which returns it to
     * listing every published case study when nothing else is featured.
     */
    public function down(): void
    {
        Project::withTrashed()->whereIn('slug', self::HOME_PAGE)->where('featured', true)->get()
            ->each(fn (Project $project) => $project->update(['featured' => false]));

        Schema::table('projects', function (Blueprint $table) {
            $table->dropColumn('side_project');
        });
    }
};
