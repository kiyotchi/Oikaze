<?php
// @generated Oikaze — safe to regenerate
declare(strict_types=1);

namespace %MODEL_NAMESPACE%;

use %BASE_CLASS_FQCN%;

class %CLASS% extends %BASE_CLASS_SHORT% // Gii 流: SearchModel に継承されるため final にしない
{
    public static function tableName(): string
    {
        return '%TABLE%';
    }

%RULES%

%LABELS%
%RELATIONS%
}
