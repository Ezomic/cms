<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

trait HandlesReordering
{
    /**
     * @return class-string<Model>
     */
    abstract protected function reorderModel(): string;

    public function reorder(Request $request): Response
    {
        $model = $this->reorderModel();
        $table = (new $model)->getTable();

        $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', Rule::exists($table, 'id')],
        ]);

        DB::transaction(function () use ($request, $model): void {
            foreach ($request->collect('ids')->values() as $index => $id) {
                $model::where('id', $id)->update(['sort_order' => $index]);
            }
        });

        // A query-builder update fires no model events, so BustsHomeCache never sees it.
        Cache::forget('home.page.data.en');
        Cache::forget('home.page.data.nl');

        return response()->noContent();
    }
}
