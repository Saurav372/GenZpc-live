<?php

namespace App;

class Staff
{
    public const ROLES = [
        'owner' => 'Super Admin', 'admin' => 'Admin', 'product' => 'Product Manager', 'orders' => 'Order Manager', 'inventory' => 'Inventory Manager', 'warehouse' => 'Warehouse Staff', 'accounts' => 'Accountant', 'support' => 'Customer Support', 'sales' => 'Sales Executive'];

    public const DEFAULTS = [
        'admin' => ['Data', 'Recovery', 'Products', 'Inventory', 'Orders', 'Customers', 'Promotions', 'Quotes', 'Inbox', 'Reviews', 'Payments', 'Audit', 'Outbox', 'Rules', 'Reports', 'catalog.edit', 'stock.edit', 'sales.reply', 'support.reply', 'orders.pack', 'orders.approve', 'orders.cancel', 'orders.refund', 'orders.settle', 'orders.ship', 'orders.invoice', 'rules.edit', 'promo.edit', 'reports.export', 'reviews.edit', 'outbox.retry'],
        'sales' => ['Quotes', 'Inbox', 'Catalogue', 'sales.reply'],
        'support' => ['Inbox', 'support.reply'],
        'accounts' => ['Payments', 'Reports', 'reports.export', 'orders.invoice'],
        'inventory' => ['Inventory', 'stock.edit'],
        'warehouse' => ['Orders', 'orders.pack', 'orders.ship'],
        'product' => ['Products', 'Reviews', 'catalog.edit', 'reviews.edit'],
        'orders' => ['Orders', 'Quotes', 'sales.reply', 'orders.pack', 'orders.ship', 'orders.approve', 'orders.cancel', 'orders.settle'],
    ];

    public static function can(string $key): bool
    {
        $user = auth()->user();
        if (! $user?->admin) {
            return false;
        }
        if ($user->role === 'owner') {
            return true;
        }
        if ($key === 'Data' && $user->role !== 'admin') {
            return false;
        }if (in_array($key, ['Settings', 'Staff', 'owner'], true)) {
            return false;
        }

        return $key === 'Dashboard' || in_array($key, $user->permissions ?? self::DEFAULTS[$user->role] ?? [], true);
    }

    public static function orderPermission(string $action): string
    {
        return match ($action) {
            'Technical sign-off' => 'orders.approve',
            'Record courier collection','Confirm delivery','Mark picked up' => 'orders.ship',
            'Retry allocation','Decline waiting','Accept cancellation','Reject cancellation' => 'orders.cancel',
            'Confirm full refund' => 'orders.refund',
            'Mark paid' => 'orders.settle',
            default => 'orders.pack'
        };
    }

    public static function permission($r): string
    {
        return match ($r->segment(2)) {
            null => $r->input('tab', 'Dashboard'),
            'tickets' => 'support.reply','draft' => 'sales.reply','parcel' => 'orders.ship','data' => 'Data','recovery' => 'Recovery','save' => 'catalog.edit','stock' => 'stock.edit','orders' => self::orderPermission((string) $r->input('action')),
            'requests','extend' => 'Dashboard','reviews' => 'reviews.edit','promotions','bundles' => 'promo.edit','assign' => 'sales.reply',
            'reports' => 'reports.export','rules' => 'rules.edit','invoice' => 'orders.invoice','retry' => 'outbox.retry',
            'packing' => 'Orders','quotes' => 'Quotes','announcement' => 'Settings',default => 'owner'
        };
    }
}
