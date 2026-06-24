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

namespace __NS__\Contracts;

use __NS__\Attribute\AsGreeter;

/**
 * @api
 *
 * A pluggable greeting strategy. Implement this interface and tag the class with
 * {@see AsGreeter} to register a new greeting style; the bundle autoconfigures it
 * — no service definition or tag needs to be written by hand.
 */
interface GreeterInterface
{
    /**
     * The style identifier this greeter renders (e.g. "formal", "casual").
     */
    public function getStyle(): string;

    /**
     * Render a greeting for the given (already normalised) name.
     */
    public function greet(string $name): string;
}
