<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class Contract extends Model
{
    protected $name = 'contract';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';
}
