<?php
namespace Concrete\Controller\Frontend;

use Concrete\Core\Controller\AbstractController;
use Concrete\Core\Http\ResponseFactoryInterface;
use Concrete\Core\Localization\Localization;
use Concrete\Core\Localization\Service\AddressFormat;
use Concrete\Core\Localization\Service\StatesProvincesList;
use Concrete\Core\Multilingual\Page\Section\Section;

class CountryDataLink extends AbstractController
{
    public function getAll()
    {
        $countryCode = $this->request->query->get('countryCode');
        $statesProvinces = $this->getStatesProvicesList($countryCode);

        $result = ['statesProvices' => $statesProvinces];

        $af = $this->app->make(AddressFormat::class);
        $usedFields = $af->getCountryAddressUsedFields($countryCode);
        $requiredFields = $af->getCountryAddressRequiredFields($countryCode);
        $result['addressUsedFields'] = $usedFields;
        $result['addressRequiredFields'] = $requiredFields;

        return $this->app->make(ResponseFactoryInterface::class)->json(
            $result,
            200,
            [
                'Cache-Control' => 'public, max-age=7200',
                'Expires' => gmdate('r', time() + 7200),
            ]
        );
    }

    /**
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function getStateprovinces()
    {
        $result = [];

        $countryCode = $this->request->query->get('countryCode');
        foreach ($this->getStatesProvicesList($countryCode) as $code => $name) {
            $result[] = [$code, $name];
        }

        return $this->app->make(ResponseFactoryInterface::class)->json(
            $result,
            200,
            [
                'Cache-Control' => 'public, max-age=7200',
                'Expires' => gmdate('r', time() + 7200),
            ]
        );
    }

    protected function getStatesProvicesList($countryCode)
    {
        $localization = $this->app->make(Localization::class);
        $previousLocale = $this->switchToPageLocale($localization);

        $result = [];
        if (is_string($countryCode)) {
            $countryCode = trim($countryCode);
            if ($countryCode !== '') {
                $statesprovinceslist = $this->app->make(StatesProvincesList::class);
                /* @var StatesProvincesList $statesprovinceslist */
                $list = $statesprovinceslist->getStateProvinceArray($countryCode);
                if ($list !== null) {
                    $result = [];
                    foreach ($list as $stateprovinceCode => $stateprovinceName) {
                        $result[$stateprovinceCode] = $stateprovinceName;
                    }
                }
            }
        }

        if ($previousLocale !== null) {
            $localization->setLocale($previousLocale);
        }

        return $result;
    }

    /**
     * This route is not a page, so names are otherwise translated in the request locale.
     * The form sends the page locale. Use it when it is one of this site's locales.
     *
     * @return string|null the locale to restore, or null when no switch was made
     */
    private function switchToPageLocale(Localization $localization)
    {
        $requested = $this->request->query->get('activeLocale');
        if (!is_string($requested)) {
            return null;
        }
        $section = Section::getByLocale($requested);
        if (!$section) {
            return null;
        }
        $locale = $section->getLocale();
        $current = $localization->getLocale();
        if ($current === $locale) {
            return null;
        }
        $localization->setLocale($locale);

        return $current;
    }
}
