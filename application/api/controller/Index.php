<?php

namespace app\api\controller;

use app\common\controller\Api;
use app\common\library\DateCodeService;

/**
 * 首页接口
 */
class Index extends Api
{
    protected $noNeedLogin = ['*'];
    protected $noNeedRight = ['*'];

    /**
     * 首页
     *
     */
    public function index()
    {
        $this->success('请求成功');
    }
    /**
     * @Author LK
     * @date: 2026-05-29 16:59:22
     * @ApiTitle (日期编号列表)
     * @ApiSummary (返回最近3天日期编号：今天、昨天、前天)
     * @ApiMethod (GET)
     * @ApiRoute (/api/index/datecode)
     * @ApiReturnParams (name="data.list", type="array", description="日期编号列表")
     * @ApiReturnParams (name="data.list[].date", type="string", description="日期 Y-m-d")
     * @ApiReturnParams (name="data.list[].code", type="string", description="8位日期编号")
     * @ApiReturnParams (name="data.list[].date_label", type="string", description="日期标签：今天/昨天/前天")
     * @ApiReturn ({
     *   "code": 1,
     *   "data": {
     *     "list": [
     *       {"date": "2026-05-29", "code": "38472910", "date_label": "今天"},
     *       {"date": "2026-05-28", "code": "10293847", "date_label": "昨天"},
     *       {"date": "2026-05-27", "code": "55667788", "date_label": "前天"}
     *     ]
     *   }
     * })
     */
    public function datecode()
    {
        $this->success('', [
            'list' => DateCodeService::getListForSales(),
        ]);
    }
}
