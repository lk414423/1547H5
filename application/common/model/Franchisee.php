<?php

declare(strict_types=1);

namespace app\common\model;

use think\Db;
use think\Model;

/**
 * 加盟商模型
 */
class Franchisee extends Model
{
    protected $name = 'franchisee';

    protected $autoWriteTimestamp = 'int';

    protected $createTime = 'createtime';

    protected $updateTime = 'updatetime';

    /**
     * 变更加盟商余额
     *
     * @param float  $money        变动金额（正数充值，负数扣减）
     * @param int    $franchiseeId 加盟商ID
     * @param string $reason       变动原因
     * @param string $type         变动类型 recharge|deduct
     * @param int    $adminId      操作人ID
     * @param string $adminName    操作人名称
     * @throws \Exception
     */
    public static function balance($money, $franchiseeId, $reason, $type, $adminId = 0, $adminName = '')
    {
        $money = (float)$money;
        if ($money == 0) {
            throw new \Exception('变动金额不能为0');
        }

        Db::startTrans();
        try {
            $franchisee = self::lock(true)->find($franchiseeId);
            if (!$franchisee) {
                throw new \Exception('加盟商不存在');
            }

            $before = (float)$franchisee->balance;
            $after = function_exists('bcadd') ? (float)bcadd((string)$before, (string)$money, 2) : $before + $money;

            if ($after < 0) {
                throw new \Exception('余额不足，无法扣减');
            }

            $franchisee->save(['balance' => $after]);

            FranchiseeBalanceLog::create([
                'franchisee_id' => $franchiseeId,
                'type'          => $type,
                'money'         => abs($money),
                'before'        => $before,
                'after'         => $after,
                'reason'        => $reason,
                'admin_id'      => $adminId,
                'admin_name'    => $adminName,
            ]);

            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }
}
