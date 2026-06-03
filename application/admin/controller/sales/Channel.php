<?php

declare(strict_types=1);

namespace app\admin\controller\sales;

use app\admin\library\ChannelAdminService;
use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;

/**
 * 渠道明细（销售旗下渠道）
 *
 * @icon fa fa-share-alt
 */
class Channel extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,username,name,job_no,address';

    public function _initialize()
    {
        parent::_initialize();
        ChannelAdminService::ensureSchema();
        $this->model = new \app\admin\model\Channel;
    }

    /**
     * 列表
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        $salesId = $this->request->param('sales_id/d', 0);
        $this->assignconfig('sales_id', $salesId);

        if ($this->request->isAjax()) {
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model->with(['sales']);
            if ($salesId > 0) {
                $query->where('sales_id', $salesId);
            }
            if ($this->isFranchiseeLogin()) {
                $salesIds = \app\admin\model\Sales::where('franchisee_id', $this->getFranchiseeId())->column('id');
                $query->where('sales_id', 'in', $salesIds ?: [0]);
            }
            $list = $query->where($where)->order($sort, $order)->paginate($limit);
            foreach ($list as $item) {
                $item->sales_username = $item->sales ? $item->sales->username : '-';
                $item->sales_name = $item->sales ? $item->sales->name : '-';
            }
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
    }
}
