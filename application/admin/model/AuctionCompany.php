<?php

declare(strict_types=1);

namespace app\admin\model;

use think\Model;

class AuctionCompany extends Model
{
    protected $name = 'auction_company';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';
}
