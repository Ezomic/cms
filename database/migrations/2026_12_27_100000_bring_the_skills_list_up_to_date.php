<?php

use App\Models\Skill;
use Illuminate\Database\Migrations\Migration;

// Content migration (CMS-170, reaches prod via the deploy's migrate step). The
// skills list is database content. It still said MySQL after the apps moved to
// PostgreSQL, carried filler ("Modern JavaScript", "Scrum / Agile") and missed
// C# / .NET. This brings each of the three categories to the list agreed on
// 2026-12-27.
//
// Per category: an old name is renamed in place, a name that left the list is
// moved to the admin trash (not force-deleted), a missing name is added, and
// the agreed names are put in the agreed order. A skill added in the admin
// that is in neither list stays, after the agreed ones. A category that does
// not exist is skipped. Categories sort by name, so their order is untouched.
// The model is used so BustsHomeCache clears the cached home page.
return new class extends Migration
{
    /** @var array<string, list<string>> category key => accepted spellings, lower case */
    private const CATEGORIES = [
        'backend' => ['back-end', 'backend', 'back end'],
        'frontend' => ['front-end', 'frontend', 'front end'],
        'tooling' => ['tooling', 'tools'],
    ];

    /** @var array<string, list<string>> the list that was live on 2026-12-27 */
    private const BEFORE = [
        'backend' => ['PHP 8.x', 'Laravel', 'REST APIs', 'MySQL', 'Python', 'Go'],
        'frontend' => ['Vue.js 3', 'TypeScript', 'Modern JavaScript', 'Inertia.js', 'Tailwind CSS'],
        'tooling' => ['Git', 'Vite', 'Scrum / Agile', 'Linux'],
    ];

    /** @var array<string, list<string>> */
    private const AFTER = [
        'backend' => ['PHP', 'Laravel', 'PostgreSQL', 'REST APIs', 'Python', 'Go', 'C# / .NET'],
        'frontend' => ['Vue.js 3', 'TypeScript', 'Inertia.js', 'Tailwind CSS'],
        'tooling' => ['Git', 'Linux', 'CI/CD', 'Self-hosting'],
    ];

    /** @var array<string, string> old name => new name, the same skill under a new label */
    private const RENAMES = [
        'PHP 8.x' => 'PHP',
        'MySQL' => 'PostgreSQL',
    ];

    public function up(): void
    {
        $this->apply(self::BEFORE, self::AFTER, self::RENAMES);
    }

    public function down(): void
    {
        $this->apply(self::AFTER, self::BEFORE, array_flip(self::RENAMES));
    }

    /**
     * @param  array<string, list<string>>  $from
     * @param  array<string, list<string>>  $to
     * @param  array<string, string>  $renames
     */
    private function apply(array $from, array $to, array $renames): void
    {
        foreach (self::CATEGORIES as $key => $spellings) {
            $category = $this->category($spellings);

            if ($category === null) {
                continue;
            }

            $start = (int) Skill::where('category', $category)->min('sort_order');

            foreach ($renames as $old => $new) {
                $this->rename($category, $old, $new);
            }

            Skill::where('category', $category)
                ->whereIn('name', array_values(array_diff($from[$key], $to[$key])))
                ->get()
                ->each(fn (Skill $skill) => $skill->delete());

            foreach ($to[$key] as $name) {
                $this->ensure($category, $name);
            }

            $this->reorder($category, $to[$key], $start);
        }
    }

    /**
     * @param  list<string>  $spellings
     */
    private function category(array $spellings): ?string
    {
        $category = Skill::query()
            ->distinct()
            ->pluck('category')
            ->first(fn (string $name) => in_array(strtolower($name), $spellings, true));

        return $category === null ? null : (string) $category;
    }

    private function rename(string $category, string $old, string $new): void
    {
        $skill = Skill::where('category', $category)->where('name', $old)->first();

        // Nothing to rename, or the new name is already listed: the old one
        // is then removed with the other names that left the list.
        if ($skill === null || Skill::where('category', $category)->where('name', $new)->exists()) {
            return;
        }

        $skill->update(['name' => $new]);
    }

    private function ensure(string $category, string $name): void
    {
        if (Skill::where('category', $category)->where('name', $name)->exists()) {
            return;
        }

        $trashed = Skill::onlyTrashed()->where('category', $category)->where('name', $name)->first();

        if ($trashed !== null) {
            $trashed->restore();

            return;
        }

        Skill::create(['category' => $category, 'name' => $name, 'sort_order' => 0]);
    }

    /**
     * The agreed names first, in their order, then whatever else the admin
     * added, in the order it already had. Numbering starts where the category
     * started before.
     *
     * @param  list<string>  $names
     */
    private function reorder(string $category, array $names, int $start): void
    {
        $skills = Skill::where('category', $category)->orderBy('sort_order')->orderBy('id')->get();

        $listed = collect($names)
            ->map(fn (string $name) => $skills->firstWhere('name', $name))
            ->filter();

        $others = $skills->reject(fn (Skill $skill) => in_array($skill->name, $names, true));

        foreach ($listed->concat($others)->values() as $index => $skill) {
            $skill->update(['sort_order' => $start + $index]);
        }
    }
};
