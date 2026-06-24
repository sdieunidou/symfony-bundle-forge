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

/**
 * @api
 *
 * The public entry point of the bundle. Autowire this interface to render
 * greetings; the concrete implementation is an internal detail.
 */
interface GreetingManagerInterface
{
    /**
     * Render a greeting for $name using $style (or the configured default style).
     *
     * @throws \__NS__\Exception\UnknownStyleException if $style is given but no greeter provides it
     */
    public function greet(string $name, ?string $style = null): string;

    /**
     * The list of greeting styles currently available, sorted by priority.
     *
     * @return list<string>
     */
    public function styles(): array;
}
