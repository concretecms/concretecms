<?php

namespace Concrete\Tests\Controller\SinglePage\Dashboard;

use Concrete\Core\Attribute\Key\Category;
use Concrete\Core\Entity\Express\Entity;
use Concrete\Core\Error\UserMessageException;
use Concrete\Core\Http\Request;
use Concrete\Core\Support\Facade\Application as ApplicationFacade;
use Concrete\Core\Validation\CSRF\Token;
use Concrete\TestHelpers\Page\DashboardPageTestCase;
use Doctrine\ORM\EntityManagerInterface;
use Express;

/**
 * save_control() and add_control() answer XHRs and end in exit() on success, so they have no view to
 * fall back on. Returning without a response hands control to the forms single page template, which
 * builds an Express\Menu from an entity it was never given and dies with a TypeError.
 *
 * @covers \Concrete\Controller\SinglePage\Dashboard\System\Express\Entities\Forms
 */
class ExpressFormsTest extends DashboardPageTestCase
{
    protected static $pageUrl = '/dashboard/system/express/entities/forms';

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        \Concrete\Core\Tree\Node\NodeType::add('category');
        \Concrete\Core\Tree\Node\NodeType::add('express_entry_category');
        \Concrete\Core\Tree\TreeType::add('express_entry_results');
        \Concrete\Core\Tree\Node\NodeType::add('express_entry_results');
        \Concrete\Core\Tree\Type\ExpressEntryResults::add();

        Category::add('express');

        $app = ApplicationFacade::getFacadeApplication();
        $app->make('\Concrete\Core\Attribute\TypeFactory')->add('text', 'Text');

        $builder = Express::buildObject('probe', 'probes', 'Probe');
        $builder->addAttribute('text', 'Probe Name', 'probe_name');
        $builder->save();

