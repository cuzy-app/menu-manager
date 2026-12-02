<?php

/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app]([REDACTED:CUZY_SEO_SITE])
 */

namespace humhub\modules\menuManager\tests\codeception\unit;

use humhub\modules\menuManager\controllers\ConfigController;
use humhub\modules\menuManager\models\Configuration;
use humhub\modules\menuManager\models\MenuEntryConfig;
use Yii;
use yii\base\InlineAction;
use yii\web\HttpException;

/**
 * The module configuration page
 */
class ConfigControllerTest extends MenuManagerTestCase
{
    private ?string $requestMethod = null;

    protected function setUp(): void
    {
        parent::setUp();

        // The 2FA module (enabled in the test database) redirects admins to its check page otherwise
        Yii::$app->getModule('twofa')?->settings->set('enforcedGroups', '');

        $this->requestMethod = $_SERVER['REQUEST_METHOD'] ?? null;
        $_SERVER['REQUEST_METHOD'] = 'POST';
    }

    protected function tearDown(): void
    {
        if ($this->requestMethod === null) {
            unset($_SERVER['REQUEST_METHOD']);
        } else {
            $_SERVER['REQUEST_METHOD'] = $this->requestMethod;
        }
        Yii::$app->request->setBodyParams([]);

        parent::tearDown();
    }

    private function storedConfiguration(): Configuration
    {
        $configuration = new Configuration(['settingsManager' => $this->getConfiguration()->settingsManager]);
        $configuration->loadBySettings();
        return $configuration;
    }

    public function testResetClearsTheConfiguration(): void
    {
        $this->becomeUser('Admin');
        $this->configureEntry('topMenuDashboard', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE, 'label' => 'Start']);
        $this->assertNotSame([], $this->storedConfiguration()->topMenuDashboard);

        $response = $this->controller('reset')->actionReset();

        // htmlRedirect(): a script reloading the page (the top menu must be refreshed, no ajax)
        $this->assertIsString($response);
        $this->assertStringContainsString('window.location', $response);
        $this->assertStringContainsString('menu-manager', $response);
        $this->assertSame([], $this->storedConfiguration()->topMenuDashboard);
        $this->assertSame([], $this->getConfiguration()->topMenuDashboard);
    }

    public function testResetRefusesGetRequests(): void
    {
        $this->becomeUser('Admin');
        $this->configureEntry('topMenuDashboard', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);
        $_SERVER['REQUEST_METHOD'] = 'GET';

        try {
            $this->controller('reset')->actionReset();
            $this->fail('The reset must refuse GET requests');
        } catch (HttpException $e) {
            $this->assertSame(405, $e->statusCode);
        }

        $this->assertSame(
            MenuEntryConfig::DISPLAY_STATE_NONE,
            $this->storedConfiguration()->topMenuDashboard['displayState'],
            'nothing was reset',
        );
    }

    public function testIndexSavesThePostedConfiguration(): void
    {
        $this->becomeUser('Admin');
        Yii::$app->request->setBodyParams([
            $this->getConfiguration()->formName() => [
                'topMenuPeople' => ['displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN, 'label' => 'Members', 'sortOrder' => '300'],
            ],
        ]);

        $this->controller()->actionIndex();

        $stored = $this->storedConfiguration();
        $this->assertSame(
            ['displayState' => MenuEntryConfig::DISPLAY_STATE_ADMIN, 'label' => 'Members', 'sortOrder' => '300'],
            $stored->topMenuPeople,
        );
    }

    public function testIndexWithoutPostedDataDoesNotChangeTheConfiguration(): void
    {
        $this->becomeUser('Admin');
        $this->configureEntry('topMenuPeople', ['label' => 'Members']);
        Yii::$app->request->setBodyParams([]);

        $this->controller()->actionIndex();

        $this->assertSame(['label' => 'Members'], $this->storedConfiguration()->topMenuPeople);
    }

    public function testOnlyAdministratorsCanAccessTheConfiguration(): void
    {
        $this->becomeUser('User1');
        foreach (['index', 'reset'] as $actionId) {
            $controller = $this->controller($actionId);
            try {
                $controller->beforeAction($controller->action);
                $this->fail($actionId . ' must be forbidden to a regular user');
            } catch (HttpException $e) {
                $this->assertSame(403, $e->statusCode, $actionId);
            }
        }

        $this->becomeUser('Admin');
        $controller = $this->controller();
        $this->assertTrue($controller->beforeAction($controller->action));
    }

    private function controller(string $actionId = 'index'): ConfigController
    {
        $controller = new ConfigController('config', $this->getMenuManagerModule());
        $controller->enableCsrfValidation = false; // beforeAction() is called directly, without a CSRF token
        $controller->action = new InlineAction($actionId, $controller, 'action' . ucfirst($actionId));
        Yii::$app->controller = $controller;

        return $controller;
    }
}
