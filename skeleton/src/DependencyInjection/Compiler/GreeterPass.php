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

namespace __NS__\DependencyInjection\Compiler;

use __NS__\Greeter\GreetingManager;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @internal
 *
 * Fails the container build with an actionable message when the configured
 * default greeting style has no matching greeter — a misconfiguration that would
 * otherwise only surface at runtime
 */
final class GreeterPass implements CompilerPassInterface
{
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition(GreetingManager::class)) {
            return;
        }

        $styles = [];
        foreach ($container->findTaggedServiceIds('__ALIAS__.greeter') as $tags) {
            foreach ($tags as $tag) {
                if (isset($tag['style']) && \is_string($tag['style'])) {
                    $styles[] = $tag['style'];
                }
            }
        }

        if (!$container->hasParameter('__ALIAS__.default_style')) {
            return;
        }

        $default = $container->getParameter('__ALIAS__.default_style');
        if (!\is_string($default) || [] === $styles || \in_array($default, $styles, true)) {
            return;
        }

        throw new InvalidConfigurationException(\sprintf('The configured "__ALIAS__.default_style" is "%s", but no greeter provides that style. Registered styles: %s. Register a greeter with #[AsGreeter(style: "%s")] or change "default_style".', $default, '"'.implode('", "', array_values(array_unique($styles))).'"', $default));
    }
}
