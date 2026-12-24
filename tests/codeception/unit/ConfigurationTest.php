<?php

/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\menuManager\tests\codeception\unit;

use humhub\modules\menuManager\models\Configuration;
use humhub\modules\menuManager\models\MenuEntryConfig;
use Yii;

class ConfigurationTest extends MenuManagerTestCase
{
    public function testMenuEntryConfigDefaults(): void
    {
        $entryConfig = $this->getConfiguration()->getMenuEntryConfig('topMenuPeople');

        $this->assertSame('people', $entryConfig->id, 'the menu link ID comes from the attribute');
        $this->assertSame(MenuEntryConfig::DISPLAY_STATE_ALL, $entryConfig->displayState);
        $this->assertTrue($entryConfig->display());
    }

    public function testMenuEntryConfigUsesTheStoredValues(): void
    {
        $configuration = $this->getConfiguration();
        $configuration->topMenuPeople = ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE, 'label' => 'Members', 'sortOrder' => '250'];

        $entryConfig = $configuration->getMenuEntryConfig('topMenuPeople');

        $this->assertSame('people', $entryConfig->id);
        $this->assertSame(MenuEntryConfig::DISPLAY_STATE_NONE, $entryConfig->displayState);
        $this->assertSame('Members', $entryConfig->label);
        $this->assertSame('250', $entryConfig->sortOrder);
    }

    public function testEveryAttributeHasAMenuLinkId(): void
    {
        foreach (Configuration::ATTRIBUTE_MENU_LINK_ID as $attribute => $menuLinkId) {
            $this->assertTrue(property_exists(Configuration::class, $attribute), $attribute);
            $this->assertSame($menuLinkId, $this->getConfiguration()->getMenuEntryConfig($attribute)->id);
        }
        foreach (array_keys(Configuration::ATTRIBUTE_MODULE_IDS) as $attribute) {
            $this->assertArrayHasKey($attribute, Configuration::ATTRIBUTE_MENU_LINK_ID);
        }
    }

    public function testSaveAndLoadBySettings(): void
    {
        $configuration = $this->getConfiguration();
        $configuration->load([$configuration->formName() => [
            'topMenuDashboard' => ['displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN, 'icon' => 'rocket', 'label' => 'Start', 'sortOrder' => '5'],
            'topMenuPeople' => ['displayState' => MenuEntryConfig::DISPLAY_STATE_NON_GUEST],
        ]]);
        $this->assertTrue($configuration->save());

        // A new object reading the settings, as on the next request
        $reloaded = new Configuration(['settingsManager' => $configuration->settingsManager]);
        $reloaded->loadBySettings();

        $this->assertSame(
            ['displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN, 'icon' => 'rocket', 'label' => 'Start', 'sortOrder' => '5'],
            $reloaded->topMenuDashboard,
        );
        $this->assertSame(['displayState' => MenuEntryConfig::DISPLAY_STATE_NON_GUEST], $reloaded->topMenuPeople);
        $this->assertSame([], $reloaded->topMenuSpaces, 'untouched entries stay at the default');
    }

    public function testResetClearsTheStoredSettings(): void
    {
        $this->configureEntry('topMenuDashboard', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);

        $this->assertTrue($this->getConfiguration()->reset());

        $reloaded = new Configuration(['settingsManager' => $this->getConfiguration()->settingsManager]);
        $reloaded->loadBySettings();
        $this->assertSame([], $reloaded->topMenuDashboard);
        $this->assertTrue($reloaded->getMenuEntryConfig('topMenuDashboard')->display());
    }

    public function testAvailableAttributesIncludeTheCoreEntries(): void
    {
        $available = $this->getConfiguration()->availableTopMenuAttributes;

        foreach (['topMenuHome', 'topMenuDashboard', 'topMenuPeople', 'topMenuSpaces'] as $attribute) {
            $this->assertContains($attribute, $available);
        }
    }

    public function testAvailableAttributesOnlyListEnabledModules(): void
    {
        $available = $this->getConfiguration()->availableTopMenuAttributes;

        foreach (Configuration::ATTRIBUTE_MODULE_IDS as $attribute => $moduleId) {
            $enabled = (bool)Yii::$app->getModule($moduleId)?->isEnabled;
            $this->assertSame($enabled, in_array($attribute, $available, true), $attribute . ' / ' . $moduleId);
        }
    }

    public function testSpaceChooserIsHiddenWhenClassifiedSpaceRemovesTheSpaceBrowser(): void
    {
        $csModule = $this->getClassifiedSpaceModule();
        if (!$csModule) {
            $this->markTestSkipped('The Classified Space module is not enabled in the test database');
        }

        $this->setClassifiedSpaceOption('removeDefaultSpaceBrowser', true);
        $this->assertNotContains('topMenuSpaceChooser', $this->getConfiguration()->availableTopMenuAttributes);

        $this->setClassifiedSpaceOption('removeDefaultSpaceBrowser', false);
        $this->assertContains('topMenuSpaceChooser', $this->getConfiguration()->availableTopMenuAttributes);
    }

    public function testAttributeLabelsOnlyForAvailableAttributes(): void
    {
        $configuration = $this->getConfiguration();
        $labels = $configuration->attributeLabels();

        // Entries whose top menu item cannot be found are skipped
        foreach (array_keys($labels) as $attribute) {
            $this->assertContains($attribute, $configuration->availableTopMenuAttributes);
        }
        $this->assertArrayHasKey('topMenuHome', $labels, 'the Home label does not depend on the menu');
        $this->assertSame(Yii::t('yii', 'Home'), $labels['topMenuHome']);
        $this->assertArrayHasKey('topMenuDashboard', $labels);
    }

    public function testAttributeLabelOfAModuleEntryNamesTheModule(): void
    {
        $labels = $this->getConfiguration()->attributeLabels();

        $found = false;
        foreach (array_keys(Configuration::ATTRIBUTE_MODULE_IDS) as $attribute) {
            if (!isset($labels[$attribute])) {
                continue;
            }
            $found = true;
            $moduleId = Configuration::ATTRIBUTE_MODULE_IDS[$attribute];
            $this->assertStringContainsString(Yii::$app->getModule($moduleId)->getName(), $labels[$attribute]);
        }
        if (!$found) {
            $this->markTestSkipped('None of the modules with a menu entry is enabled in the test database');
        }
    }

    public function testSpaceChooserHasALabelEvenWithoutAMenuEntry(): void
    {
        $this->setClassifiedSpaceOption('removeDefaultSpaceBrowser', false);

        $labels = $this->getConfiguration()->attributeLabels();

        $this->assertSame(Yii::t('SpaceModule.chooser', 'My spaces'), $labels['topMenuSpaceChooser']);
    }
}
