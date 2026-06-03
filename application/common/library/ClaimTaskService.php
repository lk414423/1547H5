<?php

declare(strict_types=1);

namespace app\common\library;

use app\admin\library\Auth;
use app\common\model\Claim;
use app\common\model\ClaimTask;
use think\Db;

/**
 * 售后单跟进任务
 */
class ClaimTaskService
{
    /** @var array<int, string> 审核中或已通过的状态 */
    protected static $activeStatuses = ['pending_biz', 'pending_finance', 'approved'];

    /**
     * @throws \Exception
     */
    public static function submitTask($claimId, $taskType, array $params, $adminId, Auth $auth)
    {
        $types = ClaimTask::getTaskTypeList();
        if (!isset($types[$taskType])) {
            throw new \Exception('任务类型无效');
        }

        $claim = Claim::get($claimId);
        if (!$claim) {
            throw new \Exception('售后单不存在');
        }
        self::checkOperateAccess($claim, $auth);

        if (in_array($claim->status, ['completed', 'closed'], true)) {
            throw new \Exception('当前售后单状态不可提交任务');
        }

        if (self::hasActiveTask((int)$claim->id, $taskType)) {
            throw new \Exception('该节点已有审核中的任务，请等待审核完成或驳回后再提交');
        }

        $payload = self::buildPayload($taskType, $params);
        $confirmTerminate = self::resolveConfirmTerminate($claimId, $taskType, $params);

        $task = ClaimTask::create([
            'claim_id'                 => (int)$claim->id,
            'task_type'                => $taskType,
            'title'                    => self::buildSummaryTitle($taskType, $payload),
            'content'                  => self::buildSummaryContent($taskType, $payload),
            'amount'                   => self::buildSummaryAmount($taskType, $payload),
            'payload'                  => json_encode($payload, JSON_UNESCAPED_UNICODE),
            'status'                   => 'pending_biz',
            'confirm_terminate_contract' => $confirmTerminate,
            'submit_admin_id'          => (int)$adminId,
            'createtime'               => time(),
            'updatetime'               => time(),
        ]);

        if ($claim->status === 'pending') {
            $claim->status = 'following';
            $claim->updatetime = time();
            $claim->save();
        }

        return $task;
    }

    /**
     * 提交前检查（是否需确认终止合同）
     *
     * @return array<string, mixed>
     */
    public static function preSubmitCheck($claimId, $taskType)
    {
        return [
            'need_confirm_terminate' => self::needConfirmTerminate((int)$claimId, $taskType),
            'submitted_type_count'   => self::countSubmittedTypes((int)$claimId, $taskType),
        ];
    }

    /**
     * 按类型分组，按权限过滤
     */
    public static function getTasksGrouped($claimId, Auth $auth)
    {
        ClaimSchemaService::ensureSchema();
        $grouped = [];
        foreach (array_keys(ClaimTask::getTaskTypeList()) as $type) {
            $grouped[$type] = [];
        }

        $query = ClaimTask::where('claim_id', (int)$claimId);
        if (!self::canViewAllTasks($auth)) {
            $query->where('submit_admin_id', (int)$auth->id);
        }

        $list = $query->order('id desc')->select();
        foreach ($list as $item) {
            $type = (string)$item->task_type;
            if (!isset($grouped[$type])) {
                $grouped[$type] = [];
            }
            $grouped[$type][] = self::formatTaskItem($item, $auth);
        }
        return $grouped;
    }

    /**
     * 节点审核进度概览
     */
    public static function getAuditProgress($claimId)
    {
        $types = ClaimTask::getTaskTypeList();
        $progress = [];
        foreach ($types as $type => $label) {
            $latest = ClaimTask::where('claim_id', (int)$claimId)
                ->where('task_type', $type)
                ->order('id desc')
                ->find();
            $progress[$type] = [
                'type'       => $type,
                'label'      => $label,
                'has_submit' => (bool)$latest,
                'status'     => $latest ? (string)$latest->status : '',
                'status_text'=> $latest ? (string)$latest->status_text : '未提交',
                'biz_text'   => $latest ? self::bizStatusText($latest) : '-',
                'finance_text' => $latest ? self::financeStatusText($latest) : '-',
            ];
        }
        return $progress;
    }

