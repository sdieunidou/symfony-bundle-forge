Adding a greeting style
=======================

A *greeter* renders the greeting for one style. To add your own, implement
:class:`__NS__\\Contracts\\GreeterInterface` and annotate the class with the
``#[AsGreeter]`` attribute. The bundle autoconfigures it — you never write a
service definition or a tag:

.. code-block:: php

    use __NS__\Attribute\AsGreeter;
    use __NS__\Contracts\GreeterInterface;

    #[AsGreeter(style: 'pirate', priority: 10)]
    final class PirateGreeter implements GreeterInterface
    {
        public function getStyle(): string
        {
            return 'pirate';
        }

        public function greet(string $name): string
        {
            return "Ahoy, {$name}!";
        }
    }

The ``priority`` orders greeters when listing styles (higher first). The
``style`` must match the value returned by ``getStyle()``.

You can now request your style::

    $greetings->greet('Ada', 'pirate'); // "Ahoy, Ada!"

If you set ``default_style`` to a style that no greeter provides, the container
fails to compile with an actionable error message — the misconfiguration is
caught at build time, not in production.
