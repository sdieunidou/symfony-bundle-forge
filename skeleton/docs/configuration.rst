Configuration Reference
=======================

The bundle boots with sensible defaults, so configuration is optional. Dump the
full, always-up-to-date reference with:

.. code-block:: terminal

    $ php bin/console config:dump-reference __ALIAS__

Options
-------

.. configuration-block::

    .. code-block:: yaml

        # config/packages/__ALIAS__.yaml
        __ALIAS__:
            # Greeter style used when greet() is called without an explicit style.
            default_style: formal

            # Fallback template; "{name}" is replaced with the greeted name.
            format: 'Hello, {name}!'

            # Letter case applied to the rendered greeting: none, upper or lower.
            case: none

            # Whether surrounding whitespace is trimmed from the greeted name.
            trim: true

    .. code-block:: php

        // config/packages/__ALIAS__.php
        use Symfony\Config\__CONFIG_CLASS__;

        return static function (__CONFIG_CLASS__ $config): void {
            $config->defaultStyle('formal');
            $config->format('Hello, {name}!');
            $config->case('none');
            $config->trim(true);
        };

============== ========== ==================== ====================================
Option         Type       Default              Description
============== ========== ==================== ====================================
default_style  string     ``formal``           Style used when none is requested.
format         string     ``Hello, {name}!``   Fallback template (needs ``{name}``).
case           enum       ``none``              ``none`` / ``upper`` / ``lower``.
trim           bool       ``true``              Trim whitespace from the name.
============== ========== ==================== ====================================

.. versionadded:: 1.0

    The ``__ALIAS__`` configuration was introduced in the first stable release.
