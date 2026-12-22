<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

class CategoryCollection extends ResourceCollection
{
    public $collects = CategoryResource::class;

    /** @return array<int, array<string, mixed>> */
    public function toArray(Request $request): array
    {
        return $this->collection->map(
            fn (CategoryResource $resource) => $resource->toArray($request),
        )->values()->all();
    }
}
