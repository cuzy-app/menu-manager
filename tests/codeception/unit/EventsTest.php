<?php

/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\menuManager\tests\codeception\unit;

use humhub\libs\WidgetCreateEvent;
use humhub\modules\menuManager\Events;
use humhub\modules\menuManager\models\MenuEntryConfig;
use humhub\modules\space\widgets\Chooser;
use humhub\widgets\menu\MenuLink;
use humhub\widgets\TopMenu;
use Yii;
use yii\base\Event;
use yii\helpers\Url;

class EventsTest extends MenuManagerTestCase
{
    private function entry(TopMenu $menu, string $id): ?MenuLink
    {
        /** @var MenuLink|null $entry */
        $entry = $menu->getEntryById($id);
        return $entry;
    }

    /**
     * @return string[] IDs of the menu entries
     */
    private function entryIds(TopMenu $menu): array
    {
        return array_map(static fn($entry) => $entry->getId(), $menu->getEntries());
    }

    // ---- Home entry (TopMenu::EVENT_INIT)

    public function testHomeEntryIsAddedByDefault(): void
    {
        $this->becomeUser('User1');
        $home = $this->entry($this->createTopMenu(), 'home');

        $this->assertNotNull($home);
        $this->assertSame(Yii::t('yii', 'Home'), $home->getLabel());
        $this->assertSame(Url::home(), $home->getUrl());
        $this->assertSame(50, $home->getSortOrder());
        $this->assertTrue($home->isVisible());
        $this->assertSame('home', $home->getIcon()->name ?? null);
    }

    public function testHomeEntryUsesTheConfiguredLabelIconAndSortOrder(): void
    {
        $this->configureEntry('topMenuHome', ['label' => 'Welcome', 'icon' => 'star', 'sortOrder' => '777']);

        $this->becomeUser('User1');
        $home = $this->entry($this->createTopMenu(), 'home');

        $this->assertSame('Welcome', $home->getLabel());
        $this->assertSame('star', $home->getIcon()->name ?? null);
        $this->assertSame(777, (int)$home->getSortOrder());
    }

    public function testHomeEntryHiddenWhenConfiguredWithNone(): void
    {
        $this->configureEntry('topMenuHome', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);

        $this->becomeUser('Admin');
        $this->assertNull($this->entry($this->createTopMenu(), 'home'));
    }

