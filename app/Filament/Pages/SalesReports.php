<?php

namespace App\Filament\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Enums\ProductStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Product;
use BackedEnum;
use Carbon\CarbonInterface;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use UnitEnum;

class SalesReports extends Page
{
    protected string $view = 'filament.pages.sales-reports';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static string|UnitEnum|null $navigationGroup = 'Reports & Audit';

    protected static ?int $navigationSort = 1;

    protected static ?string $title = 'Sales & Reconciliation Reports';

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return [
            'periods' => [
                'Today' => $this->summarizePeriod(now()->startOfDay()),
                'Last 7 Days' => $this->summarizePeriod(now()->subDays(6)->startOfDay()),
                'This Month' => $this->summarizePeriod(now()->startOfMonth()),
            ],
            'inventory' => [
                'published_available_units' => (int) Product::query()
                    ->where('status', ProductStatus::Published)
                    ->selectRaw('COALESCE(SUM(CASE WHEN stock_quantity > reserved_quantity THEN stock_quantity - reserved_quantity ELSE 0 END), 0) as qty')
                    ->value('qty'),
                'reserved_units' => (int) Product::query()->sum('reserved_quantity'),
                'sold_out_published' => Product::query()
                    ->where('status', ProductStatus::Published)
                    ->whereColumn('stock_quantity', '<=', 'reserved_quantity')
                    ->count(),
                'products_sold_units' => (int) OrderItem::query()
                    ->whereHas('order', fn ($q) => $q->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]))
                    ->sum('quantity'),
            ],
            'reconciliation' => [
                'online_paid' => (float) Payment::query()->where('status', PaymentStatus::Paid)->sum('amount'),
                'online_pending' => (float) Payment::query()->where('status', PaymentStatus::Pending)->sum('amount'),
                'cod_pending' => (float) Order::query()
                    ->where('payment_status', PaymentStatus::CodCollectionPending)
                    ->whereNotIn('order_status', [OrderStatus::Cancelled, OrderStatus::Returned])
                    ->sum('grand_total'),
                'cod_collected' => (float) Order::query()->where('payment_status', PaymentStatus::CodCollected)->sum('grand_total'),
                'refunded' => (float) Payment::query()->where('status', PaymentStatus::Refunded)->sum('amount'),
                'total_change_given' => (float) Payment::query()
                    ->whereIn('status', [PaymentStatus::Paid->value, PaymentStatus::CodCollected->value])
                    ->sum('change_amount'),
            ],
            'paymentByMode' => Payment::query()
                ->select(
                    'payment_method',
                    DB::raw('COUNT(*) as tx_count'),
                    DB::raw('COALESCE(SUM(amount), 0) as total_billed'),
                    DB::raw("COALESCE(SUM(CASE WHEN status IN ('paid', 'cod_collected') THEN amount ELSE 0 END), 0) as total_collected"),
                    DB::raw("COALESCE(SUM(CASE WHEN status IN ('pending', 'cod_collection_pending') THEN amount ELSE 0 END), 0) as total_pending"),
                    DB::raw('COALESCE(SUM(change_amount), 0) as total_change')
                )
                ->groupBy('payment_method')
                ->orderBy('payment_method')
                ->get(),
            'revenueByProduct' => OrderItem::query()
                ->select(
                    'sku_snapshot',
                    'product_name_snapshot',
                    DB::raw('SUM(quantity) as units_sold'),
                    DB::raw('SUM(line_total) as gross_item_revenue')
                )
                ->whereHas('order', fn ($q) => $q->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]))
                ->groupBy('sku_snapshot', 'product_name_snapshot')
                ->orderByDesc('gross_item_revenue')
                ->limit(10)
                ->get(),
        ];
    }

    /**
     * @return array<string, float|int>
     */
    private function summarizePeriod(CarbonInterface $since): array
    {
        $validOrders = Order::query()
            ->where('created_at', '>=', $since)
            ->whereNotIn('order_status', [OrderStatus::Cancelled->value, OrderStatus::Returned->value]);

        $orderCount = (clone $validOrders)->count();
        $grossProductSales = (float) (clone $validOrders)->sum('subtotal');
        $discounts = (float) (clone $validOrders)->sum('discount_total');
        $shippingCharges = (float) (clone $validOrders)->sum('shipping_fee');
        $refunds = (float) Payment::query()
            ->where('updated_at', '>=', $since)
            ->where('status', PaymentStatus::Refunded)
            ->sum('amount');
        $collectedPayments = (float) Order::query()
            ->where('created_at', '>=', $since)
            ->whereIn('payment_status', [PaymentStatus::Paid->value, PaymentStatus::CodCollected->value])
            ->sum('grand_total');

        $estimatedNetRevenue = max(0, $grossProductSales - $discounts - $refunds);

        return [
            'orders' => $orderCount,
            'gross_sales' => $grossProductSales,
            'discounts' => $discounts,
            'shipping_charges' => $shippingCharges,
            'refunds' => $refunds,
            'collected_payments' => $collectedPayments,
            'estimated_net_revenue' => $estimatedNetRevenue,
        ];
    }
}
