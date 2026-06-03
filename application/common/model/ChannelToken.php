<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class ChannelToken extends Model
{
    protected $name = 'channel_token';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = '';
}
