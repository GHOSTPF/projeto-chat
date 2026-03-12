<?php

namespace App\Http\Resources\User;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'name'               => $this->name,
            'email'              => $this->email,
            'avatar'             => $this->avatar ? Storage::url($this->avatar) : null,
            'bio'                => $this->bio,
            'is_online'          => $this->is_online,
            'last_seen_at'       => $this->last_seen_at?->toIso8601String(),
            'two_factor_enabled' => $this->two_factor_enabled,
            'locale'             => $this->locale,
            'created_at'         => $this->created_at->toIso8601String(),
        ];
    }
}
