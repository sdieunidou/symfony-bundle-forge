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

// Tiny console entry point used in CI (e.g. lint:container) against the test kernel.

use Symfony\Bundle\FrameworkBundle\Console\Application;

/** @var Application $application */
$application = require __DIR__.'/console-application.php';
$application->run();
