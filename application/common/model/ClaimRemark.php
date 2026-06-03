<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class ClaimRemark extends Model
{
    protected $name = 'claim_remark';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = false;
}