    public static function canViewAllTasks(Auth $auth)
    {
        return $auth->isSuperAdmin()
            || $auth->check('claim/claim/viewall')
            || ClaimTaskAuditService::canBizAudit($auth)
            || ClaimTaskAuditService::canFinanceAudit($auth);
    }

    public static function canViewTask(ClaimTask $task, Auth $auth)
    {
        if (self::canViewAllTasks($auth)) {
            return true;
        }
        return (int)$task->submit_admin_id === (int)$auth->id;
    }

    /**
     * @throws \Exception
     */
    public static function checkOperateAccess(Claim $claim, Auth $auth)
    {
        ClaimService::checkViewAccess($claim, $auth);

        if ($auth->isSuperAdmin() || $auth->check('claim/claim/viewall')) {
            return;
        }

        if (self::isFollower((int)$claim->id, (int)$auth->id)) {
            return;
        }

        throw new \Exception('仅被指派的跟进人员可提交任务与备注');
    }

    public static function isFollower($claimId, $adminId)
    {
        return Db::name('claim_follower')
            ->where('claim_id', (int)$claimId)
            ->where('admin_id', (int)$adminId)
            ->count() > 0;
    }

    public static function canOperate(Claim $claim, Auth $auth)
    {
        try {
            self::checkOperateAccess($claim, $auth);
            return !in_array($claim->status, ['completed', 'closed'], true);
        } catch (\Exception $e) {
            return false;
        }
    }

    public static function getPartnerOptions()
    {
        ClaimSchemaService::ensureSchema();
        $repairShops = [];
        $auctionCompanies = [];
        if (self::tableExists('repair_shop')) {
            $repairShops = Db::name('repair_shop')->order('id asc')->column('name', 'id');
        }
        if (self::tableExists('auction_company')) {
            $auctionCompanies = Db::name('auction_company')->order('id asc')->column('name', 'id');
        }
        return [
            'repair_shops'      => $repairShops,
            'auction_companies' => $auctionCompanies,
        ];
    }

    /**
     * @throws \Exception
     */
    protected static function buildPayload($taskType, array $params)
    {
        switch ($taskType) {
            case 'repair_node':
                return self::buildRepairPayload($params);
            case 'salvage_disposal':
                return self::buildSalvagePayload($params);
            case 'company_expense':
                return self::buildExpensePayload($params);
            case 'company_compensation':
                return self::buildCompensationPayload($params);
            default:
                throw new \Exception('任务类型无效');
        }
    }

    protected static function buildRepairPayload(array $params)
    {
        $shopId = (int)($params['repair_shop_id'] ?? 0);
        $shopName = '';
        if ($shopId > 0) {
            if (!self::tableExists('repair_shop')) {
                throw new \Exception('维修厂数据未初始化，请先在系统维护维修厂');
            }
            $shopName = (string)Db::name('repair_shop')->where('id', $shopId)->value('name');
            if ($shopName === '') {
                throw new \Exception('所选维修厂不存在');
            }
        }

        return [
            'repair_shop_id'   => $shopId,
            'repair_shop_name' => $shopName,
            'loss_amount'      => self::optionalAmount($params['loss_amount'] ?? null),
            'intermediary_fee' => self::optionalAmount($params['intermediary_fee'] ?? null),
            'company_received' => self::optionalYesNo($params['company_received'] ?? ''),
            'arrival_date'     => self::optionalDate($params['arrival_date'] ?? ''),
            'invoiced'         => self::optionalYesNo($params['invoiced'] ?? ''),
        ];
    }

