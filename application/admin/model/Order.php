<?php

declare(strict_types=1);

namespace app\admin\model;

class Order extends \app\common\model\Order
{
    public function sales()
    {
        return $this->belongsTo('Sales', 'sales_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
