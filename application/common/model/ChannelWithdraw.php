<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class ChannelWithdraw extends Model
{
    protected $name = 'channel_withdraw';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    protected $append = [
        'status_text',
    ];

    public function getStatusList()
    {
        return [
            'pending'  => '待审核',
            'approved' => '已通过',
            'rejected' => '已拒绝',
        ];
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ?: ($data['status'] ?? '');
        $list = $this->getStatusList();
        return $list[$value] ?? '';
    }
}
