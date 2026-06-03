<?php

declare(strict_types=1);

namespace app\common\model;

use think\Model;

class ClaimTask extends Model
{
    protected $name = 'claim_task';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    protected $append = [
        'task_type_text',
        'status_text',
    ];

    public static function getTaskTypeList()
    {
        return [
            'repair_node'          => '维修项目管理',
            'salvage_disposal'     => '残值车辆处置',
            'company_expense'      => '公司支出',
            'company_compensation' => '主体公司赔付',
        ];
    }

    public static function getStatusList()
    {
        return [
            'pending_biz'      => '待业务审核',
            'biz_rejected'     => '业务已驳回',
            'pending_finance'  => '待财务审核',
            'finance_rejected' => '财务已驳回',
            'approved'         => '审核通过',
        ];
    }

    public function getTaskTypeTextAttr($value, $data)
    {
        $value = $value ?: ($data['task_type'] ?? '');
        $list = self::getTaskTypeList();
        return $list[$value] ?? '';
    }

    public function getStatusTextAttr($value, $data)
    {
        $value = $value ?: ($data['status'] ?? '');
        $list = self::getStatusList();
        return $list[$value] ?? '';
    }

    public function claim()
    {
        return $this->belongsTo('Claim', 'claim_id', 'id', [], 'LEFT')->setEagerlyType(0);
    }
}
