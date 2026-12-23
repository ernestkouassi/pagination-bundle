<?php

declare(strict_types=1);

namespace Oka\PaginationBundle\Tests\Kernel;

use Oka\PaginationBundle\OkaPaginationBundle;
use Symfony\Bundle\FrameworkBundle\FrameworkBundle;
use Symfony\Component\Config\Loader\LoaderInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\HttpKernel\Kernel;

/**
 * @author Ernest KOUASSI <ernestkouassi02@gmail.com>
 */
class MinimalKernel extends Kernel
{
    public function registerBundles(): iterable
    {
        return [new FrameworkBundle(), new OkaPaginationBundle()];
    }

    public function registerContainerConfiguration(LoaderInterface $loader): void
    {
        $loader->load(static function (ContainerBuilder $container): void {
            $container->loadFromExtension('framework', ['test' => true, 'secret' => 'secret']);
        });
    }

    public function getCacheDir(): string
    {
        return sys_get_temp_dir().'/oka_pagination_minimal_kernel/cache';
    }

    public function getLogDir(): string
    {
        return sys_get_temp_dir().'/oka_pagination_minimal_kernel/log';
    }
}