    protected static function buildSalvagePayload(array $params)
    {
        $companyId = (int)($params['auction_company_id'] ?? 0);
        $companyName = '';
        if ($companyId > 0) {
            if (!self::tableExists('auction_company')) {
                throw new \Exception('拍卖公司数据未初始化，请先在系统维护拍卖公司');
            }
            $companyName = (string)Db::name('auction_company')->where('id', $companyId)->value('name');
            if ($companyName === '') {
                throw new \Exception('所选拍卖公司不存在');
            }
        }

        return [
            'auction_company_id'   => $companyId,
            'auction_company_name' => $companyName,
            'amount'               => self::optionalAmount($params['amount'] ?? null),
            'company_received'     => self::optionalYesNo($params['company_received'] ?? ''),
            'arrival_date'         => self::optionalDate($params['arrival_date'] ?? ''),
            'invoiced'             => self::optionalYesNo($params['invoiced'] ?? ''),
        ];
    }

    /**
     * @throws \Exception
     */
    protected static function buildExpensePayload(array $params)
    {
        $expenseType = trim((string)($params['expense_type'] ?? ''));
        if (!in_array($expenseType, ['new_car', 'no_new_car'], true)) {
            throw new \Exception('公司支出请选择换新车或不换新车');
        }

        if ($expenseType === 'new_car') {
            return [
                'expense_type'                  => 'new_car',
                'expense_type_text'             => '换新车',
                'store_name'                    => self::optionalString($params['store_name'] ?? ''),
                'purchase_amount'               => self::optionalAmount($params['purchase_amount'] ?? null),
                'purchase_tax'                  => self::optionalAmount($params['purchase_tax'] ?? null),
                'license_fee'                   => self::optionalAmount($params['license_fee'] ?? null),
                'purchase_date'                 => self::optionalDate($params['purchase_date'] ?? ''),
                'has_insurance'                 => self::optionalYesNo($params['has_insurance'] ?? ''),
                'insurance_types'               => self::optionalString($params['insurance_types'] ?? ''),
                'has_intermediary_fee'          => self::optionalYesNo($params['has_intermediary_fee'] ?? ''),
                'intermediary_fee_amount'       => self::optionalAmount($params['intermediary_fee_amount'] ?? null),
                'intermediary_fee_received'     => self::optionalYesNo($params['intermediary_fee_received'] ?? ''),
                'intermediary_fee_arrival_date' => self::optionalDate($params['intermediary_fee_arrival_date'] ?? ''),
                'invoiced'                      => self::optionalYesNo($params['invoiced'] ?? ''),
            ];
        }

        return [
            'expense_type'      => 'no_new_car',
            'expense_type_text' => '不换新车',
            'payee_name'        => self::optionalString($params['payee_name'] ?? ''),
            'payee_account'     => self::optionalString($params['payee_account'] ?? ''),
            'transfer_amount'   => self::optionalAmount($params['transfer_amount'] ?? null),
            'transfer_remark'   => self::optionalString($params['transfer_remark'] ?? ''),
        ];
    }

    protected static function buildCompensationPayload(array $params)
    {
        return [
            'compensation_company' => self::optionalString($params['compensation_company'] ?? ''),
            'compensation_time'    => self::optionalDatetime($params['compensation_time'] ?? ''),
            'compensation_amount'  => self::optionalAmount($params['compensation_amount'] ?? null),
            'arrival_time'         => self::optionalDatetime($params['arrival_time'] ?? ''),
        ];
    }

    protected static function hasActiveTask($claimId, $taskType)
    {
        return ClaimTask::where('claim_id', (int)$claimId)
            ->where('task_type', (string)$taskType)
            ->where('status', 'in', ['pending_biz', 'pending_finance'])
            ->count() > 0;
    }

    protected static function needConfirmTerminate($claimId, $taskType)
    {
        return self::countSubmittedTypes($claimId, $taskType) >= 3;
    }

