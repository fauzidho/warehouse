<?php

namespace App\Policies;

use App\Models\StockTransaction;
use App\Models\User;

class StockTransactionPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, StockTransaction $transaction): bool
    {
        return $user->canAccessLocationId($transaction->location_id);
    }

    public function create(User $user): bool
    {
        return true;
    }
}
