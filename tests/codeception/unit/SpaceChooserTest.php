<?php

/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

namespace humhub\modules\menuManager\tests\codeception\unit;

use humhub\modules\menuManager\models\MenuEntryConfig;
use humhub\modules\space\widgets\Chooser;
use Yii;

/**
 * The space menu's button outside a space shows the configured label and icon
 */
class SpaceChooserTest extends MenuManagerTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->becomeUser('User1');
    }

    public function testDefaultLabelAndIcon(): void
    {
        $html = Chooser::widget();

        $this->assertStringContainsString('no-space-label="' . Yii::t('SpaceModule.chooser', 'My Spaces') . '"', $html);
        $this->assertStringContainsString('ti-circle-dot', $html);
    }

    public function testConfiguredLabelAndIcon(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['label' => 'My communities', 'icon' => 'rocket']);

        $html = Chooser::widget();

        $this->assertStringContainsString('My communities', $html);
        $this->assertStringNotContainsString('My spaces', $html);
        $this->assertStringContainsString('ti-rocket', $html);
        $this->assertStringNotContainsString('ti-circle-dot', $html);
    }

    public function testLabelIsEscaped(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['label' => '<script>alert(1)</script> & co']);

        $html = Chooser::widget();

        $this->assertStringNotContainsString('<script>alert(1)', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; &amp; co', $html);
    }

    public function testNotRenderedWhenHidden(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE]);

        $this->assertSame('', Chooser::widget());
    }
}
