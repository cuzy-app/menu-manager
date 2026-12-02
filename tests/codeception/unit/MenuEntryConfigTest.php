<?php

/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app]([REDACTED:CUZY_SEO_SITE])
 */

namespace humhub\modules\menuManager\tests\codeception\unit;

use humhub\modules\menuManager\models\MenuEntryConfig;

class MenuEntryConfigTest extends MenuManagerTestCase
{
    public function testDefaultsAreVisibleToAll(): void
    {
        $config = new MenuEntryConfig(['id' => 'dashboard']);

        $this->assertSame(MenuEntryConfig::DISPLAY_STATE_ALL, $config->displayState);
        $this->assertNull($config->icon);
        $this->assertNull($config->label);
        $this->assertNull($config->sortOrder);
        $this->assertTrue($config->validate());
    }

    public function testDisplayAll(): void
    {
        $config = new MenuEntryConfig(['id' => 'dashboard', 'displayState' => MenuEntryConfig::DISPLAY_STATE_ALL]);

        $this->logout();
        $this->assertTrue($config->display(), 'guest');
        $this->becomeUser('User1');
        $this->assertTrue($config->display(), 'user');
    }

    public function testDisplayNone(): void
    {
        $config = new MenuEntryConfig(['id' => 'dashboard', 'displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);

        $this->logout();
        $this->assertFalse($config->display(), 'guest');
        $this->becomeUser('Admin');
        $this->assertFalse($config->display(), 'admin');
    }

    public function testDisplayNonGuest(): void
    {
        $config = new MenuEntryConfig(['id' => 'dashboard', 'displayState' => MenuEntryConfig::DISPLAY_STATE_NON_GUEST]);

        $this->logout();
        $this->assertFalse($config->display(), 'guest');
        $this->becomeUser('User1');
        $this->assertTrue($config->display(), 'regular user');
        $this->becomeUser('Admin');
        $this->assertTrue($config->display(), 'admin');
    }

    public function testDisplayAdmin(): void
    {
        $config = new MenuEntryConfig(['id' => 'dashboard', 'displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN]);

        $this->logout();
        $this->assertFalse($config->display(), 'guest');
        $this->becomeUser('User1');
        $this->assertFalse($config->display(), 'regular user');
        $this->becomeUser('Admin');
        $this->assertTrue($config->display(), 'admin');
    }

    public function testUnknownDisplayStateHidesTheEntry(): void
    {
        $config = new MenuEntryConfig(['id' => 'dashboard', 'displayState' => 'something-else']);

        $this->becomeUser('Admin');
        $this->assertFalse($config->display());
    }

    public function testConfigArrayIsAppliedOnInit(): void
    {
        $config = new MenuEntryConfig([
            'id' => 'people',
            'displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN,
            'icon' => 'users',
            'label' => 'Members',
            'sortOrder' => '120',
        ]);

        $this->assertSame('people', $config->id);
        $this->assertSame(MenuEntryConfig::DISPLAY_STATE_ADMIN, $config->displayState);
        $this->assertSame('users', $config->icon);
        $this->assertSame('Members', $config->label);
        $this->assertSame('120', $config->sortOrder);
    }

    public function testIdIsRequired(): void
    {
        $config = new MenuEntryConfig();
        $config->id = '';

        $this->assertFalse($config->validate());
        $this->assertArrayHasKey('id', $config->getErrors());
    }

    public function testSortOrderMustBeAnInteger(): void
    {
        $config = new MenuEntryConfig(['id' => 'people', 'sortOrder' => 'first']);
        $this->assertFalse($config->validate());
        $this->assertArrayHasKey('sortOrder', $config->getErrors());

        $config = new MenuEntryConfig(['id' => 'people', 'sortOrder' => '300']);
        $this->assertTrue($config->validate());
    }

    public function testDisplayStateLabelsCoverEveryState(): void
    {
        $labels = MenuEntryConfig::getDisplayStateLabels();

        $this->assertSame(
            [
                MenuEntryConfig::DISPLAY_STATE_ALL,
                MenuEntryConfig::DISPLAY_STATE_NON_GUEST,
                MenuEntryConfig::DISPLAY_STATE_ADMIN,
                MenuEntryConfig::DISPLAY_STATE_NONE,
            ],
            array_keys($labels),
        );
        $this->assertSame(count($labels), count(array_unique($labels)), 'labels are distinct');
    }
}