    protected static function countSubmittedTypes($claimId, $excludeType = '')
    {
        $types = array_keys(ClaimTask::getTaskTypeList());
        $count = 0;
        foreach ($types as $type) {
            if ($type === $excludeType) {
                continue;
            }
            $exists = ClaimTask::where('claim_id', (int)$claimId)
                ->where('task_type', $type)
                ->where('status', 'in', self::$activeStatuses)
                ->count();
            if ($exists) {
                $count++;
            }
        }
        return $count;
    }

    /**
     * @throws \Exception
     */
    protected static function resolveConfirmTerminate($claimId, $taskType, array $params)
    {
        if (!self::needConfirmTerminate((int)$claimId, $taskType)) {
            return null;
        }

        if (!array_key_exists('confirm_terminate_contract', $params)) {
            throw new \Exception('其余三个节点均已提交审核，请确认是否终止合同');
        }

        $value = $params['confirm_terminate_contract'];
        if ($value === '' || $value === null) {
            throw new \Exception('请选择是否确认终止合同');
        }

        return (int)$value === 1 ? 1 : 0;
    }

    public static function formatTaskItem(ClaimTask $item, Auth $auth)
    {
        $payload = [];
        if (!empty($item->payload)) {
            $decoded = json_decode((string)$item->payload, true);
            if (is_array($decoded)) {
                $payload = $decoded;
            }
        }
        if (empty($payload) && !empty($item->content)) {
            $payload = ['legacy' => (string)$item->content];
        }

        $adminName = self::adminName((int)$item->submit_admin_id);
        $bizAdminName = $item->biz_audit_admin_id ? self::adminName((int)$item->biz_audit_admin_id) : '-';
        $financeAdminName = $item->finance_audit_admin_id ? self::adminName((int)$item->finance_audit_admin_id) : '-';

        return [
            'id'                         => (int)$item->id,
            'task_type'                  => (string)$item->task_type,
            'task_type_text'             => (string)$item->task_type_text,
            'title'                      => (string)$item->title,
            'content'                    => (string)$item->content,
            'amount'                     => (string)$item->amount,
            'payload'                    => $payload,
            'payload_text'               => isset($payload['legacy'])
                ? (string)$payload['legacy']
                : self::formatPayloadText((string)$item->task_type, $payload),
            'status'                     => (string)$item->status,
            'status_text'                => (string)$item->status_text,
            'confirm_terminate_contract' => $item->confirm_terminate_contract,
            'confirm_terminate_text'     => self::yesNoText($item->confirm_terminate_contract),
            'submit_admin_id'            => (int)$item->submit_admin_id,
            'submit_admin_name'          => $adminName,
            'biz_audit_admin_name'       => $bizAdminName,
            'biz_audit_time_text'        => $item->biz_audit_time ? date('Y-m-d H:i:s', (int)$item->biz_audit_time) : '',
            'biz_audit_remark'           => (string)$item->biz_audit_remark,
            'finance_audit_admin_name'   => $financeAdminName,
            'finance_audit_time_text'    => $item->finance_audit_time ? date('Y-m-d H:i:s', (int)$item->finance_audit_time) : '',
            'finance_audit_remark'       => (string)$item->finance_audit_remark,
            'can_biz_audit'              => ClaimTaskAuditService::canBizAudit($auth) && $item->status === 'pending_biz',
            'can_finance_audit'          => ClaimTaskAuditService::canFinanceAudit($auth) && $item->status === 'pending_finance',
            'can_resubmit'               => in_array($item->status, ['biz_rejected', 'finance_rejected'], true)
                && (int)$item->submit_admin_id === (int)$auth->id,
            'createtime'                 => (int)$item->createtime,
            'createtime_text'            => $item->createtime ? date('Y-m-d H:i:s', (int)$item->createtime) : '',
        ];
    }

