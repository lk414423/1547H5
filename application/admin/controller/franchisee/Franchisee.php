<?php

declare(strict_types=1);

namespace app\admin\controller\franchisee;

use app\admin\library\FranchiseeService;
use app\admin\library\traits\FranchiseeScope;
use app\common\controller\Backend;
use app\common\model\Franchisee as FranchiseeModel;
use think\Db;
use think\Validate;

/**
 * 加盟商管理
 *
 * @icon fa fa-building-o
 */
class Franchisee extends Backend
{
    use FranchiseeScope;

    protected $model = null;

    protected $searchFields = 'id,name,username,contact,mobile';

    protected $excludeFields = ['balance', 'order_count', 'sales_amount', 'admin_id'];

    public function _initialize()
    {
        parent::_initialize();
        FranchiseeService::ensureSchema();
        $this->model = new \app\admin\model\Franchisee;
        $this->view->assign('statusList', $this->model->getStatusList());
        $this->view->assign('isFranchisee', $this->isFranchiseeLogin());
    }

    /**
     * 查看
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $query = $this->model->where($where);
            if ($this->isFranchiseeLogin()) {
                $query->where('id', $this->getFranchiseeId());
            }
            $list = $query->order($sort, $order)->paginate($limit);
            foreach ($list as $item) {
                $item->hidden(['password', 'salt']);
            }
            $result = ['total' => $list->total(), 'rows' => $list->items()];
            return json($result);
        }
        return $this->view->fetch();
    }

    /**
     * 添加
     */
    public function add()
    {
        $this->denyFranchiseeAction();
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a');
            if ($params) {
                $params = $this->preExcludeFields($params);
                if (!Validate::is($params['password'] ?? '', '\S{6,30}')) {
                    $this->error(__('Please input correct password'));
                }
                if (!FranchiseeService::checkUsernameAvailable($params['username'])) {
                    $this->error(__('Username already exists'));
                }
                Db::startTrans();
                try {
                    $validate = \think\Loader::validate('Franchisee');
                    $validate->scene('add')->check($params);
                    $plainPassword = $params['password'];
                    $result = $this->model->allowField(true)->save($params);
                    if ($result === false) {
                        throw new \Exception(__('No rows were inserted'));
                    }
                    FranchiseeService::syncAdmin($this->model, $plainPassword);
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
        if ($this->isFranchiseeLogin()) {
            $ids = $this->getFranchiseeId();
        }
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        $this->checkFranchiseeAccess($row);
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a');
            if ($params) {
                $params = $this->preExcludeFields($params);
                if ($this->isFranchiseeLogin()) {
                    unset($params['username'], $params['status']);
                }
                $plainPassword = null;
                if (!empty($params['password'])) {
                    if (!Validate::is($params['password'], '\S{6,30}')) {
                        $this->error(__('Please input correct password'));
                    }
                    $plainPassword = $params['password'];
                } else {
                    unset($params['password']);
                }
                if (!$this->isFranchiseeLogin()) {
                    if (!FranchiseeService::checkUsernameAvailable($params['username'], FranchiseeService::getLinkedAdminId((int)$row->id), (int)$row->id)) {
                        $this->error(__('Username already exists'));
                    }
                }
                Db::startTrans();
                try {
                    if ($this->isFranchiseeLogin()) {
                        $validate = \think\Loader::validate('Franchisee');
                        $validate->rule([
                            'name'    => 'require|max:100',
                            'contact' => 'require|max:50',
                            'mobile'  => 'require|regex:1[3-9]\d{9}',
                        ])->check($params);
                    } else {
                        $validate = \think\Loader::validate('Franchisee');
                        $validate->rule([
                            'name'     => 'require|max:100',
                            'username' => 'require|regex:\w{3,30}|unique:franchisee,username,' . $row->id,
                            'contact'  => 'require|max:50',
                            'mobile'   => 'require|regex:1[3-9]\d{9}',
                        ])->check($params);
                    }
                    $result = $row->allowField(true)->save($params);
                    if ($result === false) {
                        throw new \Exception(__('No rows were updated'));
                    }
                    $row = $this->model->get($row->id);
                    FranchiseeService::syncAdmin($row, $plainPassword);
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
        $this->view->assign('isFranchisee', $this->isFranchiseeLogin());
        return $this->view->fetch();
    }

    /**
     * 删除
     */
    public function del($ids = null)
    {
        $this->denyFranchiseeAction();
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
                FranchiseeService::deleteAdmin($item);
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
     * 余额变动（充值/扣减）
     */
    public function balance($ids = null)
    {
        $this->denyFranchiseeAction();
        $row = $this->model->get($ids);
        if (!$row) {
            $this->error(__('No Results were found'));
        }
        if ($this->request->isPost()) {
            $this->token();
            $params = $this->request->post('row/a');
            $type = $params['type'] ?? '';
            $money = isset($params['money']) ? (float)$params['money'] : 0;
            $reason = trim($params['reason'] ?? '');

            if (!in_array($type, ['recharge', 'deduct'], true)) {
                $this->error(__('Please select balance change type'));
            }
            if ($money <= 0) {
                $this->error(__('Amount must be greater than 0'));
            }
            if ($reason === '') {
                $this->error(__('Please fill in change reason'));
            }

            $changeMoney = $type === 'recharge' ? $money : -$money;
            try {
                FranchiseeModel::balance(
                    $changeMoney,
                    (int)$row->id,
                    $reason,
                    $type,
                    (int)$this->auth->id,
                    (string)$this->auth->username
                );
            } catch (\Exception $e) {
                $this->error($e->getMessage());
            }
            $this->success();
        }
        $this->view->assign('row', $row);
        $this->view->assign('typeList', (new \app\admin\model\FranchiseeBalanceLog())->getTypeList());
        return $this->view->fetch();
    }
}
