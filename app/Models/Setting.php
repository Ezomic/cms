<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/**
 * Single facts about the site's own data that code cannot know and that are
 * not content: one row per name. Not editable in the admin.
 */
class Setting extends Model
{
    /** When page views started being reported by the visitor's browser (CMS-175). */
    public const PAGE_VIEWS_PEOPLE_ONLY_SINCE = 'page_views.people_only_since';

    public $timestamps = false;

    public $incrementing = false;

    protected $primaryKey = 'name';

    protected $keyType = 'string';

    protected $fillable = ['name', 'value'];

    public static function moment(string $name): ?CarbonImmutable
    {
        $value = self::query()->whereKey($name)->value('value');

        if (! is_string($value) || trim($value) === '') {
            return null;
        }

        try {
            return CarbonImmutable::parse($value, 'UTC');
        } catch (Throwable) {
            return null;
        }
    }
}