    public static function formatPayloadText($taskType, array $payload)
    {
        $lines = [];
        switch ($taskType) {
            case 'repair_node':
                self::appendLine($lines, '维修厂', $payload['repair_shop_name'] ?? '');
                self::appendLine($lines, '定损金额', self::moneyText($payload['loss_amount'] ?? null));
                self::appendLine($lines, '维修返点金额', self::moneyText($payload['intermediary_fee'] ?? null));
                self::appendLine($lines, '我司是否到账', self::yesNoLabel($payload['company_received'] ?? ''));
                self::appendLine($lines, '到账日期', $payload['arrival_date'] ?? '');
                self::appendLine($lines, '是否开票', self::yesNoLabel($payload['invoiced'] ?? ''));
                break;
            case 'salvage_disposal':
                self::appendLine($lines, '拍卖公司', $payload['auction_company_name'] ?? '');
                self::appendLine($lines, '金额', self::moneyText($payload['amount'] ?? null));
                self::appendLine($lines, '是否到账', self::yesNoLabel($payload['company_received'] ?? ''));
                self::appendLine($lines, '到账日期', $payload['arrival_date'] ?? '');
                self::appendLine($lines, '是否开票', self::yesNoLabel($payload['invoiced'] ?? ''));
                break;
            case 'company_expense':
                self::appendLine($lines, '支出类型', $payload['expense_type_text'] ?? '');
                if (($payload['expense_type'] ?? '') === 'new_car') {
                    self::appendLine($lines, '购买门店', $payload['store_name'] ?? '');
                    self::appendLine($lines, '新车金额', self::moneyText($payload['purchase_amount'] ?? null));
                    self::appendLine($lines, '购置税', self::moneyText($payload['purchase_tax'] ?? null));
                    self::appendLine($lines, '上牌服务费', self::moneyText($payload['license_fee'] ?? null));
                    self::appendLine($lines, '购买日期', $payload['purchase_date'] ?? '');
                    self::appendLine($lines, '是否购买保险', self::yesNoLabel($payload['has_insurance'] ?? ''));
                    self::appendLine($lines, '保险险种', $payload['insurance_types'] ?? '');
                    self::appendLine($lines, '保险是否有中介费', self::yesNoLabel($payload['has_intermediary_fee'] ?? ''));
                    self::appendLine($lines, '保险返点金额', self::moneyText($payload['intermediary_fee_amount'] ?? null));
                    self::appendLine($lines, '中介费是否进账', self::yesNoLabel($payload['intermediary_fee_received'] ?? ''));
                    self::appendLine($lines, '进账单日期', $payload['intermediary_fee_arrival_date'] ?? '');
                    self::appendLine($lines, '是否开票', self::yesNoLabel($payload['invoiced'] ?? ''));
                } else {
                    self::appendLine($lines, '收款人', $payload['payee_name'] ?? '');
                    self::appendLine($lines, '账户', $payload['payee_account'] ?? '');
                    self::appendLine($lines, '转账金额', self::moneyText($payload['transfer_amount'] ?? null));
                    self::appendLine($lines, '备注', $payload['transfer_remark'] ?? '');
                }
                break;
            case 'company_compensation':
                self::appendLine($lines, '赔付公司', $payload['compensation_company'] ?? '');
                self::appendLine($lines, '赔付时间', $payload['compensation_time'] ?? '');
                self::appendLine($lines, '赔付金额', self::moneyText($payload['compensation_amount'] ?? null));
                self::appendLine($lines, '到账时间', $payload['arrival_time'] ?? '');
                break;
        }
        return implode("\n", $lines);
    }

    protected static function bizStatusText(ClaimTask $task)
    {
        $map = [
            'pending_biz'       => '待业务审核',
            'biz_rejected'      => '业务已驳回',
            'pending_finance'   => '业务已通过，待财务审核',
            'finance_rejected'  => '财务已驳回',
            'approved'          => '审核完成',
        ];
        if ($task->status === 'pending_biz') {
            return '待业务审核';
        }
        if ($task->status === 'biz_rejected') {
            return '业务驳回：' . ((string)$task->biz_audit_remark ?: '-');
        }
        if (in_array($task->status, ['pending_finance', 'finance_rejected', 'approved'], true)) {
            return '业务已通过' . ($task->biz_audit_time ? '（' . date('Y-m-d H:i', (int)$task->biz_audit_time) . '）' : '');
        }
        return $map[$task->status] ?? (string)$task->status;
    }

