<?php

declare(strict_types=1);

namespace IsolatedSitesTest\Cli;

use IsolatedSites\Cli\GrantedCommand;
use IsolatedSites\Cli\UserSettingsCommand;
use IsolatedSites\Service\GrantedSites;
use IsolatedSitesTest\Support\CliHarness;
use Omeka\Api\Exception\NotFoundException;
use Omeka\Api\Manager;
use Omeka\Api\Representation\SitePermissionRepresentation;
use Omeka\Api\Representation\SiteRepresentation;
use Omeka\Api\Representation\UserRepresentation;
use Omeka\Api\Response;
use Omeka\Settings\UserSettings;
use OSC\Extension\Command;
use OSC\Extension\OutputFormat;
use PHPUnit\Framework\TestCase;

/**
 * The OSC\Extension interfaces use an enum (PHP 8.1); omeka-s-cli itself requires PHP 8.1.
 *
 * @requires PHP 8.1
 */
class UserCommandsTest extends TestCase
{
    /** @var array<string, bool> Stored settings of user 7. */
    private $stored = [];

    /** @var array<int, SiteRepresentation> */
    private $sites = [];

    /** @var int[] */
    private $granted = [];

    private function cli(): CliHarness
    {
        $user = $this->createMock(UserRepresentation::class);
        $user->method('id')->willReturn(7);
        $user->method('email')->willReturn('editor@example.com');
        $other = $this->createMock(UserRepresentation::class);
        $other->method('id')->willReturn(8);

        $api = $this->createMock(Manager::class);
        $api->method('read')->willReturnCallback(function ($resource, $id) use ($user) {
            if ($resource === 'users' && ($id === 7 || $id === ['email' => 'editor@example.com'])) {
                return new Response($user);
            }
            if ($resource === 'sites' && isset($this->sites[$id])) {
                return new Response($this->sites[$id]);
            }
            throw new NotFoundException("{$resource} not found");
        });

        $settings = $this->createMock(UserSettings::class);
        $settings->method('get')->willReturnCallback(function ($id, $default, $targetId) {
            $this->assertSame(7, $targetId);
            return $this->stored[$id] ?? $default;
        });
        $settings->method('set')->willReturnCallback(function ($id, $value, $targetId) {
            $this->assertSame(7, $targetId);
            $this->stored[$id] = $value;
        });

        $grantedSites = $this->createMock(GrantedSites::class);
        $grantedSites->method('forUser')->willReturnCallback(function (int $userId) {
            $this->assertSame(7, $userId);
            return $this->granted;
        });

        return new CliHarness([
            'Omeka\ApiManager' => $api,
            'Omeka\Settings\User' => $settings,
            GrantedSites::class => $grantedSites,
        ]);
    }

    private function addSite(int $id, string $slug, string $title, array $roles): void
    {
        $permissions = [];
        foreach ($roles as $userId => $role) {
            $user = $this->createMock(UserRepresentation::class);
            $user->method('id')->willReturn($userId);
            $permission = $this->createMock(SitePermissionRepresentation::class);
            $permission->method('user')->willReturn($user);
            $permission->method('role')->willReturn($role);
            $permissions[] = $permission;
        }
        $site = $this->createMock(SiteRepresentation::class);
        $site->method('slug')->willReturn($slug);
        $site->method('title')->willReturn($title);
        $site->method('sitePermissions')->willReturn($permissions);
        $this->sites[$id] = $site;
    }

    public function testUserSettingsReadsByEmail(): void
    {
        $this->stored = ['limit_to_granted_sites' => true];
        $cli = $this->cli();
        $this->assertSame(0, $cli->run(new UserSettingsCommand(), ['user' => 'editor@example.com'], OutputFormat::Json));
        $this->assertSame([
            'user_id' => 7,
            'email' => 'editor@example.com',
            'limit_to_granted_sites' => true,
            'limit_to_own_assets' => false,
        ], json_decode($cli->stdout, true));
        $this->assertSame([], $cli->messages);
    }

    public function testUserSettingsWritesById(): void
    {
        $cli = $this->cli();
        $this->assertSame(0, $cli->run(
            new UserSettingsCommand(),
            ['user' => '7', 'limitToGrantedSites' => '1', 'limitToOwnAssets' => '0']
        ));
        $this->assertSame(['limit_to_granted_sites' => true, 'limit_to_own_assets' => false], $this->stored);
        $this->assertSame([
            ['Setting' => 'limit_to_granted_sites', 'Value' => '1'],
            ['Setting' => 'limit_to_own_assets', 'Value' => '0'],
        ], json_decode($cli->stdout, true));
        $this->assertSame([['success', 'Updated the settings of editor@example.com.']], $cli->messages);
    }

    public function testUserSettingsWritesOnlyTheGivenOption(): void
    {
        $this->stored = ['limit_to_granted_sites' => true];
        $cli = $this->cli();
        $cli->run(new UserSettingsCommand(), ['user' => '7', 'limitToOwnAssets' => '1']);
        $this->assertSame(['limit_to_granted_sites' => true, 'limit_to_own_assets' => true], $this->stored);
    }

    public function testUserSettingsRefusesAnInvalidValueBeforeWritingAny(): void
    {
        $cli = $this->cli();
        try {
            $cli->run(new UserSettingsCommand(), ['user' => '7', 'limitToGrantedSites' => '1',
                'limitToOwnAssets' => 'yes']);
            $this->fail('Expected InvalidArgumentException');
        } catch (\InvalidArgumentException $e) {
            $this->assertSame("--limit-to-own-assets must be 0 or 1, got: 'yes'.", $e->getMessage());
        }
        $this->assertSame([], $this->stored);
    }

    public function testUnknownUserThrows(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("User 'nobody@example.com' was not found.");
        $this->cli()->run(new UserSettingsCommand(), ['user' => 'nobody@example.com']);
    }

    public function testGrantedListsSitesWithTheUserRole(): void
    {
        $this->addSite(2, 'site-b', 'Site B', [8 => 'viewer', 7 => 'editor']);
        $this->addSite(1, 'site-a', 'Site A', [7 => 'admin']);
        $this->granted = [2, 1];
        $cli = $this->cli();
        $this->assertSame(0, $cli->run(new GrantedCommand(), ['user' => 'editor@example.com']));
        $this->assertSame([
            ['id' => 1, 'slug' => 'site-a', 'title' => 'Site A', 'role' => 'admin'],
            ['id' => 2, 'slug' => 'site-b', 'title' => 'Site B', 'role' => 'editor'],
        ], json_decode($cli->stdout, true));
        $this->assertSame([], $cli->messages);
    }

    public function testGrantedPrintsAnEmptyList(): void
    {
        $cli = $this->cli();
        $this->assertSame(0, $cli->run(new GrantedCommand(), ['user' => '7'], OutputFormat::Json));
        $this->assertSame([], json_decode($cli->stdout, true));
        $this->assertSame([['warning', 'editor@example.com has no granted sites.']], $cli->messages);
    }

    public function testCommandsAreDeclared(): void
    {
        $config = require dirname(__DIR__, 3) . '/config/module.config.php';
        $cli = $config['omeka_s_cli'];
        $this->assertSame('^0.2', $cli['api']);

        $names = [];
        foreach ($cli['commands'] as $class) {
            $this->assertTrue(is_subclass_of($class, Command::class), $class);
            $harness = new CliHarness();
            (new $class())->configure($harness);
            $names[] = $harness->definition['name'];
        }
        $this->assertSame(['isolated-sites:user-settings', 'isolated-sites:granted'], $names);
    }
}
