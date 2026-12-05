<?php

namespace App\Policies;

use App\Models\Order;
use App\Models\User;

class OrderPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->canAccessAdmin();
    }

    public function view(User $user, Order $order): bool
    {
        return $user->canAccessAdmin() || ($order->user_id !== null && $order->user_id === $user->id);
    }

    public function update(User $user, Order $order): bool
    {
        return $user->canAccessAdmin();
    }

    public function cancel(User $user, Order $order): bool
    {
        if ($user->canAccessAdmin()) {
            return true;
        }

        return $order->user_id !== null
            && $order->user_id === $user->id
            && $order->order_status->canTransitionTo(\App\Enums\OrderStatus::Cancelled);
    }
}
