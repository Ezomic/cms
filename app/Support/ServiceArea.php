<?php

namespace App\Support;

use Illuminate\Support\Str;

final class ServiceArea
{
    private const PLACES = [
        ['City', 'Enschede'],
        ['City', 'Hengelo'],
        ['City', 'Almelo'],
        ['AdministrativeArea', 'Twente'],
        ['Country', 'Netherlands'],
        ['Country', 'Belgium'],
    ];

    /**
     * The full place nodes, emitted once per page on the business node.
     *
     * @return list<array{'@type': string, '@id': string, name: string}>
     */
    public static function places(): array
    {
        return array_map(fn (array $place): array => [
            '@type' => $place[0],
            '@id' => self::id($place[1]),
            'name' => $place[1],
        ], self::PLACES);
    }

    /**
     * Pointers to the place nodes, for every other node that serves the same
     * area, so the full list is not repeated through the page.
     *
     * @return list<array{'@id': string}>
     */
    public static function references(): array
    {
        return array_map(fn (array $place): array => ['@id' => self::id($place[1])], self::PLACES);
    }

    private static function id(string $name): string
    {
        return route('home').'#area-'.Str::slug($name);
    }
}
