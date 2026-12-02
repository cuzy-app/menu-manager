<?php

/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app]([REDACTED:CUZY_SEO_SITE])
 */

namespace humhub\modules\menuManager\tests\codeception\unit;

use humhub\modules\menuManager\models\MenuEntryConfig;
use humhub\modules\menuManager\widgets\SpaceChooser;
use ReflectionMethod;

class SpaceChooserTest extends MenuManagerTestCase
{
    private function noSpaceHtml(): string
    {
        $method = new ReflectionMethod(SpaceChooser::class, 'getNoSpaceHtml');
        return $method->invoke(new SpaceChooser());
    }

    public function testDefaultLabelAndIcon(): void
    {
        $html = $this->noSpaceHtml();

        $this->assertStringContainsString('class="no-space"', $html);
        $this->assertStringContainsString('My spaces', $html);
        $this->assertStringContainsString('fa-dot-circle-o', $html);
    }

    public function testConfiguredLabelAndIcon(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['label' => 'My communities', 'icon' => 'rocket']);

        $html = $this->noSpaceHtml();

        $this->assertStringContainsString('My communities', $html);
        $this->assertStringNotContainsString('My spaces', $html);
        $this->assertStringContainsString('fa-rocket', $html);
        $this->assertStringNotContainsString('fa-dot-circle-o', $html);
    }

    public function testLabelIsEscaped(): void
    {
        $this->configureEntry('topMenuSpaceChooser', ['label' => '<script>alert(1)</script> & co']);

        $html = $this->noSpaceHtml();

        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;alert(1)&lt;/script&gt; &amp; co', $html);
    }

    public function testDisplayStateDoesNotChangeTheMarkup(): void
    {
        // The visibility is handled by Events::onSpaceChooserBeforeRun(), not by the widget
        $this->configureEntry('topMenuSpaceChooser', ['displayState' => MenuEntryConfig::DISPLAY_STATE_NONE, 'label' => 'Hidden?']);

        $this->assertStringContainsString('Hidden?', $this->noSpaceHtml());
    }
}
