<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'name' => $this->label(),
            'type' => $this->type,
            'color' => $this->color,
            'icon' => $this->icon,
            'is_default' => (bool) $this->is_default,
        ];
    }
}
