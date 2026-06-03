<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class ClaimFollower extends Model
{
    protected $name = 'claim_follower';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = false;
}
