<?php

use App\Models\Project;
use Database\Seeders\ReintegrationPlatformProjectSeeder;
use Database\Seeders\SchoolRegistrationAppProjectSeeder;
use Illuminate\Database\Migrations\Migration;

// Content migration (CMS-167): the deploy runs `migrate --force` but never
// `db:seed`, so this is how the two draft case studies reach production. They
// arrive unpublished: the owner reads them through the admin's preview, corrects
// them and publishes them himself. The seeders create a row only when its slug
// does not exist yet. Skipped under `testing` so the rows do not end up in the
// RefreshDatabase-migrated test database; the tests call the seeders directly.
return new class extends Migration
{
    public function up(): void
    {
        if (app()->environment('testing')) {
            return;
        }

        (new SchoolRegistrationAppProjectSeeder)->run();
        (new ReintegrationPlatformProjectSeeder)->run();
    }

    /**
     * Removes a draft only while it is still unpublished. A case study that
     * has been published since is the owner's content and stays.
     */
    public function down(): void
    {
        Project::withTrashed()
            ->whereIn('slug', [SchoolRegistrationAppProjectSeeder::SLUG, ReintegrationPlatformProjectSeeder::SLUG])
            ->where('published', false)
            ->get()
            ->each(fn (Project $project) => $project->forceDelete());
    }
};
