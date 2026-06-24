Testing
=======

The bundle ships a programmable ``TestKernel`` (``MicroKernelTrait``) that boots
the bundle for integration tests. The test suite is split into two PHPUnit
testsuites:

* ``unit`` — pure logic, no container (``tests/Unit``);
* ``functional`` — container compilation and kernel boot (``tests/DependencyInjection``
  and ``tests/Functional``).

Deprecations are treated as errors (``failOnDeprecation="true"``), so the suite
fails if the bundle triggers any deprecation against the supported Symfony
versions.

Run everything with:

.. code-block:: terminal

    $ composer test
    $ composer phpstan
    $ composer cs

Testing your own greeters
-------------------------

Boot the kernel with your bundle registered and assert on the public
``GreetingManagerInterface`` service::

    use __NS__\Contracts\GreetingManagerInterface;
    use __NS__\Tests\TestKernel;

    $kernel = new TestKernel('test', true, ['default_style' => 'pirate']);
    $kernel->boot();

    $greetings = $kernel->getContainer()->get(GreetingManagerInterface::class);
    self::assertSame('Ahoy, Ada!', $greetings->greet('Ada', 'pirate'));
