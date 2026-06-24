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

namespace __NS__\Tests\Functional;

use __NS__\Contracts\GreetingManagerInterface;
use __NS__\Tests\TestKernel;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

/**
 * Boots the real bundle inside a kernel and asserts the wiring works end to end,
 * including the zero-configuration boot path.
 */
final class BundleBootTest extends KernelTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
        TestKernel::$config = [];
    }

    protected static function getKernelClass(): string
    {
        return TestKernel::class;
    }

    public function testBootsWithoutAnyConfiguration(): void
    {
        self::bootKernel();

        $manager = self::getContainer()->get(GreetingManagerInterface::class);
        self::assertInstanceOf(GreetingManagerInterface::class, $manager);
        self::assertSame('Good day, Ada.', $manager->greet('Ada'));
        self::assertSame(['formal', 'casual'], $manager->styles());
    }

    public function testHonoursCustomConfiguration(): void
    {
        TestKernel::$config = ['default_style' => 'casual', 'case' => 'upper'];

        self::bootKernel();

        $manager = self::getContainer()->get(GreetingManagerInterface::class);
        self::assertInstanceOf(GreetingManagerInterface::class, $manager);
        self::assertSame('HEY ADA!', $manager->greet('Ada'));
    }
}
