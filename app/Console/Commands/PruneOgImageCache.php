<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class PruneOgImageCache extends Command
{
    protected $signature = 'og:prune-cache {--days=30 : Remove OG image cache entries whose embedded timestamp is older than this many days}';

    protected $description = 'Remove stale OG image cache entries from the database cache table';

    public function handle(): int
    {
        // OG image entries accumulate stale keys in the SQLite cache table because they
        // are keyed by the content's updated_at timestamp, e.g. og.v2.home.1234567890 and
        // og.v2.project.{id}.1234567890 (and the older og.home.* and og.project.* keys). When the underlying content is updated the old key
        // is never hit again; it just sits in the cache table forever. Cache::flush()
        // must NOT be used here because it also clears the home.page cache and causes a slow
        // cold rebuild on the next public request. We target og.* keys only, and only
        // those whose embedded Unix timestamp is older than the configured threshold.
        $days = max(1, (int) $this->option('days'));
        $cutoff = now()->subDays($days)->getTimestamp();

        $configuredPrefix = config('cache.prefix', '');
        $keyPrefix = (is_string($configuredPrefix) ? $configuredPrefix : '').'og.';

        $keys = DB::table('cache')
            ->where('key', 'like', $keyPrefix.'%')
            ->pluck('key');

        $toDelete = $keys->filter(function (mixed $key) use ($keyPrefix, $cutoff): bool {
            if (! is_string($key)) {
                return false;
            }

            $bare = substr($key, strlen($keyPrefix));
            $parts = explode('.', $bare);
            $ts = (int) end($parts);

            return $ts > 0 && $ts < $cutoff;
        });

        if ($toDelete->isNotEmpty()) {
            DB::table('cache')->whereIn('key', $toDelete->values()->all())->delete();
        }

        $count = $toDelete->count();
        $this->info("Pruned {$count} stale OG image cache entries older than {$days} days.");

        return self::SUCCESS;
    }
}
