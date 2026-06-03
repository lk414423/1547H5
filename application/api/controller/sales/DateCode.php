<?php

declare(strict_types=1);

namespace app\api\controller\sales;

use app\common\controller\SalesApi;
use app\common\library\DateCodeService;

/**
 * 销售 H5 - 日期编号
 */
class DateCode extends SalesApi
{
    /**
     * 日期编号列表（仅今天、昨天、前天）
     *
     * @ApiTitle (销售-日期编号)
     * @ApiSummary  (返回最近3天的日期编号，每天8位随机数字且全局唯一)
     * @ApiMethod (GET)
     * @ApiRoute (/api/sales.datecode/index)
     * @ApiWeigh (10)
     * @ApiHeaders (name=Token, type=string, required=true, description="销售登录Token")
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
    public function index()
    {
        $this->success('', [
            'list' => DateCodeService::getListForSales(),
        ]);
    }
}
