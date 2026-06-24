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

use __NS__\Contracts\GreeterInterface;
use __NS__\Contracts\GreetingManagerInterface;
use __NS__\Exception\UnknownStyleException;
use Psr\Log\LoggerInterface;

/**
 * @internal
 */
final class GreetingManager implements GreetingManagerInterface
{
    /**
     * @param iterable<GreeterInterface> $greeters priority-ordered greeting strategies
     */
    public function __construct(
        private readonly iterable $greeters,
        private readonly string $defaultStyle,
        private readonly string $format,
        private readonly string $case,
        private readonly bool $trim,
        private readonly ?LoggerInterface $logger = null,
    ) {
    }

    public function greet(string $name, ?string $style = null): string
    {
        $explicit = null !== $style;
        $style ??= $this->defaultStyle;
        $name = $this->trim ? trim($name) : $name;

        $greeter = $this->greeterFor($style);

        if (null === $greeter) {
            if ($explicit) {
                throw UnknownStyleException::forStyle($style, $this->styles());
            }

            $this->logger?->debug(
                'No greeter registered for the default style "{style}"; using the configured format fallback.',
                ['style' => $style],
            );

            $text = str_replace('{name}', $name, $this->format);
        } else {
            $text = $greeter->greet($name);
        }

        return match ($this->case) {
            'upper' => mb_strtoupper($text),
            'lower' => mb_strtolower($text),
            default => $text,
        };
    }

    public function styles(): array
    {
        $styles = [];
        foreach ($this->greeters as $greeter) {
            $styles[$greeter->getStyle()] = true;
        }

        return array_keys($styles);
    }

    private function greeterFor(string $style): ?GreeterInterface
    {
        foreach ($this->greeters as $greeter) {
            if ($greeter->getStyle() === $style) {
                return $greeter;
            }
        }

        return null;
    }
}
