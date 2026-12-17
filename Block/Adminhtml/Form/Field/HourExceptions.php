<?php declare(strict_types=1);

/**
 * @author Siteation (https://siteation.dev/)
 * @copyright Copyright 2021 Siteation (https://siteation.dev/)
 * @license MIT
 */

namespace Siteation\StoreInfo\Block\Adminhtml\Form\Field;

use Magento\Config\Block\System\Config\Form\Field\FieldArray\AbstractFieldArray;

class HourExceptions extends AbstractFieldArray
{
    protected function _prepareToRender()
    {
        $this->addColumn('date', [
            'label' => __('Date'),
            'class' => 'required-entry',
            'placeholder' => '2026-12-25'
        ]);
        $this->addColumn('hours', [
            'label' => __('Hours'),
            'placeholder' => __('Closed')
        ]);
        $this->addColumn('label', [
            'label' => __('Label'),
            'placeholder' => __('Christmas')
        ]);

        $this->_addAfter = false;
        $this->_addButtonLabel = __('Add');
    }
}
