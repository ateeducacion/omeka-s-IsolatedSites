<?php

declare(strict_types=1);

namespace IsolatedSites\Cli;

use IsolatedSites\Service\GrantedSites;
use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

final class GrantedCommand extends AbstractUserCommand
{
    public function configure(Definition $definition): void
    {
        self::userArgument($definition
            ->name('isolated-sites:granted')
            ->description('List the sites a user holds a permission for, with the role'))
            ->outputFormats(OutputFormat::Table, OutputFormat::Json, OutputFormat::Csv);
    }

    public function execute(Input $input, Context $context): int
    {
        $user = $this->user($context, $input->value('user'));
        $userId = (int) $user->id();
        $siteIds = $context->omeka()->getServiceManager()->get(GrantedSites::class)->forUser($userId);
        sort($siteIds);

        $api = $context->omeka()->getApi();
        $rows = [];
        foreach ($siteIds as $siteId) {
            $site = $api->read('sites', $siteId)->getContent();
            $role = '';
            foreach ($site->sitePermissions() as $permission) {
                if ((int) $permission->user()->id() === $userId) {
                    $role = $permission->role();
                    break;
                }
            }
            $rows[] = ['id' => $siteId, 'slug' => $site->slug(), 'title' => $site->title(), 'role' => $role];
        }
        if (!$rows) {
            $context->reporter()->warning("{$user->email()} has no granted sites.");
        }
        $context->output()->formatted($rows, OutputFormat::Table);
        return 0;
    }
}
