<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class RecurringExpenseCollection extends ResourceCollection
{
    public $collects = RecurringExpenseResource::class;

    /** @return array<int, array<string, mixed>> */
    public function toArray(Request $request): array
    {
        return $this->collection->map(
            fn (RecurringExpenseResource $resource) => $resource->toArray($request),
        )->values()->all();
    }
}
