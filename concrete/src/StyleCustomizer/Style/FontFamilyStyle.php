<?php

namespace Concrete\Core\StyleCustomizer\Style;

use Concrete\Core\StyleCustomizer\Normalizer\NormalizedVariableCollection;
use Concrete\Core\StyleCustomizer\Normalizer\Variable;
use Concrete\Core\StyleCustomizer\Normalizer\VariableInterface;
use Concrete\Core\StyleCustomizer\Style\Value\FontFamilyValue;
use Concrete\Core\StyleCustomizer\Style\Value\ValueInterface;

class FontFamilyStyle extends Style
{

    use WebFontCollectionStyleTrait;

    public function createValueFromVariableCollection(NormalizedVariableCollection $collection): ?ValueInterface
    {
        $variable = $collection->getVariable($this->getVariable());
        if ($variable) {
            $value = new FontFamilyValue($variable->getValue());
            return $value;
        }
        return null;
    }

    public function createValueFromRequestDataCollection(array $styles): ?ValueInterface
    {
        foreach ($styles as $style) {
            if (isset($style['variable']) && $style['variable'] == $this->getVariable()) {
                if (isset($style['value']['fontFamily']) && $style['value']['fontFamily'] != '') {
                    $value = new FontFamilyValue($style['value']['fontFamily']);
                    return $value;
                }
            }
        }
        return null;
    }

    /**
     * @param FontFamilyValue $value
     * @return VariableInterface|null
     */
    public function createVariableFromValue(ValueInterface $value): ?VariableInterface
    {
        $fontFamily = $value->getFontFamily();
        if (!$this->isValidFontFamily($fontFamily)) {
            return null;
        }
        $variable = new Variable($this->getVariable(), $fontFamily);
        return $variable;
    }

    /**
     * A font family is a comma separated list of names, each either bare or wrapped in matching quotes,
     * made of letters, digits, spaces, hyphens and underscores only.
     *
     * @param mixed $fontFamily
     *
     * @return bool
     */
    private function isValidFontFamily($fontFamily): bool
    {
        if (!is_string($fontFamily)) {
            return false;
        }
        $name = '(?:"[\p{L}\p{N} _\-]+"|\'[\p{L}\p{N} _\-]+\'|[\p{L}\p{N} _\-]+)';

        return preg_match('/^\s*' . $name . '(?:\s*,\s*' . $name . ')*\s*$/u', $fontFamily) === 1;
    }

    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
        $data = parent::jsonSerialize();
        $data['fonts'] = $this->getWebFonts();
        return $data;
    }


}