<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class ProductCommission extends Model
{
    protected $name = 'product_commission';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';
}
