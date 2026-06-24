Installation
============

Install the bundle with Composer:

.. code-block:: terminal

    $ composer require __PACKAGE__

If your application uses `Symfony Flex`_, the bundle is registered automatically.
Otherwise, enable it manually in ``config/bundles.php``:

.. code-block:: php

    // config/bundles.php
    return [
        // ...
        __NS__\__BUNDLE_CLASS__::class => ['all' => true],
    ];

That is all: the bundle works with zero configuration. See
:doc:`configuration` to customise it.

.. _`Symfony Flex`: https://symfony.com/doc/current/setup/flex.html
