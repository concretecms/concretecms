<?php

namespace Concrete\Core\Logging\Search\Field\Field;

use Concrete\Core\Form\Service\Widget\UserSelector;
use Concrete\Core\Logging\LogList;
use Concrete\Core\Permission\Checker;
use Concrete\Core\Search\Field\AbstractField;
use Concrete\Core\Search\ItemList\ItemList;
use Concrete\Core\Support\Facade\Application;

class UserField extends AbstractField
{
    protected $requestVariables = [
        'uID',
    ];

    public function getKey()
    {
        return 'user';
    }

    public function getDisplayName()
    {
        return t('User');
    }

    /**
     * @param LogList $list
     * @noinspection PhpDocSignatureInspection
     */
    public function filterList(ItemList $list)
    {
        $uID = $this->getData('uID');
        if (is_scalar($uID) && ctype_digit((string) $uID) && (int) $uID > 0) {
            $list->filterByUserID((int) $uID);
        }
    }

    public function renderSearchField()
    {
        $app = Application::getFacadeApplication();
        $uID = $this->getData('uID');
        $uID = is_scalar($uID) && ctype_digit((string) $uID) ? (int) $uID : 0;

        if (!(new Checker())->canAccessUserSearch()) {
            // Read-only fallback of the widget
            return $app->make(UserSelector::class)->selectUser('uID', $uID ?: false);
        }

        // Mounted by the search field selector (it handles data-vue after inserting the field).
        // The inline script printed by UserSelector::selectUser() isn't reliable there.
        $chooseText = h(t('Choose a User'));

        return <<<EOL
<div data-vue="cms">
    <concrete-user-input :user-id="{$uID}" choose-text="{$chooseText}" input-name="uID"></concrete-user-input>
</div>
EOL;
    }
}
