<?php

declare(strict_types=1);

namespace App\Providers;

use App\Repositories\Contracts\BranchRepositoryInterface;
use App\Repositories\Contracts\CartRepositoryInterface;
use App\Repositories\Contracts\CatalogRepositoryInterface;
use App\Repositories\Contracts\CmsRepositoryInterface;
use App\Repositories\Contracts\CustomerRepositoryInterface;
use App\Repositories\Contracts\DeliveryRepositoryInterface;
use App\Repositories\Contracts\InfrastructureRepositoryInterface;
use App\Repositories\Contracts\InventoryRepositoryInterface;
use App\Repositories\Contracts\MembershipRepositoryInterface;
use App\Repositories\Contracts\OrderRepositoryInterface;
use App\Repositories\Contracts\PosRepositoryInterface;
use App\Repositories\Contracts\PromotionRepositoryInterface;
use App\Repositories\Contracts\SetingSystemRepositoryInterface;
use App\Repositories\Contracts\SupplierRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Repositories\Eloquent\BranchRepository;
use App\Repositories\Eloquent\CartRepository;
use App\Repositories\Eloquent\CatalogRepository;
use App\Repositories\Eloquent\CmsRepository;
use App\Repositories\Eloquent\CustomerRepository;
use App\Repositories\Eloquent\DeliveryRepository;
use App\Repositories\Eloquent\InfrastructureRepository;
use App\Repositories\Eloquent\InventoryRepository;
use App\Repositories\Eloquent\MembershipRepository;
use App\Repositories\Eloquent\OrderRepository;
use App\Repositories\Eloquent\PosRepository;
use App\Repositories\Eloquent\PromotionRepository;
use App\Repositories\Eloquent\SetingSystemRepository;
use App\Repositories\Eloquent\SupplierRepository;
use App\Repositories\Eloquent\UserRepository;
use Illuminate\Support\ServiceProvider;

class RepositoryServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $bindings = [
            UserRepositoryInterface::class => UserRepository::class,
            BranchRepositoryInterface::class => BranchRepository::class,
            CatalogRepositoryInterface::class => CatalogRepository::class,
            SupplierRepositoryInterface::class => SupplierRepository::class,
            InventoryRepositoryInterface::class => InventoryRepository::class,
            CustomerRepositoryInterface::class => CustomerRepository::class,
            MembershipRepositoryInterface::class => MembershipRepository::class,
            PromotionRepositoryInterface::class => PromotionRepository::class,
            CartRepositoryInterface::class => CartRepository::class,
            OrderRepositoryInterface::class => OrderRepository::class,
            DeliveryRepositoryInterface::class => DeliveryRepository::class,
            PosRepositoryInterface::class => PosRepository::class,
            CmsRepositoryInterface::class => CmsRepository::class,
            InfrastructureRepositoryInterface::class => InfrastructureRepository::class,
            SetingSystemRepositoryInterface::class => SetingSystemRepository::class,
        ];

        foreach ($bindings as $abstract => $concrete) {
            $this->app->bind($abstract, $concrete);
        }
    }
}
