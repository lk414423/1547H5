<?php

declare(strict_types=1);

namespace app\admin\controller\date;

use app\common\controller\Backend;
use app\common\library\DateCodeService;

/**
 * 日期编号管理
 *
 * @icon fa fa-calendar-check-o
 */
class Code extends Backend
{
    protected $model = null;

    protected $searchFields = 'id,code';

    protected $noNeedRight = [];

    public function _initialize()
    {
        parent::_initialize();
        DateCodeService::ensureSchema();
        $this->model = new \app\admin\model\DateCode;
    }

    /**
     * 查看全部日期编号
     */
    public function index()
    {
        $this->request->filter(['strip_tags', 'trim']);
        if ($this->request->isAjax()) {
            if ($this->request->request('keyField')) {
                return $this->selectpage();
            }
            list($where, $sort, $order, $offset, $limit) = $this->buildparams();
            $list = $this->model
                ->where($where)
                ->order($sort ?: 'code_date', $order ?: 'desc')
                ->paginate($limit);
            $result = ['total' => $list->total(), 'rows' => $list->items()];
            return json($result);
        }
        return $this->view->fetch();
    }
}