    public function testHomeEntryFollowsTheVisibilityOfTheUser(): void
    {
        $this->configureEntry('topMenuHome', ['displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN]);

        $this->becomeUser('User1');
        $this->assertNull($this->entry($this->createTopMenu(), 'home'), 'regular user');

        $this->becomeUser('Admin');
        $this->assertNotNull($this->entry($this->createTopMenu(), 'home'), 'admin');
    }

    // ---- Existing entries (TopMenu::EVENT_BEFORE_RUN)

    public function testEntriesAreUntouchedByDefault(): void
    {
        $this->becomeUser('User1');
        $menu = $this->createTopMenu();
        $ids = $this->entryIds($menu);
        $dashboard = $this->entry($menu, 'dashboard');
        $label = $dashboard->getLabel();
        $sortOrder = $dashboard->getSortOrder();

        $this->beforeRun($menu);

        $this->assertSame($ids, $this->entryIds($menu));
        $this->assertSame($label, $dashboard->getLabel());
        $this->assertSame($sortOrder, $dashboard->getSortOrder());
    }

    public function testEntryIsRemovedWhenConfiguredWithNone(): void
    {
        $this->configureEntry('topMenuPeople', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);

        $this->becomeUser('Admin');
        $menu = $this->createTopMenu();
        $this->assertNotNull($this->entry($menu, 'people'), 'present before the handler');

        $this->beforeRun($menu);

        $this->assertNull($this->entry($menu, 'people'));
        $this->assertNotNull($this->entry($menu, 'dashboard'), 'other entries stay');
    }

    public function testEntryVisibilityFollowsTheUser(): void
    {
        $this->configureEntry('topMenuPeople', ['displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN]);

        $this->becomeUser('User1');
        $menu = $this->createTopMenu();
        $this->beforeRun($menu);
        $this->assertNull($this->entry($menu, 'people'), 'regular user');

        $this->becomeUser('Admin');
        $menu = $this->createTopMenu();
        $this->beforeRun($menu);
        $this->assertNotNull($this->entry($menu, 'people'), 'admin');
    }

    public function testEntryLabelIconAndSortOrderAreOverridden(): void
    {
        $this->configureEntry('topMenuDashboard', ['label' => 'Start page', 'icon' => 'rocket', 'sortOrder' => '9000']);

        $this->becomeUser('User1');
        $menu = $this->createTopMenu();
        $this->beforeRun($menu);
        $entry = $this->entry($menu, 'dashboard');

        $this->assertSame('Start page', $entry->getLabel());
        $this->assertSame('rocket', $entry->getIcon()->name ?? null);
        $this->assertSame(9000, (int)$entry->getSortOrder());
    }

    /**
     * @dataProvider sortOrderProvider
     */
    public function testSortOrderIsOnlyAppliedBetween1And10000(string $sortOrder, bool $applied): void
    {
        $this->becomeUser('User1');
        $menu = $this->createTopMenu();
        $original = $this->entry($menu, 'people')->getSortOrder();

        // Not saved through the form (validation refuses non-integers): set on the configuration object
        $this->getConfiguration()->topMenuPeople = ['sortOrder' => $sortOrder];
        $this->beforeRun($menu);

        $this->assertSame($applied ? (int)$sortOrder : $original, (int)$this->entry($menu, 'people')->getSortOrder());
    }

    public static function sortOrderProvider(): array
    {
        return [
            'lowest' => ['1', true],
            'highest' => ['10000', true],
            'zero' => ['0', false],
            'negative' => ['-5', false],
            'too high' => ['10001', false],
            'not a number' => ['abc', false],
        ];
    }

    public function testNonMenuAttributesAreSkipped(): void
    {
        // The Home entry is handled when the menu is initialised, the space chooser is not a menu entry
        $this->configureEntry('topMenuHome', ['label' => 'Welcome']);
        $this->configureEntry('topMenuSpaceChooser', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);

        $this->becomeUser('User1');
        $menu = $this->createTopMenu();
        $this->beforeRun($menu);

        $this->assertSame('Welcome', $this->entry($menu, 'home')->getLabel());
        $this->assertNotNull($this->entry($menu, 'dashboard'));
    }

    public function testEntryOfAnotherModuleIsManagedByUrlWhenItHasNoId(): void
    {
        $calendar = Yii::$app->getModule('calendar');
        if (!$calendar?->isEnabled) {
            $this->markTestSkipped('The Calendar module is not enabled in the test database');
        }

        $this->configureEntry('topMenuCalendar', ['label' => 'Agenda', 'displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN]);

        $this->becomeUser('User1');
        $menu = $this->createTopMenu();
        $url = \humhub\modules\calendar\helpers\Url::toGlobalCalendar();
        if (!$menu->getEntryByUrl($url)) {
            $this->markTestSkipped('The Calendar module does not add its menu entry in this context');
        }
        $this->beforeRun($menu);
        $this->assertNull($menu->getEntryByUrl($url), 'hidden for a regular user');

        $this->becomeUser('Admin');
        $menu = $this->createTopMenu();
        $this->beforeRun($menu);
        $this->assertSame('Agenda', $menu->getEntryByUrl($url)?->getLabel());
    }

    public function testMissingEntryDoesNotBreakTheHandler(): void
    {
        // Entries of modules which are not enabled are not even listed: no error, no change
        $this->becomeUser('User1');
        $menu = $this->createTopMenu();

        Events::onTopMenuBeforeRun(new Event(['sender' => $menu]));
        Events::onTopMenuBeforeRun(new Event(['sender' => $menu]));

        $this->assertNotNull($this->entry($menu, 'dashboard'));
    }

    // ---- Space chooser

    public function testSpaceChooserIsNotRenderedWhenConfiguredWithNone(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);
        $this->becomeUser('User1');

        $this->assertFalse((new Chooser())->beforeRun());
    }

    public function testSpaceChooserIsRenderedByDefault(): void
    {
        $this->becomeUser('User1');

        $this->assertTrue((new Chooser())->beforeRun());
    }

    public function testSpaceChooserFollowsTheVisibilityOfTheUser(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN]);

        $this->becomeUser('User1');
        $this->assertFalse((new Chooser())->beforeRun(), 'regular user');
        $this->becomeUser('Admin');
        $this->assertTrue((new Chooser())->beforeRun(), 'admin');
    }

    public function testSpaceChooserGetsTheConfiguredLabelAndIcon(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['label' => 'My communities', 'icon' => 'rocket']);
        $config = ['class' => Chooser::class];

        Event::trigger(Chooser::class, Chooser::EVENT_CREATE, new WidgetCreateEvent($config));

        $this->assertSame('My communities', $config['label']);
        $this->assertSame('rocket', $config['icon']);
    }

    public function testSpaceChooserKeepsTheCoreDefaultsWithoutConfiguration(): void
    {
        $config = ['class' => Chooser::class];

        Event::trigger(Chooser::class, Chooser::EVENT_CREATE, new WidgetCreateEvent($config));

        $this->assertArrayNotHasKey('label', $config);
        $this->assertArrayNotHasKey('icon', $config);
    }

    public function testEnterpriseThemeSpaceChooserIsLeftAlone(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['label' => 'My communities']);
        $config = ['class' => \humhub\modules\enterpriseTheme\widgets\Chooser::class];

        Events::onSpaceChooserCreate(new WidgetCreateEvent($config));

        $this->assertArrayNotHasKey('label', $config);
    }
}
