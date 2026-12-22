<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class PlannedItemCollection extends ResourceCollection
{
    public $collects = PlannedItemResource::class;

    /** @return array<int, array<string, mixed>> */
    public function toArray(Request $request): array
    {
        return $this->collection->map(
            fn (PlannedItemResource $resource) => $resource->toArray($request),
        )->values()->all();
    }
}
