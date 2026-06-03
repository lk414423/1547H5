<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

/**
 * 加盟商余额明细模型
 */
class FranchiseeBalanceLog extends Model
{
    protected $name = 'franchisee_balance_log';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = '';

    public function franchisee()
    {
        return $this->belongsTo('Franchisee', 'franchisee_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
