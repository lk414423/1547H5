<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class ChannelBankCard extends Model
{
    protected $name = 'channel_bank_card';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';
}
