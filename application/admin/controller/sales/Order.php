<?php

declare(strict_types=1);

namespace app\admin\controller\sales;

use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;
use app\common\library\OrderAuditService;
use app\common\library\OrderCommissionService;
use app\common\library\OrderRefundService;
use app\common\library\OrderRemarkService;
use app\common\library\OrderSupplementService;
use app\common\library\SalesSchemaService;

/**
 * 销售订单
 *
 * @icon fa fa-file-text-o
 */
class Order extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,order_sn,owner_name,phone,plate_no,vin,remark';

    public function _initialize()
    {
        parent::_initialize();
        SalesSchemaService::ensureSchema();
        $this->model = new \app\admin\model\Order;
        $this->view->assign('statusList', $this->model->getStatusList());
        $salesId = (int)$this->request->param('sales_id', 0);
        $this->view->assign('salesId', $salesId);
        $this->assignconfig('sales_id', $salesId);
    }

    /**
     * 列表
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        $salesId = (int)$this->request->param('sales_id', 0);

        if ($this->request->isAjax()) {
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model->with(['sales', 'channel', 'product'])->where($where);
            if ($salesId > 0) {
                $query->where('sales_id', $salesId);
            }
            $this->applyFranchiseeScope($query);

            $list = $query->order($sort, $order)->paginate($limit);
            foreach ($list as $item) {
                $this->formatRow($item);
            }
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
    }

    /**
     * 详情
     */
    public function detail($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        $this->formatRow($row);
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 订单备注
     */
    public function remarks($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        if ($this->request->isPost()) {
            $this->token();
            $content = trim($this->request->post('content', ''));
            try {
                OrderRemarkService::addRemark(
                    (int)$row->id,
                    'admin',
                    (int)$this->auth->id,
                    (string)($this->auth->nickname ?: $this->auth->username),
                    $content
                );
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Operation completed'));
        }

        $this->formatRow($row);
        $remarks = OrderRemarkService::getListByOrderId((int)$row->id);
        $this->view->assign('row', $row);
        $this->view->assign('remarks', $remarks);
        return $this->view->fetch();
    }

    /**
     * 业务审核通过
     */
    public function approve($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        if ($row->status !== 'pending') {
            $this->error('仅「待审核」状态的订单可通过审核');
        }
        try {
            OrderAuditService::approve((int)$row->id, (int)$this->auth->id);
        } catch (\Exception $e) {
            $this->error($e->getMessage());
        }
        $this->success(__('Operation completed'));
    }

    /**
     * 业务审核驳回
     */
    public function reject($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        if ($row->status !== 'pending') {
            $this->error('仅「待审核」状态的订单可驳回');
        }
        if ($this->request->isPost()) {
            $this->token();
            $remark = trim($this->request->post('remark', ''));
            try {
                OrderAuditService::reject((int)$row->id, (int)$this->auth->id, $remark);
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Operation completed'));
        }

        $this->formatRow($row);
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 财务确认收款
     */
    public function confirmPayment($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        if ($this->request->isPost()) {
            $this->token();
            $paymentPlatform = trim($this->request->post('payment_platform', ''));
            $arrivalDate = trim($this->request->post('payment_arrival_date', ''));
            try {
                OrderCommissionService::confirmPayment((int)$row->id, $paymentPlatform, $arrivalDate);
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Operation completed'));
        }

        $this->formatRow($row);
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 财务退单
     */
    public function refund($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        if ($row->status !== 'approved') {
            $this->error('仅「已通过」状态的订单可退单');
        }
        if (OrderRefundService::hasClaim((int)$row->id)) {
            $this->error('该订单已关联售后单，无法退单');
        }

        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a', []);
            try {
                OrderRefundService::refund((int)$row->id, $params, (int)$this->auth->id);
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Operation completed'));
        }

        $this->formatRow($row);
        $this->view->assign('row', $row);
        $this->view->assign('maxRefundAmount', OrderRefundService::getMaxRefundAmount($row));
        return $this->view->fetch();
    }

    /**
     * 财务补充保险资料
     */
    public function supplementInsurance($ids = null)
    {
        $row = $this->getOwnedRow($ids);
        if (!OrderSupplementService::canSupplement($row->status)) {
            $this->error('当前订单状态不可补充保险资料');
        }

        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a', []);
            try {
                OrderSupplementService::supplementInsurance((int)$row->id, $params, (int)$this->auth->id);
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success(__('Operation completed'));
        }

        $this->formatRow($row);
        $insuranceList = \app\admin\model\InsuranceCompany::order('id desc')->column('name', 'id');
        $this->view->assign('row', $row);
        $this->view->assign('insuranceList', $insuranceList);
        return $this->view->fetch();
    }

    protected function getOwnedRow($ids)
    {
        $row = $this->model->with(['sales', 'channel', 'product'])->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        if ($this->isFranchiseeLogin()) {
            $sales = $row->sales;
            if (!$sales || (int)$sales->franchisee_id !== $this->getFranchiseeId()) {
                $this->error(__('You have no permission'));
            }
        }
        return $row;
    }

    protected function applyFranchiseeScope($query)
    {
        if (!$this->isFranchiseeLogin()) {
            return;
        }
        $salesIds = \app\admin\model\Sales::where('franchisee_id', $this->getFranchiseeId())->column('id');
        $query->where('sales_id', 'in', $salesIds ?: [0]);
    }

    protected function formatRow($item)
    {
        $item->sales_username = $item->sales ? $item->sales->username : '-';
        $item->sales_name = $item->sales ? $item->sales->name : '-';
        $item->channel_name = $item->channel ? $item->channel->name : '-';
        $item->product_name = $item->product ? $item->product->name : '-';
        $item->usage_type_text = ($item->usage_type ?? '') === 'non_commercial' ? '非营运' : '营运';
        $item->need_invoice_text = !empty($item->need_invoice) ? '是' : '否';
        $item->has_claim = OrderRefundService::hasClaim((int)$item->id) ? 1 : 0;
        $item->contract_voided_text = !empty($item->contract_voided) ? '是' : '否';
        $item->has_supplement = OrderSupplementService::hasSupplement($item) ? 1 : 0;
        $companyId = (int)($item->supplement_insurance_company_id ?? 0);
        if ($companyId > 0) {
            $item->supplement_insurance_company_name = (string)\app\admin\model\InsuranceCompany::where('id', $companyId)->value('name');
        } else {
            $item->supplement_insurance_company_name = '-';
        }
    }
}
