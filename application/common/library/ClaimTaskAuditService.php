<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\library\Auth;
use app\common\model\Claim;
use app\common\model\ClaimTask;
use think\Db;

/**
 * 售后任务双层审核
 */
class ClaimTaskAuditService
{
    /**
     * 业务审核通过
     *
     * @throws \Exception
     */
    public static function bizApprove($taskId, $adminId, Auth $auth, $remark = '')
    {
        self::checkBizAuditAccess($auth);
        $task = self::getTask($taskId);
        if ($task->status !== 'pending_biz') {
            throw new \Exception('当前任务不在待业务审核状态');
        }

        $task->status = 'pending_finance';
        $task->biz_audit_admin_id = (int)$adminId;
        $task->biz_audit_time = time();
        $task->biz_audit_remark = trim((string)$remark);
        $task->updatetime = time();
        $task->save();

        return $task;
    }

    /**
     * 业务审核驳回
     *
     * @throws \Exception
     */
    public static function bizReject($taskId, $adminId, Auth $auth, $remark = '')
    {
        self::checkBizAuditAccess($auth);
        $remark = trim((string)$remark);
        if ($remark === '') {
            throw new \Exception('请填写驳回原因');
        }

        $task = self::getTask($taskId);
        if ($task->status !== 'pending_biz') {
            throw new \Exception('当前任务不在待业务审核状态');
        }

        $task->status = 'biz_rejected';
        $task->biz_audit_admin_id = (int)$adminId;
        $task->biz_audit_time = time();
        $task->biz_audit_remark = $remark;
        $task->updatetime = time();
        $task->save();

        return $task;
    }

    /**
     * 财务审核通过
     *
     * @throws \Exception
     */
    public static function financeApprove($taskId, $adminId, Auth $auth, $remark = '')
    {
        self::checkFinanceAuditAccess($auth);
        $task = self::getTask($taskId);
        if ($task->status !== 'pending_finance') {
            throw new \Exception('当前任务不在待财务审核状态');
        }

        Db::startTrans();
        try {
            $task->status = 'approved';
            $task->finance_audit_admin_id = (int)$adminId;
            $task->finance_audit_time = time();
            $task->finance_audit_remark = trim((string)$remark);
            $task->updatetime = time();
            $task->save();

            self::tryCompleteClaim((int)$task->claim_id);
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            throw $e;
        }

        return $task;
    }

    /**
     * 财务审核驳回
     *
     * @throws \Exception
     */
    public static function financeReject($taskId, $adminId, Auth $auth, $remark = '')
    {
        self::checkFinanceAuditAccess($auth);
        $remark = trim((string)$remark);
        if ($remark === '') {
            throw new \Exception('请填写驳回原因');
        }

        $task = self::getTask($taskId);
        if ($task->status !== 'pending_finance') {
            throw new \Exception('当前任务不在待财务审核状态');
        }

        $task->status = 'finance_rejected';
        $task->finance_audit_admin_id = (int)$adminId;
        $task->finance_audit_time = time();
        $task->finance_audit_remark = $remark;
        $task->updatetime = time();
        $task->save();

        return $task;
    }

    public static function checkBizAuditAccess(Auth $auth)
    {
        if ($auth->isSuperAdmin() || $auth->check('claim/claim/bizAudit')) {
            return;
        }
        throw new \Exception('无业务审核权限');
    }

    public static function checkFinanceAuditAccess(Auth $auth)
    {
        if ($auth->isSuperAdmin() || $auth->check('claim/claim/financeAudit')) {
            return;
        }
        throw new \Exception('无财务审核权限');
    }

    public static function canBizAudit(Auth $auth)
    {
        return $auth->isSuperAdmin() || $auth->check('claim/claim/bizAudit');
    }

    public static function canFinanceAudit(Auth $auth)
    {
        return $auth->isSuperAdmin() || $auth->check('claim/claim/financeAudit');
    }

    /**
     * 四个节点均已存在审核通过记录时，售后单标记完成
     */
    protected static function tryCompleteClaim($claimId)
    {
        $types = array_keys(ClaimTask::getTaskTypeList());
        foreach ($types as $type) {
            $exists = ClaimTask::where('claim_id', $claimId)
                ->where('task_type', $type)
                ->where('status', 'approved')
                ->count();
            if (!$exists) {
                return;
            }
        }

        $claim = Claim::get($claimId);
        if ($claim && !in_array($claim->status, ['completed', 'closed'], true)) {
            $claim->status = 'completed';
            $claim->updatetime = time();
            $claim->save();
        }
    }

    protected static function getTask($taskId)
    {
        ClaimSchemaService::ensureSchema();
        $task = ClaimTask::get($taskId);
        if (!$task) {
            throw new \Exception('任务记录不存在');
        }
        return $task;
    }
}