    protected static function financeStatusText(ClaimTask $task)
    {
        if ($task->status === 'pending_biz' || $task->status === 'biz_rejected') {
            return '-';
        }
        if ($task->status === 'pending_finance') {
            return '待财务审核';
        }
        if ($task->status === 'finance_rejected') {
            return '财务驳回：' . ((string)$task->finance_audit_remark ?: '-');
        }
        if ($task->status === 'approved') {
            return '财务已通过' . ($task->finance_audit_time ? '（' . date('Y-m-d H:i', (int)$task->finance_audit_time) . '）' : '');
        }
        return '-';
    }

    protected static function buildSummaryTitle($taskType, array $payload)
    {
        switch ($taskType) {
            case 'repair_node':
                return (string)($payload['repair_shop_name'] ?? '维修安排');
            case 'salvage_disposal':
                return (string)($payload['auction_company_name'] ?? '残值处置');
            case 'company_expense':
                return (string)($payload['expense_type_text'] ?? '公司支出');
            case 'company_compensation':
                return (string)($payload['compensation_company'] ?? '主体赔付');
            default:
                return '任务提交';
        }
    }

    protected static function buildSummaryContent($taskType, array $payload)
    {
        return self::formatPayloadText($taskType, $payload);
    }

    protected static function buildSummaryAmount($taskType, array $payload)
    {
        switch ($taskType) {
            case 'repair_node':
                return (float)($payload['loss_amount'] ?? 0);
            case 'salvage_disposal':
                return (float)($payload['amount'] ?? 0);
            case 'company_expense':
                if (($payload['expense_type'] ?? '') === 'new_car') {
                    return (float)($payload['purchase_amount'] ?? 0);
                }
                return (float)($payload['transfer_amount'] ?? 0);
            case 'company_compensation':
                return (float)($payload['compensation_amount'] ?? 0);
            default:
                return 0;
        }
    }

    protected static function adminName($adminId)
    {
        $name = (string)Db::name('admin')->where('id', (int)$adminId)->value('nickname');
        if ($name === '') {
            $name = (string)Db::name('admin')->where('id', (int)$adminId)->value('username');
        }
        return $name ?: '-';
    }

    protected static function appendLine(array &$lines, $label, $value)
    {
        if ($value === '' || $value === null) {
            return;
        }
        $lines[] = $label . '：' . $value;
    }

    protected static function optionalString($value)
    {
        return trim((string)$value);
    }

    protected static function optionalAmount($value)
    {
        if ($value === '' || $value === null) {
            return null;
        }
        return round((float)$value, 2);
    }

    protected static function optionalDate($value)
    {
        $value = trim((string)$value);
        return $value === '' ? '' : $value;
    }

    protected static function optionalDatetime($value)
    {
        $value = trim((string)$value);
        return $value === '' ? '' : $value;
    }

    protected static function optionalYesNo($value)
    {
        if ($value === '' || $value === null) {
            return '';
        }
        return (string)$value === '1' ? '1' : '0';
    }

    protected static function yesNoLabel($value)
    {
        if ($value === '' || $value === null) {
            return '';
        }
        return (string)$value === '1' ? '是' : '否';
    }

    protected static function yesNoText($value)
    {
        if ($value === null || $value === '') {
            return '-';
        }
        return (int)$value === 1 ? '是' : '否';
    }

    protected static function moneyText($value)
    {
        if ($value === null || $value === '') {
            return '';
        }
        return '¥' . number_format((float)$value, 2, '.', '');
    }

    protected static function tableExists($name)
    {
        $table = Db::name($name)->getTable();
        $result = Db::query("SHOW TABLES LIKE '{$table}'");
        return !empty($result);
    }
}
