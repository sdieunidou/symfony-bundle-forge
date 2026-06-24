<?php

declare(strict_types=1);

/*
 * This file is part of the __BUNDLE_TITLE__ package.
 *
 * (c) __AUTHOR_NAME__ <__AUTHOR_EMAIL__>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Symfony\Component\DependencyInjection\Loader\Configurator;

use __NS__\Contracts\GreetingManagerInterface;
use __NS__\Greeter\CasualGreeter;
use __NS__\Greeter\FormalGreeter;
use __NS__\Greeter\GreetingManager;

return static function (ContainerConfigurator $container): void {
    $services = $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
            ->private();

    // Built-in greeters. Autoconfiguration reads their #[AsGreeter] attribute and
    // tags them with the right style and priority — no manual tagging needed.
    $services->set(FormalGreeter::class);
    $services->set(CasualGreeter::class);

    $services->set(GreetingManager::class)
        ->arg('$greeters', tagged_iterator('__ALIAS__.greeter'))
        ->arg('$defaultStyle', param('__ALIAS__.default_style'))
        ->arg('$format', param('__ALIAS__.format'))
        ->arg('$case', param('__ALIAS__.case'))
        ->arg('$trim', param('__ALIAS__.trim'))
        ->arg('$logger', service('logger')->nullOnInvalid());

    // Public, autowirable contract for consumers; the implementation stays internal.
    $services->alias(GreetingManagerInterface::class, GreetingManager::class);
};
