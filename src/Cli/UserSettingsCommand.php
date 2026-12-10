<?php

declare(strict_types=1);

namespace IsolatedSites\Cli;

use OSC\Extension\Context;
use OSC\Extension\Definition;
use OSC\Extension\Input;
use OSC\Extension\OutputFormat;

final class UserSettingsCommand extends AbstractUserCommand
{
    /** Input name => user setting. */
    private const SETTINGS = [
        'limitToGrantedSites' => 'limit_to_granted_sites',
        'limitToOwnAssets' => 'limit_to_own_assets',
    ];

    public function configure(Definition $definition): void
    {
        self::userArgument($definition
            ->name('isolated-sites:user-settings')
            ->description('Show or change the isolation settings of a user'))
            ->option('--limit-to-granted-sites <0|1>', 'Limit the admin lists to the granted sites')
            ->option('--limit-to-own-assets <0|1>', 'Limit the assets to the owned ones')
            ->usage('isolated-sites:user-settings editor@example.com --limit-to-granted-sites 1')
            ->outputFormats(OutputFormat::Table, OutputFormat::Json);
    }

    public function execute(Input $input, Context $context): int
    {
        // Validate every value before writing any: each set() is stored at once.
        $changes = [];
        foreach (self::SETTINGS as $name => $setting) {
            $value = $input->value($name);
            if ($value === null) {
                continue;
            }
            if ($value !== '0' && $value !== '1') {
                throw new \InvalidArgumentException(sprintf(
                    "--%s must be 0 or 1, got: '%s'.",
                    str_replace('_', '-', $setting),
                    $value
                ));
            }
            $changes[$setting] = $value === '1';
        }

        $user = $this->user($context, $input->value('user'));
        $userId = (int) $user->id();
        $settings = $context->omeka()->getServiceManager()->get('Omeka\Settings\User');
        foreach ($changes as $setting => $value) {
            $settings->set($setting, $value, $userId);
        }
        if ($changes) {
            $context->reporter()->success("Updated the settings of {$user->email()}.");
        }

        $values = [];
        foreach (self::SETTINGS as $setting) {
            $values[$setting] = (bool) $settings->get($setting, false, $userId);
        }

        $output = $context->output();
        if ($output->format(OutputFormat::Table) === OutputFormat::Json) {
            $output->formatted(['user_id' => $userId, 'email' => $user->email()] + $values);
            return 0;
        }
        $rows = [];
        foreach ($values as $setting => $value) {
            $rows[] = ['Setting' => $setting, 'Value' => $value ? '1' : '0'];
        }
        $output->formatted($rows, OutputFormat::Table);
        return 0;
    }
}
