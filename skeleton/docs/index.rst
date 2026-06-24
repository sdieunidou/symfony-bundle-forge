========================================================================
__BUNDLE_TITLE__
========================================================================

__DESCRIPTION__

This bundle exposes a small, pluggable greeting service that you extend with your
own greeting styles through a single PHP 8 attribute.

.. toctree::
    :maxdepth: 1

    installation
    configuration
    extending
    commands
    testing

Quick start
-----------

Autowire the public contract and render a greeting::

    use __NS__\Contracts\GreetingManagerInterface;

    public function __construct(private readonly GreetingManagerInterface $greetings)
    {
    }

    // ...
    $this->greetings->greet('Ada');            // "Good day, Ada."
    $this->greetings->greet('Ada', 'casual');  // "Hey Ada!"

Compatibility
-------------

============== ======== =======================
Version        PHP      Symfony
============== ======== =======================
``1.x``        ``>=8.2``  ``6.4`` / ``7.4`` / ``8.x``
============== ======== =======================
