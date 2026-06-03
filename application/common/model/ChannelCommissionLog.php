<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class ChannelCommissionLog extends Model
{
    protected $name = 'channel_commission_log';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = '';
}
