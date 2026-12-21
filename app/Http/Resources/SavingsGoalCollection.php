<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class SavingsGoalCollection extends ResourceCollection
{
    public $collects = SavingsGoalResource::class;

    /** @return array<int, array<string, mixed>> */
    public function toArray(Request $request): array
    {
        return $this->collection->map(
            fn (SavingsGoalResource $resource) => $resource->toArray($request),
        )->values()->all();
    }
}
