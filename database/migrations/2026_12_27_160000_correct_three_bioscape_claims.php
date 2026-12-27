<?php

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;

// Content migration (CMS-172 follow-up, reaches prod via the deploy's migrate
// step). Three claims on the Bioscape case study were never confirmed. Robbin
// answered on 2026-12-27:
// - How he was hired: only say "as a freelancer". The agency is removed.
// - Duration: about five months for the full project, not two months for the
//   foundation.
// - Year: not known for sure, so no year is claimed. "in 2022" and "later that
//   year" leave the text and the year field is emptied; it can be filled in
//   through the admin once the year is certain.
// Each sentence is only replaced while the field still contains it, and the
// year only while it is still 2022, so an edit made in the admin is left
// alone. The model is used so BustsHomeCache clears the cached home page.
return new class extends Migration
{
    private const SLUG = 'bioscape';

    private const YEAR = '2022';

    /** @var array<string, array{0: string, 1: string}> column => [sentence as it was, corrected sentence] */
    private const SENTENCES = [
        'outcome' => [
            'The foundation I built in about two months (accounts, project administration and map-based site capture) went into the first version, which went live for the client in 2022.',
            'The whole project took about five months. The foundation I built (accounts, project administration and map-based site capture) went into the first version, which went live for the client.',
        ],
        'outcome_nl' => [
            'De basis die ik in ongeveer twee maanden bouwde (accounts, projectbeheer en het vastleggen van locaties op de kaart) ging mee in de eerste versie, die in 2022 live ging bij de opdrachtgever.',
            'Het hele project duurde ongeveer vijf maanden. De basis die ik bouwde (accounts, projectbeheer en het vastleggen van locaties op de kaart) ging mee in de eerste versie, die live ging bij de opdrachtgever.',
        ],
        'body' => [
            'I did this as a freelancer, subcontracted through a small development agency. Over roughly two months I built the foundation of the first version, and the platform went live for the client later that year.',
            'I did this as a freelancer, and the whole project took about five months. I built the foundation of the first version, which went live for the client.',
        ],
        'body_nl' => [
            'Ik deed dit als freelancer, ingehuurd via een klein ontwikkelbureau. In ongeveer twee maanden bouwde ik de basis van de eerste versie en later dat jaar ging het platform live bij de opdrachtgever.',
            'Ik deed dit als freelancer en het hele project duurde ongeveer vijf maanden. Ik bouwde de basis van de eerste versie, die live ging bij de opdrachtgever.',
        ],
    ];

    public function up(): void
    {
        $this->apply(0, 1, self::YEAR, null);
    }

    public function down(): void
    {
        $this->apply(1, 0, null, self::YEAR);
    }

    private function apply(int $from, int $to, ?string $yearFrom, ?string $yearTo): void
    {
        $project = Project::withTrashed()->where('slug', self::SLUG)->first();

        if ($project === null) {
            return;
        }

        $changes = [];

        foreach (self::SENTENCES as $column => $sentences) {
            $current = $project->getAttribute($column);

            if (is_string($current) && str_contains($current, $sentences[$from])) {
                $changes[$column] = str_replace($sentences[$from], $sentences[$to], $current);
            }
        }

        if ($project->year === $yearFrom) {
            $changes['year'] = $yearTo;
        }

        if ($changes !== []) {
            $project->update($changes);
        }
    }
};
