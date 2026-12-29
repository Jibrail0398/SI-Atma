<?php

namespace App\Http\Resources;

use App\Models\Packet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Packet
 */
class PacketResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'training_quota' => $this->training_quota,
            'price' => $this->price,
            'car_type' => $this->car_type->value,
            'best_seller' => (bool) $this->best_seller,
        ];
    }
}
