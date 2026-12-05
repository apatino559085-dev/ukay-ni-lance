<?php

namespace App\Filament\Widgets;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\Product;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class UkayStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $lowStockThreshold = (int) config('ukay.inventory.low_stock_threshold', 2);
        $lowStockCount = Product::query()
            ->where('status', ProductStatus::Published)
            ->whereRaw('stock_quantity <= (reserved_quantity + ?)', [$lowStockThreshold])
            ->count();

        $availableUnits = (int) Product::query()
            ->where('status', ProductStatus::Published)
            ->selectRaw('COALESCE(SUM(CASE WHEN stock_quantity > reserved_quantity THEN stock_quantity - reserved_quantity ELSE 0 END), 0) as qty')
            ->value('qty');

        $reservedUnits = (int) Product::query()->sum('reserved_quantity');
        $publishedCount = Product::query()->where('status', ProductStatus::Published)->count();

        if (! (auth()->user()?->isAdmin() ?? false)) {
            return [
                Stat::make('Published Products', number_format($publishedCount))
                    ->description('Active catalog SKUs'),
                Stat::make('Available Stock Units', number_format($availableUnits))
                    ->description('Ready for purchase')
                    ->color('success'),
                Stat::make('Reserved in Checkout', number_format($reservedUnits))
                    ->description('Pending checkout/payment')
                    ->color('warning'),
                Stat::make('Low / Sold-Out Stock', number_format($lowStockCount))
                    ->description("Published items with ≤ {$lowStockThreshold} available")
                    ->color($lowStockCount > 0 ? 'warning' : 'success'),
            ];
        }

        $totalOrders = Order::query()->count();
        $pendingOrders = Order::query()->where('order_status', OrderStatus::Pending)->count();
        $awaitingShipment = Order::query()
            ->whereIn('order_status', [OrderStatus::Confirmed, OrderStatus::Processing])
            ->count();
        $completedOrders = Order::query()->where('order_status', OrderStatus::Delivered)->count();

        $grossSales = (float) Order::query()
            ->whereNotIn('order_status', [OrderStatus::Cancelled, OrderStatus::Returned])
            ->sum('grand_total');

        $collectedPayments = (float) Order::query()
            ->whereIn('payment_status', [PaymentStatus::Paid, PaymentStatus::CodCollected])
            ->sum('grand_total');

        $codPending = (float) Order::query()
            ->where('payment_status', PaymentStatus::CodCollectionPending)
            ->whereNotIn('order_status', [OrderStatus::Cancelled, OrderStatus::Returned])
            ->sum('grand_total');

        return [
            Stat::make('Total Orders', number_format($totalOrders))
                ->description("{$pendingOrders} pending · {$awaitingShipment} awaiting shipment"),
            Stat::make('Completed Orders', number_format($completedOrders))
                ->description('Delivered orders')
                ->color('success'),
            Stat::make('Gross Sales (Non-Cancelled)', '₱'.number_format($grossSales, 2))
                ->description('Includes shipping; before refunds'),
            Stat::make('Collected Payments', '₱'.number_format($collectedPayments, 2))
                ->description('Paid (GCash/Maya/Bank) + COD Collected')
                ->color('success'),
            Stat::make('COD Awaiting Collection', '₱'.number_format($codPending, 2))
                ->description('Pending courier remittance')
                ->color('warning'),
            Stat::make('Low / Sold-Out Stock', number_format($lowStockCount))
                ->description("Published items with ≤ {$lowStockThreshold} available")
                ->color($lowStockCount > 0 ? 'warning' : 'success'),
        ];
    }
}
