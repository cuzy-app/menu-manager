<?php
/**
 * Menu Manager
 * @link https://github.com/cuzy-app/menu-manager
 * @license https://github.com/cuzy-app/menu-manager/blob/master/docs/LICENCE.md
 * @author [Marc FARRE](https://marc.fun) for [CUZY.app](https://www.cuzy.app)
 */

use humhub\components\View;
use humhub\helpers\Html;
use humhub\modules\menuManager\models\Configuration;
use humhub\modules\menuManager\Module;
use humhub\widgets\bootstrap\Button;
use humhub\widgets\ContentCard;
use humhub\widgets\form\ActiveForm;


/**
 * @var $this View
 * @var $model Configuration
 */

/** @var Module $module */
$module = Yii::$app->getModule('menu-manager');
?>

<?php ContentCard::begin([
    'title' => $module->getName(),
    'description' => Html::encode($module->getDescription()),
]) ?>
    <div class="alert alert-info cuzy-free-module-info" role="alert">
        This module was created and is maintained by
        <a href="https://www.cuzy.app/"
           target="_blank">CUZY.app (view other modules)</a>.
        <br>
        It's free, but it's the result of a lot of design and maintenance work over time.
        <br>
        If it's useful to you, please consider
        <a href="https://www.cuzy.app/checkout/donate/"
           target="_blank">making a donation</a>
        or
        <a href="https://github.com/cuzy-app/menu-manager"
           target="_blank">participating in the code</a>.
        Thanks!
    </div>

    <?php $form = ActiveForm::begin(['acknowledge' => true]); ?>

    <?php foreach ($model->availableTopMenuAttributes as $attribute): ?>
        <?= $this->render('_menu-entry-fields', [
            'form' => $form,
            'model' => $model,
            'attribute' => $attribute,
        ]) ?>
    <?php endforeach; ?>

    <div class="d-flex justify-content-between align-items-center">
        <?= Button::save()->submit() ?>
        <?= Button::danger(Yii::t('MenuManagerModule.config', 'Reset all settings'))
            ->link(['reset'])
            ->confirm()
            ->options(['data-method' => 'POST'])
            ->sm() ?>
    </div>
    <?php ActiveForm::end(); ?>
<?php ContentCard::end() ?>
