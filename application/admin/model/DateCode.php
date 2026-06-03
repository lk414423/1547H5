<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class DateCode extends Model
{
    protected $name = 'date_code';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = false;
}
