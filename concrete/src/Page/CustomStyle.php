<?php
namespace Concrete\Core\Page;

use Concrete\Core\Foundation\Serializer\SafeClassUnserializerTrait;
use Concrete\Core\StyleCustomizer\Style\StyleValue;
use Concrete\Core\StyleCustomizer\Style\StyleValueList;
use Concrete\Core\StyleCustomizer\Style\ValueList;
use Concrete\Core\StyleCustomizer\CustomCssRecord;
use Concrete\Core\Page\Theme\Theme;

/**
 * @deprecated
 * Class CustomStyle
 * @package Concrete\Core\Page
 */
class CustomStyle
{
    use SafeClassUnserializerTrait;

    protected $pThemeID;
    protected $valueListID;
    protected $presetHandle;
    protected $sccRecordID;

    public function setThemeID($pThemeID)
    {
        $this->pThemeID = $pThemeID;
    }

    public function setValueListID($valueListID)
    {
        $this->valueListID = $valueListID;
    }

    public function setPresetHandle($presetHandle)
    {
        $this->presetHandle = $presetHandle;
    }

    public function setCustomCssRecordID($sccRecordID)
    {
        $this->sccRecordID = $sccRecordID;
    }

    public function getValueList()
    {
        $db = \Database::connection();
        $list = new StyleValueList();
        $rows = $db->fetchAll('select * from StyleCustomizerValues where scvlID = ?', [$this->valueListID]);
        foreach ($rows as $row) {
            // Only build the value if it is a StyleValue (or a subclass of it): a tampered row must not
            // be able to instantiate arbitrary classes. Rows that are refused are skipped.
            $value = static::safeUnserializeObject($row['value'], StyleValue::class);
            if ($value instanceof StyleValue) {
                $list->add($value);
            }
        }
        return $list;
    }

    public function getPresetHandle()
    {
        return $this->presetHandle;
    }

    public function getTheme()
    {
        if ($this->pThemeID > 0) {
            $theme = Theme::getByID($this->pThemeID);

            return $theme;
        }
    }
    public function getCustomCssRecord()
    {
        if ($this->sccRecordID > 0) {
            $css = CustomCssRecord::getByID($this->sccRecordID);

            return $css;
        }
    }
}
