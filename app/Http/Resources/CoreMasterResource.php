<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CoreMasterResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        // Internal-only endpoints. Public serializers must explicitly allowlist fields.
        return $this->resource->attributesToArray();
    }
}
