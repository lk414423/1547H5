<?php

declare(strict_types=1);

namespace app\admin\model;

class SalesWithdraw extends \app\common\model\SalesWithdraw
{
    public function sales()
    {
        return $this->belongsTo('Sales', 'sales_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
