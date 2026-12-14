<?php

namespace App\Http\Controllers\Api;

use App\Enums\CarType;
use App\Http\Controllers\Controller;
use App\Http\Resources\PacketResource;
use App\Models\Packet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PacketController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'car_type' => ['nullable', 'string', Rule::in(CarType::values())],
        ]);

        $packets = Packet::query()
            ->when(
                isset($validated['car_type']),
                static fn ($query) => $query->where('car_type', $validated['car_type'])
            )
            ->orderBy('car_type')
            ->orderBy('price')
            ->get();

        return PacketResource::collection($packets);
    }
}
