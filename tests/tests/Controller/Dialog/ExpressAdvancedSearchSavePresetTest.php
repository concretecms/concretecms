<?php

declare(strict_types=1);

namespace Concrete\Tests\Controller\Dialog;

use Concrete\Controller\Dialog\Express\AdvancedSearch;
use Concrete\Core\Express\ObjectManager;
use Concrete\Core\Http\Request;
use Concrete\Tests\TestCase;

class ExpressAdvancedSearchSavePresetTest extends TestCase
{
    public function testSavePresetIsDeniedWithoutWritePermission()
    {
        $objectManager = $this->getMockBuilder(ObjectManager::class)
            ->disableOriginalConstructor()
            ->getMock();

        $controller = new class($objectManager) extends AdvancedSearch {
            public $providerRequested = false;

            protected function canAccess()
            {
                // Simulates a visitor (e.g. Guest) that may view entries of the entity.
                return true;
            }

            protected function canSavePreset()
            {
                // ...but does not hold edit_express_entries.
                return false;
            }

            protected function validateAction()
            {
                // Simulates a valid CSRF token read from the dialog.
                return true;
            }

            public function getSearchProvider()
            {
                $this->providerRequested = true;
                throw new \LogicException('The search provider must not be reached when saving is denied.');
            }
        };

        $controller->setRequest(Request::create(
            '/ccm/system/dialogs/express/advanced_search/save_preset?exEntityID=1',
            'POST',
            ['presetName' => 'marker', 'fSearchItemsPerPage' => '10']
        ));

        try {
            $controller->savePreset();
            $this->fail('savePreset() should have been denied.');
        } catch (\LogicException $e) {
            $this->fail($e->getMessage());
        } catch (\Exception $e) {
            $this->assertSame(t('An error occurred while saving the search preset.'), $e->getMessage());
        }

        $this->assertFalse($controller->providerRequested);
    }
}