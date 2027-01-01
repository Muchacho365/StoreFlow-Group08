<?php

namespace App\Models\Concerns;

use App\Models\Business;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use RuntimeException;

/**
 * Enforces tenant isolation on Eloquent models owned by a business.
 *
 * Apply this trait to every domain model whose table carries a `business_id`
 * column. Do NOT apply it to global models (`Business`, `Role`) or `User`
 * (which must be queried during authentication before a user is resolved).
 */
trait BelongsToBusiness
{
    protected static function bootBelongsToBusiness(): void
    {
        static::addGlobalScope('business', function (Builder $builder): void {
            if (Auth::hasUser()) {
                $businessId = Auth::user()->business_id;

                if ($businessId === null) {
                    $builder->whereRaw('1 = 0');

                    return;
                }

                $builder->where(
                    $builder->getModel()->qualifyColumn('business_id'),
                    $businessId
                );

                return;
            }

            // Fail closed on unauthenticated HTTP requests while allowing
            // CLI commands, seeders, and console tooling to operate explicitly.
            if (! app()->runningInConsole()) {
                $builder->whereRaw('1 = 0');
            }
        });

        static::creating(function (Model $model): void {
            if (! Auth::hasUser()) {
                return;
            }

            $businessId = Auth::user()->business_id;

            if ($businessId === null) {
                throw new RuntimeException('Authenticated user is not assigned to a business.');
            }

            // Always bind new records to the authenticated tenant, ignoring request input.
            $model->setAttribute('business_id', $businessId);
        });

        static::updating(function (Model $model): void {
            if (! Auth::hasUser() || ! $model->isDirty('business_id')) {
                return;
            }

            $businessId = Auth::user()->business_id;

            if ($businessId === null || (int) $model->getAttribute('business_id') !== (int) $businessId) {
                throw new RuntimeException('Cannot reassign a record to a different business.');
            }
        });
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function scopeForBusiness(Builder $query, int $businessId): Builder
    {
        return $query
            ->withoutGlobalScope('business')
            ->where($query->getModel()->qualifyColumn('business_id'), $businessId);
    }

    public function scopeWithoutBusinessScope(Builder $query): Builder
    {
        return $query->withoutGlobalScope('business');
    }
}
