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

namespace __NS__\Attribute;

/**
 * @api
 *
 * Marks a {@see \__NS__\Contracts\GreeterInterface} implementation as a greeting
 * style provider. The bundle autoconfigures every annotated service, so no
 * service tag has to be written by hand.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final class AsGreeter
{
    public function __construct(
        /**
         * The style identifier (must match the value returned by getStyle()).
         */
        public string $style,
        /**
         * Higher priority greeters are preferred and listed first.
         */
        public int $priority = 0,
    ) {
        if ('' === $style) {
            throw new \InvalidArgumentException('The #[AsGreeter] "style" argument cannot be empty.');
        }
    }
}
