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

use __NS__\Command\GreetingDiagnoseCommand;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set(GreetingDiagnoseCommand::class)
            ->autoconfigure()
            ->arg('$greetingManager', service(\__NS__\Contracts\GreetingManagerInterface::class))
            ->arg('$defaultStyle', param('__ALIAS__.default_style'));
};
