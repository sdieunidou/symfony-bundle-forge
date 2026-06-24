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

namespace __NS__\Greeter;

use __NS__\Attribute\AsGreeter;
use __NS__\Contracts\GreeterInterface;

/**
 * @internal
 */
#[AsGreeter(style: 'casual', priority: -10)]
final class CasualGreeter implements GreeterInterface
{
    public function getStyle(): string
    {
        return 'casual';
    }

    public function greet(string $name): string
    {
        return \sprintf('Hey %s!', $name);
    }
}
