<?php

namespace App\Http\Resources;

use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * A library account as staff see it. Expects `roles` loaded.
 *
 * @mixin User
 */
class AdminUserResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'full_name' => $this->full_name,
            'email' => $this->email,
            'phone' => $this->phone,
            'card_number' => $this->card_number,
            'role' => $this->roles->contains('name', UserRole::Admin->value) ? UserRole::Admin : UserRole::Member,
            'status' => UserStatus::of($this->resource),
            'invited_at' => $this->created_at?->toIso8601String(),
            'registered_at' => $this->registered_at?->toIso8601String(),
            'revoked_at' => $this->revoked_at?->toIso8601String(),
        ];
    }
}
