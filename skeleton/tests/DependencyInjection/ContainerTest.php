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

namespace __NS__\Tests\DependencyInjection;

use __NS__\__BUNDLE_CLASS__;
use __NS__\Command\GreetingDiagnoseCommand;
use __NS__\Contracts\GreetingManagerInterface;
use __NS__\Greeter\GreetingManager;
use __NS__\Tests\Compiler\TestAllPublicCompilerPass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Exception\InvalidConfigurationException;
use Symfony\Component\DependencyInjection\ContainerBuilder;

final class ContainerTest extends TestCase
{
    public function testWiresThePublicServices(): void
    {
        $container = $this->compile();

        self::assertTrue($container->hasDefinition(GreetingManager::class));
        self::assertTrue($container->hasAlias(GreetingManagerInterface::class));
        self::assertTrue($container->hasDefinition(GreetingDiagnoseCommand::class));

        $manager = $container->get(GreetingManagerInterface::class);
        self::assertInstanceOf(GreetingManagerInterface::class, $manager);
        self::assertSame('Good day, Ada.', $manager->greet('Ada'));
        self::assertSame(['formal', 'casual'], $manager->styles());
    }

    public function testCompilerPassRejectsADefaultStyleWithoutAGreeter(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('no greeter provides that style');

        $this->compile(['default_style' => 'nonexistent']);
    }

    public function testConfigurationRejectsAFormatWithoutThePlaceholder(): void
    {
        $this->expectException(InvalidConfigurationException::class);
        $this->expectExceptionMessage('{name}');

        $this->compile(['format' => 'no placeholder here']);
    }

    /**
     * @param array<string, mixed> $config
     */
    private function compile(array $config = []): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.debug', true);

        $bundle = new __BUNDLE_CLASS__();
        $extension = $bundle->getContainerExtension();
        self::assertNotNull($extension);

        $container->registerExtension($extension);
        $extension->load([$config], $container);
        $bundle->build($container);
        $container->addCompilerPass(new TestAllPublicCompilerPass());
        $container->compile();

        return $container;
    }
}
