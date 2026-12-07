<?php

namespace App\Providers;

use App\Contracts\MemberRepositoryInterface;
use App\Contracts\TransactionRepositoryInterface;
use App\Contracts\WasteItemRepositoryInterface;
use App\Contracts\WastePricingCalculatorInterface;
use App\Repositories\MemberRepository;
use App\Repositories\TransactionRepository;
use App\Repositories\WasteItemRepository;
use App\Services\Calculators\StandardPricingCalculator;
use App\Storage\DatabaseManager;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MemberRepositoryInterface::class, MemberRepository::class);
        $this->app->bind(TransactionRepositoryInterface::class, TransactionRepository::class);
        $this->app->bind(WasteItemRepositoryInterface::class, WasteItemRepository::class);
        $this->app->bind(WastePricingCalculatorInterface::class, StandardPricingCalculator::class);
    }

    public function boot(): void
    {
        $connectionName = config('database.default');
        $connection = config("database.connections.{$connectionName}");

        if ($connection['driver'] === 'sqlite') {
            DatabaseManager::setDatabasePath($connection['database']);
            return;
        }

        DatabaseManager::setConnectionConfig($connection);
    }
}
