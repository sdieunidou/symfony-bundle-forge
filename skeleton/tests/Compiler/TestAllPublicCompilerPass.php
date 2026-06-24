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

namespace __NS__\Tests\Compiler;

use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * Test-only pass that flips this bundle's own services and aliases public so
 * container tests can fetch them by id. Scoped to the bundle namespace so it never
 * touches framework services (whose conditional aliases must stay private).
 * NEVER used in production wiring.
 */
final class TestAllPublicCompilerPass implements CompilerPassInterface
{
    private const NAMESPACE_PREFIX = '__NS__\\';

    public function process(ContainerBuilder $container): void
    {
        foreach ($container->getDefinitions() as $id => $definition) {
            if (str_starts_with($id, self::NAMESPACE_PREFIX)) {
                $definition->setPublic(true);
            }
        }

        foreach ($container->getAliases() as $id => $alias) {
            if (str_starts_with($id, self::NAMESPACE_PREFIX)) {
                $alias->setPublic(true);
            }
        }
    }
}
