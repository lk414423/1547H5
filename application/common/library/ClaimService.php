<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\library\Auth;
use app\common\model\Claim;
use app\common\model\ClaimFollower;
use app\common\model\Order;
use app\common\model\Sales;
use fast\Random;
use think\Db;

/**
 * 事故理赔业务
 */
class ClaimService
{
    /**
     * 按订单号查询售前订单（供创建页预览）
     *
     * @throws \Exception
     */
    public static function lookupOrderBySn($orderSn, $franchiseeId = 0)
    {
        $orderSn = trim((string)$orderSn);
        if ($orderSn === '') {
            throw new \Exception('请输入售前订单号');
        }

        $order = Order::with(['sales', 'channel', 'product'])->where('order_sn', $orderSn)->find();
        if (!$order) {
            throw new \Exception('售前订单不存在');
        }

        if ($franchiseeId > 0) {
            $sales = $order->sales ?: Sales::get($order->sales_id);
            if (!$sales || (int)$sales->franchisee_id !== (int)$franchiseeId) {
                throw new \Exception('无权访问该售前订单');
            }
        }

        return self::formatOrderPreview($order);
    }

    /**
     * 创建理赔/售后单
     *
     * @throws \Exception
     */
    public static function createClaim($orderSn, $remark, array $handlerAdminIds, $creatorAdminId, $franchiseeId = 0)
    {
        $orderSn = trim((string)$orderSn);
        if ($orderSn === '') {
            throw new \Exception('请输入售前订单号');
        }

        $handlerAdminIds = self::normalizeAdminIds($handlerAdminIds);
        if (empty($handlerAdminIds)) {
            throw new \Exception('请指派跟进人员');
        }

        $order = Order::with(['sales', 'channel', 'product'])->where('order_sn', $orderSn)->find();
        if (!$order) {
            throw new \Exception('售前订单不存在');
        }

        $sales = $order->sales ?: Sales::get($order->sales_id);
        $orderFranchiseeId = $sales ? (int)$sales->franchisee_id : 0;

        if ($franchiseeId > 0 && $orderFranchiseeId !== (int)$franchiseeId) {
            throw new \Exception('无权为该售前订单创建售后单');
        }

        self::validateHandlerAdmins($handlerAdminIds, $orderFranchiseeId);

        Db::startTrans();
        try {
            $now = time();
            $claim = Claim::create([
                'claim_sn'         => self::generateClaimSn(),
                'order_id'         => (int)$order->id,
                'order_sn'         => (string)$order->order_sn,
                'sales_id'         => (int)$order->sales_id,
                'channel_id'       => (int)$order->channel_id,
                'franchisee_id'    => $orderFranchiseeId,
                'order_snapshot'   => self::buildOrderSnapshot($order),
                'remark'           => trim((string)$remark),
                'status'           => 'following',
                'creator_admin_id' => (int)$creatorAdminId,
                'createtime'       => $now,
                'updatetime'       => $now,
            ]);

            foreach ($handlerAdminIds as $adminId) {
                ClaimFollower::create([
                    'claim_id'   => (int)$claim->id,
                    'admin_id'   => $adminId,
                    'createtime' => $now,
                ]);
            }

            Db::commit();
            return $claim;
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }
    }

    /**
     * 列表数据权限
     */
    public static function applyListScope($query, Auth $auth)
    {
        if ($auth->isSuperAdmin() || $auth->check('claim/claim/viewall')) {
            if ($auth->isFranchisee()) {
                $query->where('franchisee_id', $auth->getFranchiseeId());
            }
            return;
        }

        $adminId = (int)$auth->id;
        $followClaimIds = Db::name('claim_follower')->where('admin_id', $adminId)->column('claim_id');
        $followClaimIds = array_filter(array_map('intval', $followClaimIds ?: []));

        $query->where(function ($sub) use ($adminId, $followClaimIds) {
            $sub->where('creator_admin_id', $adminId);
            if (!empty($followClaimIds)) {
                $sub->whereOr('id', 'in', $followClaimIds);
            }
        });
    }

    /**
     * 单条记录访问权限
     *
     * @throws \Exception
     */
    public static function checkViewAccess(Claim $claim, Auth $auth)
    {
        if ($auth->isSuperAdmin() || $auth->check('claim/claim/viewall')) {
            if ($auth->isFranchisee() && (int)$claim->franchisee_id !== $auth->getFranchiseeId()) {
                throw new \Exception('无权查看该售后单');
            }
            return;
        }

        $adminId = (int)$auth->id;
        if ((int)$claim->creator_admin_id === $adminId) {
            return;
        }

        $isFollower = Db::name('claim_follower')
            ->where('claim_id', (int)$claim->id)
            ->where('admin_id', $adminId)
            ->count();
        if (!$isFollower) {
            throw new \Exception('无权查看该售后单');
        }
    }

