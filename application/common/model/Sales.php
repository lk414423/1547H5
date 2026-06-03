<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class Sales extends Model
{
    protected $name = 'sales';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = '';

    public function franchisee()
    {
        return $this->belongsTo('Franchisee', 'franchisee_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }

    public function channels()
    {
        return $this->hasMany('Channel', 'sales_id', 'id');
    }
}
