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

namespace __NS__\Exception;

/**
 * @api
 *
 * Base marker for every exception thrown by this bundle, so consumers can
 * catch all of them with a single catch block.
 */
interface ExceptionInterface extends \Throwable
{
}
