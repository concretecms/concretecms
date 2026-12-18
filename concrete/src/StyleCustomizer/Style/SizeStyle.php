<?php

namespace Concrete\Core\StyleCustomizer\Style;

use Concrete\Core\StyleCustomizer\Normalizer\NormalizedVariableCollection;
use Concrete\Core\StyleCustomizer\Normalizer\NumberVariable;
use Concrete\Core\StyleCustomizer\Normalizer\VariableInterface;
use Concrete\Core\StyleCustomizer\Style\Value\SizeValue;
use Concrete\Core\StyleCustomizer\Style\Value\ValueInterface;

class SizeStyle extends Style
{

    /**
     * The units a size may be expressed in.
     *
     * @var string[]
     */
    private const ALLOWED_UNITS = ['', 'px', 'em', 'rem', '%', 'pt', 'pc', 'vw', 'vh', 'vmin', 'vmax', 'ch', 'ex', 'cm', 'mm', 'in'];

    public function createValueFromVariableCollection(NormalizedVariableCollection $collection): ?ValueInterface
    {
        $variable = $collection->getVariable($this->getVariableToInspect());
        if ($variable) {
            /**
             * @var $variable NumberVariable
             */
            $value = new SizeValue($variable->getNumber(), $variable->getUnit());
            return $value;
        }
        return null;
    }

    public function createValueFromRequestDataCollection(array $styles): ?ValueInterface
    {
        foreach ($styles as $style) {
            if (isset($style['variable']) && $style['variable'] == $this->getVariable()) {
                $value = new SizeValue($style['value']['size'], $style['value']['unit']);
                return $value;
            }
        }
        return null;
    }

    /**
     * @param SizeValue $value
     * @return VariableInterface|null
     */
    public function createVariableFromValue(ValueInterface $value): ?VariableInterface
    {
        $size = $value->getSize();
        $unit = $value->getUnit();
        if (!(is_int($size) || is_float($size) || is_string($size)) || preg_match('/^-?(?:\d+|\d*\.\d+)$/', (string) $size) !== 1) {
            return null;
        }
        if (!is_string($unit) || !in_array($unit, self::ALLOWED_UNITS, true)) {
            return null;
        }
        $variable = new NumberVariable($this->getVariableToInspect(), $size, $unit);
        return $variable;
    }

}