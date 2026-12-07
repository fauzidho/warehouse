<?php

namespace App\Models\Concerns;

use App\Models\Location;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

trait BelongsToLocation
{
    public function locationModel(): BelongsTo
    {
        return $this->belongsTo(Location::class, 'location_id');
    }

    /**
     * Expose location name string for existing views while storing location_id FK.
     */
    public function getLocationAttribute(): ?string
    {
        return $this->locationModel?->name;
    }

    /**
     * Filter records by location_id or location name.
     */
    public function scopeForLocation(Builder $query, int|string|null $location): Builder
    {
        if (empty($location) || $location === 'all') {
            return $query;
        }

        if (is_numeric($location)) {
            return $query->where($this->getTable() . '.location_id', (int) $location);
        }

        $locationId = Location::where('name', $location)
            ->orWhere('code', $location)
            ->value('id');

        if ($locationId) {
            return $query->where($this->getTable() . '.location_id', $locationId);
        }

        return $query->whereRaw('1 = 0');
    }

    /**
     * Restrict query results to locations accessible by the given user.
     */
    public function scopeAccessibleBy(Builder $query, ?User $user): Builder
    {
        if (!$user || $user->isAdmin()) {
            return $query;
        }

        return $query->where($this->getTable() . '.location_id', $user->assignedLocationId());
    }
}
