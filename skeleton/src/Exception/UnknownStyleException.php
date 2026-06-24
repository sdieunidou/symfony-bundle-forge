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

namespace __NS__\Exception;

/**
 * @api
 */
final class UnknownStyleException extends \InvalidArgumentException implements ExceptionInterface
{
    /**
     * @param list<string> $available
     */
    public static function forStyle(string $style, array $available): self
    {
        return new self(\sprintf(
            'Unknown greeting style "%s". Available styles: %s. Did you forget the #[AsGreeter] attribute on your greeter?',
            $style,
            [] === $available ? '(none registered)' : '"'.implode('", "', $available).'"',
        ));
    }
}
