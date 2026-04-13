<?php

/**
 * @author Redouan Hajjari <redouanhajjari@gmail.com>
 */

declare(strict_types=1);

namespace WebSupportDesk\PostCodeApi\Block\Adminhtml\System\Config;

use Magento\Config\Block\System\Config\Form\Field;
use Magento\Framework\Data\Form\Element\AbstractElement;

class TestPdok extends Field
{
    protected $_template = 'WebSupportDesk_PostCodeApi::system/config/test_pdok.phtml';

    public function render(AbstractElement $element): string
    {
        $element = clone $element;
        $element->unsScope()->unsCanUseWebsiteValue()->unsCanUseDefaultValue();

        return parent::render($element);
    }

    protected function _getElementHtml(AbstractElement $element): string
    {
        $original = $element->getOriginalData();
        $this->addData(
            [
                'html_id' => $element->getHtmlId(),
                'button_label' => __($original['button_label'] ?? 'Test PDOK connection'),
                'ajax_url' => $this->getUrl(
                    'wsd_postcodeapi/pdok/test',
                    ['form_key' => $this->getFormKey()]
                ),
            ]
        );

        return $this->_toHtml();
    }
}