        // ObjectBuilder::save() does not create any forms; FormBuilder::save() does, and sets the new
        // form as the entity's default view/edit form when it has none.
        $formBuilder = $builder->buildForm('Form');
        $fieldSet = $formBuilder->addFieldSet('Basics');
        $fieldSet->addAttributeKeyControl('probe_name');
        $fieldSet->addTextControl('Headline', 'Body');
        $formBuilder->save();
    }

    /**
     * {@inheritdoc}
     *
     * @see \Concrete\TestHelpers\Database\ConcreteDatabaseTestCase::getEntityClassNames()
     */
    protected function getEntityClassNames(): array
    {
        return array_merge(parent::getEntityClassNames(), [
            'Concrete\Core\Entity\Express\Entity',
            'Concrete\Core\Entity\Express\Entry',
            'Concrete\Core\Entity\Express\Association',
            'Concrete\Core\Entity\Express\Form',
            'Concrete\Core\Entity\Express\FieldSet',
            'Concrete\Core\Entity\Express\Control\Control',
            'Concrete\Core\Entity\Express\Control\TextControl',
            'Concrete\Core\Entity\Express\Control\AttributeKeyControl',
            // Control is single-table-inheritance: persisting any one of them touches all the
            // sibling tables.
            'Concrete\Core\Entity\Express\Control\AssociationControl',
            'Concrete\Core\Entity\Express\Control\AuthorControl',
            'Concrete\Core\Entity\Express\Control\PublicIdentifierControl',
            'Concrete\Core\Entity\Attribute\Key\ExpressKey',
            // Attribute keys are single-table-inheritance too.
            'Concrete\Core\Entity\Attribute\Key\SiteKey',
            'Concrete\Core\Entity\Attribute\Key\SiteTypeKey',
            'Concrete\Core\Entity\Attribute\Key\PageKey',
            'Concrete\Core\Entity\Attribute\Key\FileKey',
            'Concrete\Core\Entity\Attribute\Key\EventKey',
            'Concrete\Core\Entity\Attribute\Key\LegacyKey',
            'Concrete\Core\Entity\Attribute\Value\ExpressValue',
            'Concrete\Core\Entity\Attribute\Value\Value\Value',
            'Concrete\Core\Entity\Attribute\Value\Value\TextValue',
            'Concrete\Core\Entity\Attribute\Key\Settings\TextSettings',
        ]);
    }

    public function setUp(): void
    {
        parent::setUp();
        $this->app->make('config')->set('concrete.messenger.consume.method', 'worker');
    }

    /**
     * @return \Concrete\Core\Entity\Express\Entity
     */
    protected function getEntity()
    {
        return $this->app->make(EntityManagerInterface::class)
            ->getRepository(Entity::class)->findOneBy([]);
    }

    /**
     * @return \Concrete\Core\Entity\Express\FieldSet
     */
    protected function getFirstFieldSet()
    {
        $form = $this->getEntity()->getDefaultEditForm();
        $this->assertNotNull($form, 'Precondition: the entity has a default edit form.');

        foreach ($form->getFieldSets() as $set) {
            return $set;
        }

        $this->fail('Precondition: the default edit form has at least one field set.');
    }

    /**
     * @return \Concrete\Core\Entity\Express\Control\Control
     */
    protected function getFirstControl()
    {
        $form = $this->getEntity()->getDefaultEditForm();
        $this->assertNotNull($form, 'Precondition: the entity has a default edit form.');

        foreach ($form->getFieldSets() as $set) {
            foreach ($set->getControls() as $control) {
                return $control;
            }
        }

        $this->fail('Precondition: the default edit form has at least one control.');
    }

    /**
     * @param string $action
     * @param string $id
     * @param array $post
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    protected function post($action, $id, array $post)
    {
        $url = sprintf(
            'http://www.dummyco.com/dashboard/system/express/entities/forms/%s/%s',
            $action,
            $id
        );

        // sendRequest() buffers output and only closes the buffer on the way out. These actions throw,
        // so unwind whatever is left ourselves or PHPUnit flags the test as risky.
        $level = ob_get_level();

        try {
            return $this->sendRequest(Request::create($url, 'POST', $post, $this->getCookies()));
        } finally {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
        }
    }

    /**
     * The error handler is not installed in the test harness, so the exception surfaces here instead
     * of being rendered. That is the assertion: a UserMessageException means the action rejected the
     * request itself. Before this fix it returned null, the forms template rendered, and the request
     * died with a TypeError from Express\\Menu instead.
     */
    public function testSaveControlRejectsAForgedToken()
    {
        $control = $this->getFirstControl();

        $this->expectException(UserMessageException::class);
        $this->expectExceptionMessageMatches('/token/i');

        $this->post('save_control', $control->getID(), [
            'ccm_token' => 'not-a-valid-token',
            'customLabel' => 'whatever',
        ]);
    }

    public function testAddControlRejectsAForgedToken()
    {
        $this->expectException(UserMessageException::class);
        $this->expectExceptionMessageMatches('/token/i');

        $this->post('add_control', $this->getFirstFieldSet()->getID(), [
            'ccm_token' => 'not-a-valid-token',
            'type' => 'entity_property',
            'id' => 'x',
        ]);
    }

    /**
     * The rejected request must not have persisted anything.
     */
    public function testAForgedAddControlDoesNotCreateAControl()
    {
        $before = count($this->getFirstFieldSet()->getControls());

        try {
            $this->post('add_control', $this->getFirstFieldSet()->getID(), [
                'ccm_token' => 'not-a-valid-token',
                'type' => 'entity_property',
                'id' => 'x',
            ]);
            $this->fail('A forged add_control request was accepted.');
        } catch (UserMessageException $e) {
            // Asserted in testAddControlRejectsAForgedToken().
        }

        $this->app->make(EntityManagerInterface::class)->clear();

        $this->assertCount(
            $before,
            $this->getFirstFieldSet()->getControls(),
            'A forged request must not add a control.'
        );
    }

    // Note: the happy path cannot be driven through sendRequest(). Both actions end in exit() after
    // echoing the rendered control element, which terminates the PHPUnit process. Their success paths
    // are unchanged by this fix.
}
