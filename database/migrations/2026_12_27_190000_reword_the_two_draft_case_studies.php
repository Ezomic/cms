<?php

use App\Models\Project;
use Database\Seeders\ReintegrationPlatformProjectSeeder;
use Database\Seeders\SchoolRegistrationAppProjectSeeder;
use Illuminate\Database\Migrations\Migration;

// Content migration (CMS-167): the two draft case studies were checked against
// the code they describe, and the sentences that said more than that code shows
// were reworded in the seeders. A seeder never overwrites an existing row, so
// this brings the drafts that already exist in line.
//
// A draft is only rewritten while it is exactly as the first migration left it:
// unpublished, not trashed and never saved since. One the owner has edited or
// published is his text and stays as it is.
return new class extends Migration
{
    public function up(): void
    {
        foreach ([new SchoolRegistrationAppProjectSeeder, new ReintegrationPlatformProjectSeeder] as $seeder) {
            $draft = Project::where('slug', $seeder::SLUG)->where('published', false)->first();

            if ($draft === null || $draft->created_at === null || $draft->updated_at === null) {
                continue;
            }

            if (! $draft->created_at->equalTo($draft->updated_at)) {
                continue;
            }

            $draft->update($seeder->copy());
        }
    }

    /**
     * Leaves the text alone: the earlier wording made claims the code does not
     * support, so there is nothing to go back to.
     */
    public function down(): void {}
};
