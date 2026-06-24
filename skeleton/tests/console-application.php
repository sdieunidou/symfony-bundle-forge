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

use __NS__\Tests\TestKernel;
use Symfony\Bundle\FrameworkBundle\Console\Application;

// Console application loader for phpstan/phpstan-symfony (container-aware analysis).
require dirname(__DIR__).'/vendor/autoload.php';

return new Application(new TestKernel('test', true));
