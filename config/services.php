<?php

declare(strict_types=1);

use App\Domain\Repository\VendingMachineRepository;
use App\Infrastructure\Persistence\InMemoryVendingMachineRepository;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
        ->autowire()
        ->autoconfigure();

    $services
        ->load('App\\', __DIR__ . '/../src/')
        ->exclude([
            __DIR__ . '/../src/Domain/',
            __DIR__ . '/../src/Infrastructure/Symfony/',
        ]);

    $services->alias(VendingMachineRepository::class, InMemoryVendingMachineRepository::class);
};
