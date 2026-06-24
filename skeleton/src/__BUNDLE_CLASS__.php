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

namespace __NS__;

use __NS__\Attribute\AsGreeter;
use __NS__\DependencyInjection\Compiler\GreeterPass;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\ChildDefinition;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

/**
 * The bundle entry point. It carries no business logic: it only declares the
 * semantic configuration, wires the service container and registers compiler
 * passes. Sealed against extension; the public API lives in {@see Contracts}.
 */
final class __BUNDLE_CLASS__ extends AbstractBundle
{
    protected string $extensionAlias = '__ALIAS__';

    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->scalarNode('default_style')
                    ->info('Greeter style used when greet() is called without an explicit style.')
                    ->defaultValue('formal')
                    ->cannotBeEmpty()
                ->end()
                ->scalarNode('format')
                    ->info('Fallback greeting template; the "{name}" placeholder is replaced with the greeted name.')
                    ->example('Hello, {name}!')
                    ->defaultValue('Hello, {name}!')
                    ->cannotBeEmpty()
                    ->validate()
                        ->ifTrue(static fn (string $value): bool => !str_contains($value, '{name}'))
                        ->thenInvalid('The greeting "format" option must contain the "{name}" placeholder.')
                    ->end()
                ->end()
                ->enumNode('case')
                    ->info('Letter case applied to the rendered greeting.')
                    ->values(['none', 'upper', 'lower'])
                    ->defaultValue('none')
                ->end()
                ->booleanNode('trim')
                    ->info('Whether surrounding whitespace is trimmed from the greeted name.')
                    ->defaultTrue()
                ->end()
            ->end()
        ;
    }

    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->import('../config/services.php');

        $container->parameters()
            ->set('__ALIAS__.default_style', $config['default_style'])
            ->set('__ALIAS__.format', $config['format'])
            ->set('__ALIAS__.case', $config['case'])
            ->set('__ALIAS__.trim', $config['trim'])
        ;

        // Zero-config extension point: carrying #[AsGreeter] is enough — users
        // never hand-write a service tag. The attribute also sets the style and
        // priority used to order and select greeters.
        $builder->registerAttributeForAutoconfiguration(
            AsGreeter::class,
            static function (ChildDefinition $definition, AsGreeter $attribute): void {
                $definition->addTag('__ALIAS__.greeter', [
                    'style' => $attribute->style,
                    'priority' => $attribute->priority,
                ]);
            },
        );

        // Conditional feature loading: the diagnostic console command is only
        // registered when the Console component is installed, so the bundle is
        // usable in console-less (API-only) applications.
        if (class_exists(Command::class)) {
            $container->import('../config/console.php');
        }
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        $container->addCompilerPass(new GreeterPass());
    }
}
