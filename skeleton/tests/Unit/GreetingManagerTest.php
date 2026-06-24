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

namespace __NS__\Tests\Unit;

use __NS__\Contracts\GreeterInterface;
use __NS__\Exception\UnknownStyleException;
use __NS__\Greeter\CasualGreeter;
use __NS__\Greeter\FormalGreeter;
use __NS__\Greeter\GreetingManager;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(GreetingManager::class)]
final class GreetingManagerTest extends TestCase
{
    public function testGreetsWithTheDefaultStyle(): void
    {
        self::assertSame('Good day, Ada.', $this->manager()->greet('Ada'));
    }

    public function testGreetsWithAnExplicitStyle(): void
    {
        self::assertSame('Hey Ada!', $this->manager()->greet('Ada', 'casual'));
    }

    public function testListsStylesOrderedByPriority(): void
    {
        self::assertSame(['formal', 'casual'], $this->manager()->styles());
    }

    public function testThrowsOnUnknownExplicitStyle(): void
    {
        $this->expectException(UnknownStyleException::class);
        $this->expectExceptionMessage('Unknown greeting style "shouty"');

        $this->manager()->greet('Ada', 'shouty');
    }

    public function testFallsBackToTheConfiguredFormatWhenDefaultStyleHasNoGreeter(): void
    {
        $manager = new GreetingManager([], 'formal', 'Hello, {name}!', 'upper', true);

        self::assertSame('HELLO, ADA!', $manager->greet('  Ada  '));
    }

    #[DataProvider('caseProvider')]
    public function testAppliesLetterCase(string $case, string $expected): void
    {
        $manager = new GreetingManager([new FormalGreeter()], 'formal', 'Hello, {name}!', $case, false);

        self::assertSame($expected, $manager->greet('Ada'));
    }

    /**
     * @return iterable<string, array{string, string}>
     */
    public static function caseProvider(): iterable
    {
        yield 'none' => ['none', 'Good day, Ada.'];
        yield 'upper' => ['upper', 'GOOD DAY, ADA.'];
        yield 'lower' => ['lower', 'good day, ada.'];
    }

    /**
     * @param iterable<GreeterInterface>|null $greeters
     */
    private function manager(?iterable $greeters = null): GreetingManager
    {
        return new GreetingManager(
            $greeters ?? [new FormalGreeter(), new CasualGreeter()],
            'formal',
            'Hello, {name}!',
            'none',
            true,
        );
    }
}
