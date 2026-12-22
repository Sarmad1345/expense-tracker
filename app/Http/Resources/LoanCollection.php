<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class LoanCollection extends ResourceCollection
{
    public $collects = LoanResource::class;

    /** @return array<int, array<string, mixed>> */
    public function toArray(Request $request): array
    {
        return $this->collection->map(
            fn (LoanResource $resource) => $resource->toArray($request),
        )->values()->all();
    }
}
