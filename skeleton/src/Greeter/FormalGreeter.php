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
#[AsGreeter(style: 'formal', priority: 0)]
final class FormalGreeter implements GreeterInterface
{
    public function getStyle(): string
    {
        return 'formal';
    }

    public function greet(string $name): string
    {
        return \sprintf('Good day, %s.', $name);
    }
}
