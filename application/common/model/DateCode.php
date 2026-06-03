<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

/**
 * 日期编号
 */
class DateCode extends Model
{
    protected $name = 'date_code';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = false;
}
