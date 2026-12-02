<?php

/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app]([REDACTED:CUZY_SEO_SITE])
 */

namespace humhub\modules\menuManager\tests\codeception\unit;

use humhub\modules\classifiedSpace\Module as ClassifiedSpaceModule;
use humhub\modules\menuManager\models\Configuration;
use humhub\modules\menuManager\Module;
use humhub\widgets\TopMenu;
use tests\codeception\_support\HumHubDbTestCase;
use Yii;
use yii\web\Controller;

/**
 * Base class of the module tests: starts from an empty configuration (the defaults)
 */
abstract class MenuManagerTestCase extends HumHubDbTestCase
{
    /**
     * @var array<string, bool> Classified Space options changed for the test, to restore
     */
    private array $classifiedSpaceOptions = [];

    protected function setUp(): void
    {
        parent::setUp();

        // Url::current() (used by the Home entry) needs a controller and a request
        Yii::$app->controller = new Controller('test', Yii::$app);
        Yii::$app->request->setUrl('/index-test.php?r=test');

        // The configuration object lives on the module instance, which outlives a test,
        // and the settings are rolled back after each test: start from the defaults
        $this->getMenuManagerModule()->getConfiguration()->reset();

        // The Classified Space module (enabled in the test database) removes the default "My spaces" and
        // "Spaces" entries by default, which would mask what this module does
        $this->setClassifiedSpaceOption('removeDefaultSpaceBrowser', false);
        $this->setClassifiedSpaceOption('removeDefaultSpaceDirectory', false);
    }

    protected function tearDown(): void
    {
        $csModule = $this->getClassifiedSpaceModule();
        foreach ($this->classifiedSpaceOptions as $option => $value) {
            $csModule->configuration->$option = $value;
        }
        $this->classifiedSpaceOptions = [];

        parent::tearDown();
    }

    protected function getClassifiedSpaceModule(): ?ClassifiedSpaceModule
    {
        /** @var ClassifiedSpaceModule|null $module */
        $module = Yii::$app->getModule('classified-space');
        return $module?->isEnabled ? $module : null;
    }

    /**
     * Sets an option of the Classified Space module (a no-op if it is not enabled), restored after the test
     */
    protected function setClassifiedSpaceOption(string $option, bool $value): void
    {
        $csModule = $this->getClassifiedSpaceModule();
        if (!$csModule) {
            return;
        }
        $this->classifiedSpaceOptions[$option] ??= (bool)$csModule->configuration->$option;
        $csModule->configuration->$option = $value;
    }

    protected function getMenuManagerModule(): Module
    {
        /** @var Module $module */
        $module = Yii::$app->getModule('menu-manager');
        return $module;
    }

    protected function getConfiguration(): Configuration
    {
        return $this->getMenuManagerModule()->getConfiguration();
    }

    /**
     * Stores the settings of one menu entry, as the configuration form does
     */
    protected function configureEntry(string $attribute, array $config): void
    {
        $configuration = $this->getConfiguration();
        $configuration->$attribute = $config;
        $this->assertTrue($configuration->save());
    }

    /**
     * A new top menu: the TopMenu::EVENT_INIT handlers have run (Home entry added by the module)
     */
    protected function createTopMenu(): TopMenu
    {
        return new TopMenu();
    }

    /**
     * Runs the TopMenu::EVENT_BEFORE_RUN handlers, like a render does
     */
    protected function beforeRun(TopMenu $menu): void
    {
        $this->assertTrue($menu->beforeRun());
    }
}
