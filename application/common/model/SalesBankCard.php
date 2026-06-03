<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class SalesBankCard extends Model
{
    protected $name = 'sales_bank_card';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';
}
