<?php

use App\Models\Project;
use Illuminate\Database\Migrations\Migration;

// Content migration (CMS-165, reaches prod via the deploy's migrate step). The
// Data-Exchange Portal copy quoted partner and record counts that contradicted
// each other and that nobody can confirm, so they come out. Each column is a
// compare-and-set: it is only replaced while it still holds the value that was
// live on 2026-12-08, so an edit made in the admin since then is left alone.
// The model is used so BustsHomeCache clears the cached home page.
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string}> column => [live value, new value] */
    private const CHANGES = [
        'description' => [
            "A data-exchange portal connecting a Dutch absence-management (verzuim) platform to external HR and payroll systems. It mapped each partner's incoming data into the canonical format our API accepted, migrating roughly 500 partners and exchanging object lists of 20,000 to 200,000 records per day.",
            "A data-exchange portal connecting a Dutch absence-management (verzuim) platform to external HR and payroll systems. It mapped each partner's incoming data into the canonical format our API accepted, so partners could be moved onto it and exchange data every day.",
        ],
        'description_nl' => [
            "Een uitwisselingsportaal dat een Nederlands verzuimplatform koppelde aan externe HR- en salarissystemen. Het zette de binnenkomende data van elke partner om naar het canonieke formaat dat onze API accepteerde. Zo'n 500 partners zijn ermee gemigreerd, met objectlijsten van 20.000 tot 200.000 records per dag.",
            'Een uitwisselingsportaal dat een Nederlands verzuimplatform koppelde aan externe HR- en salarissystemen. Het zette de binnenkomende data van elke partner om naar het canonieke formaat dat onze API accepteerde, zodat partners erop overgezet konden worden en dagelijks gegevens uitwisselden.',
        ],
        'meta_description' => [
            'Laravel data-exchange portal linking a Dutch verzuim platform to HR and payroll systems: around 500 partners migrated, up to 200,000 records exchanged daily.',
            'Laravel data-exchange portal linking a Dutch verzuim platform to the HR and payroll systems of its partners, live within a week.',
        ],
        'meta_description_nl' => [
            'Laravel data-exchange portal die een Nederlands verzuimplatform koppelt aan HR- en salarissystemen: circa 500 partners gemigreerd, tot 200.000 records per dag.',
            'Laravel data-exchange portal die een Nederlands verzuimplatform koppelt aan de HR- en salarissystemen van zijn partners, binnen een week live.',
        ],
        'outcome' => [
            'Live within a week, it became the working integration route for onboarding partners at scale, handling hundreds of thousands of records a day.',
            'Live within a week, it became the working integration route for onboarding partners at scale.',
        ],
        'outcome_nl' => [
            'Binnen een week live werd het de vaste integratieroute om partners op schaal aan te sluiten, met honderdduizenden records per dag.',
            'Binnen een week live, en daarna de vaste integratieroute om partners op schaal aan te sluiten.',
        ],
    ];

    public function up(): void
    {
        $this->swap(0, 1);
    }

    public function down(): void
    {
        $this->swap(1, 0);
    }

    private function swap(int $from, int $to): void
    {
        $project = Project::withTrashed()->where('slug', 'data-exchange-portal')->first();

        if ($project === null) {
            return;
        }

        $changes = [];

        foreach (self::CHANGES as $column => $values) {
            if ($project->getAttribute($column) === $values[$from]) {
                $changes[$column] = $values[$to];
            }
        }

        if ($changes !== []) {
            $project->update($changes);
        }
    }
};
