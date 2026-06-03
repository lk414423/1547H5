<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class Channel extends Model
{
    protected $name = 'channel';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    public function franchisee()
    {
        return $this->belongsTo('Franchisee', 'franchisee_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function sales()
    {
        return $this->belongsTo('Sales', 'sales_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
