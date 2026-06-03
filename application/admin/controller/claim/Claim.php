<?php

declare(strict_types=1);

namespace app\admin\controller\claim;

use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;
use app\common\library\ClaimProfitService;
use app\common\library\ClaimRemarkService;
use app\common\library\ClaimSchemaService;
use app\common\library\ClaimService;
use app\common\library\ClaimTaskAuditService;
use app\common\library\ClaimTaskService;
use app\common\model\ClaimTask;

/**
 * 事故理赔管理
 *
 * @icon fa fa-ambulance
 */
class Claim extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $searchFields = 'id,claim_sn,order_sn,remark';

    protected $noNeedRight = ['orderInfo'];

    public function _initialize()
    {
        parent::_initialize();
        ClaimSchemaService::ensureSchema();
        $this->model = new \app\admin\model\Claim;
        $this->view->assign('statusList', $this->model->getStatusList());
        $this->assignconfig('can_add', $this->auth->check('claim/claim/add'));
        $this->assignconfig('can_biz_audit', ClaimTaskAuditService::canBizAudit($this->auth));
        $this->assignconfig('can_finance_audit', ClaimTaskAuditService::canFinanceAudit($this->auth));
    }

    /**
     * 列表
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model->where($where);
            ClaimService::applyListScope($query, $this->auth);

            $list = $query->order($sort, $order)->paginate($limit);
            foreach ($list as $item) {
                $item->handler_names = ClaimService::getHandlerNames((int)$item->id);
                $item->can_operate = ClaimTaskService::canOperate($item, $this->auth) ? 1 : 0;
            }
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
    }

    /**
     * 创建理赔案件
     */
    public function add()
    {
        if (!$this->auth->check('claim/claim/add')) {
            $this->error(__('You have no permission'));
        }

        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a', []);
            try {
                $claim = ClaimService::createClaim(
                    (string)($params['order_sn'] ?? ''),
                    (string)($params['remark'] ?? ''),
                    (array)($params['handler_admin_ids'] ?? []),
                    (int)$this->auth->id,
                    $this->isFranchiseeLogin() ? $this->getFranchiseeId() : 0
                );
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Operation completed'), null, ['id' => $claim->id]);
        }

        $this->view->assign('handlerList', ClaimService::getHandlerAdminOptions(
            $this->isFranchiseeLogin() ? $this->getFranchiseeId() : 0
        ));
        return $this->view->fetch();
    }

    /**
     * 详情
     */
    public function detail($ids = null)
    {
        $row = $this->model->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        try {
            ClaimService::checkViewAccess($row, $this->auth);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        if ($this->saveRemarkIfPosted($row)) {
            return;
        }

        $row->handler_names = ClaimService::getHandlerNames((int)$row->id);
        $creator = \app\admin\model\Admin::get($row->creator_admin_id);
        $row->creator_name = $creator ? (string)($creator->nickname ?: $creator->username) : '-';
        $orderSnapshot = ClaimService::decodeSnapshot($row->order_snapshot);

        $this->view->assign('row', $row);
        $this->view->assign('orderSnapshot', $orderSnapshot);
        $this->view->assign('remarks', ClaimRemarkService::getListByClaimId((int)$row->id));
        $canAddRemark = true;
        try {
            ClaimRemarkService::checkAddAccess($row, $this->auth);
        } catch (\Exception $e) {
            $canAddRemark = false;
        }
        $this->view->assign('canAddRemark', $canAddRemark);
        return $this->view->fetch();
    }

    /**
     * 售后单备注（多条追加，不可修改删除）
     */
    public function remarks($ids = null)
    {
        $row = $this->model->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        try {
            ClaimRemarkService::checkAddAccess($row, $this->auth);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        if ($this->saveRemarkIfPosted($row)) {
            return;
        }

        $this->view->assign('row', $row);
        $this->view->assign('remarks', ClaimRemarkService::getListByClaimId((int)$row->id));
        $this->view->assign('canAddRemark', true);
        return $this->view->fetch();
    }

    /**
     * 售后盈利分析
     */
    public function profit($ids = null)
    {
        $row = $this->model->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        try {
            ClaimService::checkViewAccess($row, $this->auth);
            $profit = ClaimProfitService::analyze((int)$row->id);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        $this->view->assign('row', $row);
        $this->view->assign('profit', $profit);
        return $this->view->fetch();
    }

    /**
     * 按订单号查询售前订单（创建页预览）
     */
    public function orderInfo()
    {
        $orderSn = trim($this->request->param('order_sn', ''));
        try {
            $order = ClaimService::lookupOrderBySn(
                $orderSn,
                $this->isFranchiseeLogin() ? $this->getFranchiseeId() : 0
            );
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', null, ['order' => $order]);
    }

    /**
     * 跟进处理（查看售前订单、提交四类任务）
     */
    public function handle($ids = null)
    {
        if ($this->request->isPost() && $this->request->post('task_type')) {
            return $this->submitTask($ids);
        }

        $row = $this->model->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        try {
            ClaimService::checkViewAccess($row, $this->auth);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }

        $row->handler_names = ClaimService::getHandlerNames((int)$row->id);
        $creator = \app\admin\model\Admin::get($row->creator_admin_id);
        $row->creator_name = $creator ? (string)($creator->nickname ?: $creator->username) : '-';
        $orderSnapshot = ClaimService::decodeSnapshot($row->order_snapshot);
        $canOperate = ClaimTaskService::canOperate($row, $this->auth);
        $partners = ClaimTaskService::getPartnerOptions();

        $taskMeta = [];
        $tasksGrouped = ClaimTaskService::getTasksGrouped((int)$row->id, $this->auth);
        foreach (ClaimTask::getTaskTypeList() as $type => $label) {
            $history = $tasksGrouped[$type] ?? [];
            $hasActive = false;
            foreach ($history as $taskItem) {
                if (in_array($taskItem['status'], ['pending_biz', 'pending_finance'], true)) {
                    $hasActive = true;
                    break;
                }
            }
            $taskMeta[$type] = [
                'type'        => $type,
                'label'       => $label,
                'history'     => $history,
                'has_active'  => $hasActive,
                'can_submit'  => $canOperate && !$hasActive,
            ];
        }

        $this->view->assign('row', $row);
        $this->view->assign('orderSnapshot', $orderSnapshot);
        $this->view->assign('canOperate', $canOperate);
        $this->view->assign('canBizAudit', ClaimTaskAuditService::canBizAudit($this->auth));
        $this->view->assign('canFinanceAudit', ClaimTaskAuditService::canFinanceAudit($this->auth));
        $this->view->assign('canViewAllTasks', ClaimTaskService::canViewAllTasks($this->auth));
        $this->view->assign('taskMeta', $taskMeta);
        $this->view->assign('auditProgress', ClaimTaskService::getAuditProgress((int)$row->id));
        $this->view->assign('repairShopList', $partners['repair_shops']);
        $this->view->assign('auctionCompanyList', $partners['auction_companies']);
        return $this->view->fetch();
    }

    /**
     * 提交前检查（是否需确认终止合同）
     */
    public function preSubmitCheck($ids = null)
    {
        $row = $this->model->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $taskType = trim($this->request->param('task_type', ''));
        try {
            ClaimService::checkViewAccess($row, $this->auth);
            $data = ClaimTaskService::preSubmitCheck((int)$row->id, $taskType);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success('', null, $data);
    }

    /**
     * 提交跟进任务
     */
    public function submitTask($ids = null)
    {
        $row = $this->model->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $this->token();
        $taskType = trim($this->request->post('task_type', ''));
        $params = $this->request->post();
        try {
            ClaimTaskService::submitTask((int)$row->id, $taskType, $params, (int)$this->auth->id, $this->auth);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
    }

    /**
     * 业务审核通过
     */
    public function bizApprove()
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $this->token();
        $taskId = (int)$this->request->post('task_id', 0);
        $remark = trim($this->request->post('remark', ''));
        try {
            ClaimTaskAuditService::bizApprove($taskId, (int)$this->auth->id, $this->auth, $remark);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
    }

    /**
     * 业务审核驳回
     */
    public function bizReject()
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $this->token();
        $taskId = (int)$this->request->post('task_id', 0);
        $remark = trim($this->request->post('remark', ''));
        try {
            ClaimTaskAuditService::bizReject($taskId, (int)$this->auth->id, $this->auth, $remark);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
    }

    /**
     * 财务审核通过
     */
    public function financeApprove()
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $this->token();
        $taskId = (int)$this->request->post('task_id', 0);
        $remark = trim($this->request->post('remark', ''));
        try {
            ClaimTaskAuditService::financeApprove($taskId, (int)$this->auth->id, $this->auth, $remark);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
    }

    /**
     * 财务审核驳回
     */
    public function financeReject()
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $this->token();
        $taskId = (int)$this->request->post('task_id', 0);
        $remark = trim($this->request->post('remark', ''));
        try {
            ClaimTaskAuditService::financeReject($taskId, (int)$this->auth->id, $this->auth, $remark);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
    }

    /**
     * 待审核任务列表（业务/财务）
     */
    public function audit()
    {
        if (!ClaimTaskAuditService::canBizAudit($this->auth) && !ClaimTaskAuditService::canFinanceAudit($this->auth)) {
            $this->error(__('You have no permission'));
        }

        if ($this->request->isAjax()) {
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $statuses = [];
            if (ClaimTaskAuditService::canBizAudit($this->auth)) {
                $statuses[] = 'pending_biz';
            }
            if (ClaimTaskAuditService::canFinanceAudit($this->auth)) {
                $statuses[] = 'pending_finance';
            }
            $statuses = array_unique($statuses);

            $query = ClaimTask::alias('t')
                ->join('claim c', 'c.id = t.claim_id', 'LEFT')
                ->where('t.status', 'in', $statuses)
                ->field('t.*,c.claim_sn,c.order_sn');

            $list = $query->order($sort ?: 't.id', $order ?: 'desc')->paginate($limit);
            $rows = [];
            foreach ($list as $item) {
                $claim = $this->model->find($item->claim_id);
                if (!$claim) {
                    continue;
                }
                try {
                    ClaimService::checkViewAccess($claim, $this->auth);
                } catch (\Exception $e) {
                    continue;
                }
                $formatted = ClaimTaskService::formatTaskItem($item, $this->auth);
                $rows[] = array_merge($formatted, [
                    'claim_sn' => (string)$claim->claim_sn,
                    'order_sn' => (string)$claim->order_sn,
                ]);
            }
            return json(['total' => $list->total(), 'rows' => $rows]);
        }

        return $this->view->fetch();
    }

    /**
     * 添加售后单备注
     */
    public function addRemark($ids = null)
    {
        $row = $this->model->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $this->saveRemarkIfPosted($row);
    }

    /**
     * 处理备注表单提交（提交到当前页面，避免路由到不存在的 claim 模块）
     */
    protected function saveRemarkIfPosted($row)
    {
        if (!$this->request->isPost()) {
            return false;
        }
        if ($this->request->post('task_type', null) !== null) {
            return false;
        }
        if (!$this->request->has('content')) {
            return false;
        }

        $this->token();
        $content = trim($this->request->post('content', ''));
        try {
            ClaimRemarkService::checkAddAccess($row, $this->auth);
            ClaimRemarkService::addRemark(
                (int)$row->id,
                (int)$this->auth->id,
                (string)($this->auth->nickname ?: $this->auth->username),
                $content
            );
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
        return true;
    }
}
