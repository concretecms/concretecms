<?php

namespace Concrete\Block\Breadcrumbs;

use Concrete\Core\Block\BlockController;
use Concrete\Core\Feature\Features;
use Concrete\Core\Feature\UsesFeatureInterface;
use Concrete\Core\Navigation\Breadcrumb\PageBreadcrumbFactory;
use Concrete\Core\Page\Page;

defined('C5_EXECUTE') or die('Access Denied.');

class Controller extends BlockController implements UsesFeatureInterface
{
    /** @var string[]  */
    protected $helpers = ['form'];
    /** @var bool */
    public $includeCurrent;
    /** @var bool */
    public $ignoreExcludeNav;
    /** @var bool */
    public $ignorePermission;
    /** @var int  */
    protected $btInterfaceWidth = 500;
    /** @var int  */
    protected $btInterfaceHeight = 300;
    /** @var string  */
    protected $btTable = 'btBreadcrumbs';
    /** @var bool  */
    protected $btCacheBlockRecord = true;
    /** @var bool|null */
    protected $btCacheBlockOutput = null;
    /** @var bool */
    protected $btCacheBlockOutputOnPost = true;
    /** @var bool */
    protected $btCacheBlockOutputForRegisteredUsers = true;
    /** @var bool  */
    protected $btCacheBlockOutputOnEditMode = true;
    /** @var int  */
    protected $btCacheBlockOutputLifetime = 0;

    /**
     * {@inheritdoc}
     */
    public function getBlockTypeName()
    {
        return t('Breadcrumbs');
    }

    /**
     * {@inheritdoc}
     */
    public function getBlockTypeDescription()
    {
        return t('Add a breadcrumbs navigation.');
    }

    /**
     * {@inheritdoc}
     */
    public function getRequiredFeatures(): array
    {
        return [
            Features::NAVIGATION,
        ];
    }

    /**
     * @return void
     */
    public function add()
    {
        $this->set('includeCurrent', 1);
        $this->set('ignoreExcludeNav', 1);
    }

    /**
     * {@inheritdoc}
     * @return void
     */
    public function save($args)
    {
        $args['includeCurrent'] = isset($args['includeCurrent']) && $args['includeCurrent'] ? 1 : 0;
        $args['ignoreExcludeNav'] = isset($args['ignoreExcludeNav']) && $args['ignoreExcludeNav'] ? 1 : 0;
        $args['ignorePermission'] = isset($args['ignorePermission']) && $args['ignorePermission'] ? 1 : 0;
        parent::save($args);
    }

    /**
     * @return void
     * @throws \Illuminate\Contracts\Container\BindingResolutionException
     */
    public function view()
    {
        $page = Page::getCurrentPage();
        if ($page) {
            /** @var PageBreadcrumbFactory $factory */
            $factory = $this->app->make(PageBreadcrumbFactory::class);
            $factory->setIncludeCurrent((bool) $this->includeCurrent);
            $factory->setIgnoreExcludeNav((bool) $this->ignoreExcludeNav);
            $factory->setIgnorePermission((bool) $this->ignorePermission);

            $breadcrumb = $factory->getBreadcrumb($page);
            $this->set('breadcrumb', $breadcrumb);
        }
    }

    public function cacheBlockOutput()
    {
        if ($this->btCacheBlockOutput === null) {
            if ($this->ignorePermission) {
                $this->btCacheBlockOutput = true;
            } else {
                $this->btCacheBlockOutput = false;
            }
        }

        if ($this->btCacheBlockOutput) {
            // The trail depends on the path the page was reached through, but an alias shares the
            // original page's collection, so both would share the same block output cache entry.
            // Don't read or write the cache when rendering through an alias (see #12797).
            $page = Page::getCurrentPage();
            if ($page && !$page->isError() && $page->isAliasPage()) {
                return false;
            }
        }

        return $this->btCacheBlockOutput;
    }
}