    /**
     * 可选跟进人员（业务管理员）
     */
    public static function getHandlerAdminOptions($franchiseeId = 0)
    {
        $query = Db::name('admin')->where('status', 'normal');
        if ($franchiseeId > 0) {
            $query->where(function ($sub) use ($franchiseeId) {
                $sub->where('franchisee_id', (int)$franchiseeId)->whereOr(function ($q) {
                    $q->where('franchisee_id', 0)->where('channel_id', 0);
                });
            });
        } else {
            $query->where('franchisee_id', 0)->where('channel_id', 0);
        }

        $list = $query->field('id,username,nickname')->order('id desc')->select();
        $options = [];
        foreach ($list as $row) {
            $label = trim((string)($row['nickname'] ?: $row['username']));
            $options[] = [
                'id'       => (int)$row['id'],
                'username' => (string)$row['username'],
                'label'    => $label !== '' ? $label : (string)$row['username'],
            ];
        }
        return $options;
    }

    public static function getHandlerNames($claimId)
    {
        $adminIds = Db::name('claim_follower')->where('claim_id', (int)$claimId)->column('admin_id');
        if (empty($adminIds)) {
            return '-';
        }
        $admins = Db::name('admin')->where('id', 'in', $adminIds)->field('id,nickname,username')->select();
        $labels = [];
        foreach ($admins as $admin) {
            $name = trim((string)($admin['nickname'] ?: $admin['username']));
            $labels[] = $name !== '' ? $name : (string)$admin['username'];
        }
        return implode('、', array_filter($labels)) ?: '-';
    }

    public static function decodeSnapshot($snapshot)
    {
        if ($snapshot === '' || $snapshot === null) {
            return [];
        }
        $data = json_decode((string)$snapshot, true);
        return is_array($data) ? $data : [];
    }

    protected static function formatOrderPreview($order)
    {
        $snapshot = self::decodeSnapshot(self::buildOrderSnapshot($order));
        $snapshot['claim_count'] = (int)Claim::where('order_id', (int)$order->id)->count();
        return $snapshot;
    }

    protected static function buildOrderSnapshot($order)
    {
        $data = $order->toArray();
        $data['sales_name'] = $order->sales ? (string)$order->sales->name : '';
        $data['sales_username'] = $order->sales ? (string)$order->sales->username : '';
        $data['channel_name'] = $order->channel ? (string)$order->channel->name : '';
        $data['product_name'] = $order->product ? (string)$order->product->name : '';
        $data['status_text'] = (string)$order->status_text;
        $data['usage_type_text'] = ($data['usage_type'] ?? '') === 'non_commercial' ? '非营运' : '营运';
        $data['need_invoice_text'] = !empty($data['need_invoice']) ? '是' : '否';
        return json_encode($data, JSON_UNESCAPED_UNICODE);
    }

    protected static function generateClaimSn()
    {
        do {
            $sn = 'AS' . date('YmdHis') . Random::numeric(4);
        } while (Claim::where('claim_sn', $sn)->count() > 0);
        return $sn;
    }

    protected static function normalizeAdminIds(array $adminIds)
    {
        $ids = [];
        foreach ($adminIds as $id) {
            $id = (int)$id;
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }
        return array_values($ids);
    }

    protected static function validateHandlerAdmins(array $adminIds, $franchiseeId = 0)
    {
        foreach ($adminIds as $adminId) {
            $admin = Db::name('admin')->where('id', $adminId)->where('status', 'normal')->find();
            if (!$admin) {
                throw new \Exception('跟进人员不存在或已禁用');
            }
            if ($franchiseeId > 0) {
                $adminFranchiseeId = (int)$admin['franchisee_id'];
                $adminChannelId = (int)$admin['channel_id'];
                if ($adminChannelId > 0) {
                    throw new \Exception('不能指派渠道账号为跟进人员');
                }
                if ($adminFranchiseeId > 0 && $adminFranchiseeId !== (int)$franchiseeId) {
                    throw new \Exception('跟进人员不在当前加盟商范围内');
                }
            } elseif ((int)$admin['channel_id'] > 0) {
                throw new \Exception('不能指派渠道账号为跟进人员');
            }
        }
    }
}
