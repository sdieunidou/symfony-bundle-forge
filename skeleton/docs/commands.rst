Console commands
================

``__ALIAS__:diagnose``
----------------------

Lists every registered greeting style (built-in and your own ``#[AsGreeter]``
services) and renders a sample greeting for each, so you can verify the bundle is
wired as expected:

.. code-block:: terminal

    $ php bin/console __ALIAS__:diagnose Ada

The command is only available when ``symfony/console`` is installed, so the
bundle stays usable in console-less (API-only) applications.
