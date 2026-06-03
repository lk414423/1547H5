<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class RepairShop extends Model
{
    protected $name = 'repair_shop';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';
}
