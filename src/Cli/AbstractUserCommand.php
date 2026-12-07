<?php

declare(strict_types=1);

namespace IsolatedSites\Cli;

use OSC\Extension\Command;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use Omeka\Api\Representation\UserRepresentation;

/**
 * Shared helpers of the isolated-sites:* commands of omeka-s-cli.
 *
 * The classes in this namespace are loaded only by omeka-s-cli (PHP >= 8.1), which provides the
 * OSC\Extension interfaces (omeka-s-contrib/omeka-s-cli-extension); the module never loads them in the
 * web interface.
 */
abstract class AbstractUserCommand implements Command
{
    protected static function userArgument(Definition $definition): Definition
    {
        return $definition->argument('<user>', 'User ID or email');
    }

    /**
     * The user given as a numeric ID or an email.
     *
     * @throws \Omeka\Api\Exception\NotFoundException When there is no such user.
     */
    protected function user(Context $context, string $user): UserRepresentation
    {
        $id = preg_match('/^[1-9]\d*$/', $user) ? (int) $user : ['email' => $user];
        return $context->omeka()->getApi()->read('users', $id)->getContent();
    }
}
