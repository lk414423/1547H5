<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class SalesToken extends Model
{
    protected $name = 'sales_token';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = '';
}
