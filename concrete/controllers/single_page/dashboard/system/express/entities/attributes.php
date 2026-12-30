<?php

namespace Concrete\Controller\SinglePage\Dashboard\System\Express\Entities;

use Concrete\Core\Attribute\CategoryObjectInterface;
use Concrete\Core\Attribute\TypeFactory;
use Concrete\Core\Controller\Traits\DashboardExpressEntityBreadcrumbTrait;
use Concrete\Core\Page\Controller\DashboardAttributesPageController;
use Symfony\Component\HttpFoundation\Response;

class Attributes extends DashboardAttributesPageController
{
    use DashboardExpressEntityBreadcrumbTrait;

    /**
     * The current express entity.
     *
     * @var \Concrete\Core\Entity\Express\Entity|null
     */
    protected $category;

    private function prepareEntity($id): ?Response
    {
        $this->category = $id ? $this->getEntity($id) : null;
        if (!is_object($this->category)) {
            $this->flash('error', t('Invalid express entity.'));

            return $this->buildRedirect('/dashboard/system/express/entities');
        }

        $this->set('entity', $this->category);

        return null;
    }

    private function prepareSubmission($id, $response): ?Response
    {
        if ($response instanceof Response) {
            return $response;
        }

        // Overrides of edit() and select_type() may skip the parent method.
        return $this->category === null ? $this->prepareEntity($id) : null;
    }

    public function view($id = null)
    {
        $response = $this->prepareEntity($id);
        if ($response !== null) {
            return $response;
        }

        $typeFactory = $this->app->make(TypeFactory::class);
        $this->renderList($this->category->getAttributes(), $typeFactory->getList());
    }

    public function edit($id = null, $akID = null)
    {
        $response = $this->prepareEntity($id);
        if ($response !== null) {
            return $response;
        }

        $r = $this->entityManager->getRepository('\Concrete\Core\Entity\Attribute\Key\Key');
        $key = $r->findOneBy(['akID' => $akID]);
        $this->renderEdit($key,
            \URL::to('/dashboard/system/express/entities/attributes', 'view', $id)
        );
    }

    public function update($id = null, $akID = null)
    {
        $response = $this->prepareSubmission($id, $this->edit($id, $akID));
        if ($response !== null) {
            return $response;
        }

        $r = $this->entityManager->getRepository('\Concrete\Core\Entity\Attribute\Key\Key');
        $key = $r->findOneBy(['akID' => $akID]);
        $this->executeUpdate($key,
            \URL::to('/dashboard/system/express/entities/attributes', 'view', $id)
        );
    }

    public function select_type($id = null, $type = null)
    {
        $response = $this->prepareEntity($id);
        if ($response !== null) {
            return $response;
        }

        $typeFactory = $this->app->make(TypeFactory::class);
        $type = $typeFactory->getByID($type);
        $this->renderAdd($type,
            \URL::to('/dashboard/system/express/entities/attributes', 'view', $id)
        );
    }

    public function add($id = null, $type = null)
    {
        $response = $this->prepareSubmission($id, $this->select_type($id, $type));
        if ($response !== null) {
            return $response;
        }

        $typeFactory = $this->app->make(TypeFactory::class);
        $type = $typeFactory->getByID($type);
        $this->executeAdd($type, \URL::to('/dashboard/system/express/entities/attributes', 'view', $id));
    }

    public function delete($id = null, $akID = null)
    {
        $response = $this->prepareEntity($id);
        if ($response !== null) {
            return $response;
        }

        $factory = $this->app->make('Concrete\Core\Attribute\Category\ExpressCategory', ['entity' => $this->category]);
        $key = $factory->getAttributeKeyByID($akID);
        $this->executeDelete($key,
            \URL::to('/dashboard/system/express/entities/attributes', 'view', $id)
        );
    }

    /**
     * Get the express entity given its ID.
     *
     * @param string $id the entity ID
     *
     * @return \Concrete\Core\Entity\Express\Entity|null
     */
    protected function getEntity($id)
    {
        $r = $this->entityManager->getRepository('\Concrete\Core\Entity\Express\Entity');
        $this->category = $r->findOneById($id);

        return $this->category;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Concrete\Core\Page\Controller\DashboardAttributesPageController::getCategoryObject()
     *
     * @return \Concrete\Core\Entity\Express\Entity|null
     */
    protected function getCategoryObject()
    {
        return $this->category;
    }

    /**
     * {@inheritdoc}
     *
     * @see \Concrete\Core\Page\Controller\DashboardAttributesPageController::getHeaderMenu()
     */
    protected function getHeaderMenu(CategoryObjectInterface $category)
    {
        return false;
    }
}
