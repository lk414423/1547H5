<?php

declare(strict_types=1);

namespace app\admin\controller\sales;

use app\admin\library\traits\FranchiseeScope;
use app\admin\model\Channel;
use app\common\controller\Backend;
use app\common\model\SalesToken;
use think\Db;
use think\Validate;

/**
 * 销售管理
 *
 * @icon fa fa-user-md
 */
class Sales extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $relationSearch = true;

    protected $searchFields = 'id,username,name,job_no';

    protected $excludeFields = [
        'order_count',
        'sales_amount',
        'remain_commission',
        'total_commission',
        'withdrawn_commission',
    ];

    public function _initialize()
    {
        parent::_initialize();
        \app\common\library\SalesSchemaService::ensureSchema();
        $this->model = new \app\admin\model\Sales;
        $this->view->assign('statusList', $this->model->getStatusList());
        $this->view->assign('ownerTypeList', $this->model->getOwnerTypeList());
        $this->view->assign('isFranchisee', $this->isFranchiseeLogin());
        $franchiseeList = \app\admin\model\Franchisee::where('status', 'normal')->column('name', 'id');
        $this->view->assign('franchiseeList', $franchiseeList);
    }

    /**
     * 列表
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model->with(['franchisee'])->where($where);
            if ($this->isFranchiseeLogin()) {
                $query->where('franchisee_id', $this->getFranchiseeId());
            }
            $list = $query->order($sort, $order)->paginate($limit);
            foreach ($list as $item) {
                $item->channel_count = Channel::where('sales_id', $item->id)->count();
                $item->owner_name = $item->owner_type === 'platform'
                    ? __('Platform')
                    : ($item->franchisee ? $item->franchisee->name : '-');
                $item->hidden(['password', 'salt']);
            }
            return json(['total' => $list->total(), 'rows' => $list->items()]);
        }
        return $this->view->fetch();
    }

    /**
     * 添加
     */
    public function add()
    {
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a');
            if ($params) {
                Db::startTrans();
                try {
                    $params = $this->prepareSaveParams($params);
                    if (!Validate::is($params['password'] ?? '', '\S{6,30}')) {
                        throw new \Exception(__('Please input correct password'));
                    }
                    $validate = \think\Loader::validate('Sales');
                    $validate->scene('add')->check($params);
                    $result = $this->model->allowField(true)->save($params);
                    if ($result === false) {
                        throw new \Exception(__('No rows were inserted'));
                    }
                    Db::commit();
                } catch (\Exception $e) {
                    Db::rollback();
                    $this->error($e->getMessage());
                }
                $this->success();
            }
            $this->error(__('Parameter %s can not be empty', ''));
        }
        return $this->view->fetch();
    }

    /**
     * 编辑
     */
    public function edit($ids = null)
    {
        $row = $this->model->with(['franchisee'])->find($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $this->checkSalesAccess($row);
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a');
            if ($params) {
                $params = $this->preExcludeFields($params);
                unset($params['owner_type'], $params['franchisee_id']);
                if (!empty($params['password'])) {
                    if (!Validate::is($params['password'], '\S{6,30}')) {
                        $this->error(__('Please input correct password'));
                    }
                } else {
                    unset($params['password']);
                }
                Db::startTrans();
                try {
                    $validate = \think\Loader::validate('Sales');
                    $validate->scene('edit')->check($params);
                    $result = $row->allowField(true)->save($params);
                    if ($result === false) {
                        throw new \Exception(__('No rows were updated'));
                    }
                    Db::commit();
                } catch (\Exception $e) {
                    Db::rollback();
                    $this->error($e->getMessage());
                }
                $this->success();
            }
            $this->error(__('Parameter %s can not be empty', ''));
        }
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 删除
     */
    public function del($ids = null)
    {
        if (!$this->request->isPost()) {
            $this->error(__('Invalid parameters'));
        }
        $ids = $ids ?: $this->request->post('ids');
        if (empty($ids)) {
            $this->error(__('Parameter %s can not be empty', 'ids'));
        }
        $pk = $this->model->getPk();
        $list = $this->model->where($pk, 'in', $ids)->select();
        $count = 0;
        Db::startTrans();
        try {
            foreach ($list as $item) {
                $this->checkSalesAccess($item);
                if (Channel::where('sales_id', $item->id)->count() > 0) {
                    throw new \Exception(__('Cannot delete sales with associated channels'));
                }
                if ((int)$item->order_count > 0) {
                    throw new \Exception(__('Cannot delete sales with associated orders'));
                }
                SalesToken::where('sales_id', $item->id)->delete();
                $count += $item->delete();
            }
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            $this->error($e->getMessage());
        }
        if ($count) {
            $this->success();
        }
        $this->error(__('No rows were deleted'));
    }

    /**
     * 重置密码
     */
    public function resetpwd($ids = null)
    {
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $this->checkSalesAccess($row);
        if ($this->request->isPost()) {
            $this->token();
            $password = $this->request->post('password', '', null);
            if (!Validate::is($password, '\S{6,30}')) {
                $this->error(__('Please input correct password'));
            }
            $row->password = $password;
            $row->save();
            SalesToken::where('sales_id', $row->id)->delete();
            $this->success();
        }
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 渠道明细
     */
    public function channels($ids = null)
    {
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $this->checkSalesAccess($row);
        $this->assignconfig('sales_id', (int)$row->id);
        $this->view->assign('row', $row);
        return $this->view->fetch();
    }

    /**
     * 预处理保存参数
     */
    protected function prepareSaveParams($params)
    {
        $params = $this->preExcludeFields($params);
        if ($this->isFranchiseeLogin()) {
            $params['owner_type'] = 'franchisee';
            $params['franchisee_id'] = $this->getFranchiseeId();
        } else {
            if (($params['owner_type'] ?? '') === 'platform') {
                $params['franchisee_id'] = 0;
            } elseif (empty($params['franchisee_id'])) {
                throw new \Exception(__('Please select franchisee'));
            }
        }
        return $params;
    }

    /**
     * 校验销售数据访问权限
     */
    protected function checkSalesAccess($row)
    {
        if ($this->isFranchiseeLogin() && (int)$row['franchisee_id'] !== $this->getFranchiseeId()) {
            $this->error(__('You have no permission'));
        }
    }
}
