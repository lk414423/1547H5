<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class InsuranceCompany extends Model
{
    protected $name = 'insurance_company';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';
}
