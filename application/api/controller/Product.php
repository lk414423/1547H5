<?php

declare(strict_types=1);

namespace app\api\controller;

use app\admin\model\Product as ProductModel;
use app\common\controller\Api;
use app\common\library\ProductService;

/**
 * 产品 H5 接口
 */
class Product extends Api
{
    protected $noNeedLogin = ['index', 'detail'];

    protected $noNeedRight = ['*'];

    /**
     * 产品列表
     *
     * @ApiTitle (产品列表)
     * @ApiSummary  (H5产品双列列表，返回缩略图与名称)
     * @ApiWeigh (100)
     * @ApiMethod (GET)
     * @ApiRoute (/api/product/index)
     * @ApiWeigh (10)
     * @ApiParams (name="page", type="integer", required=false, description="页码，默认1")
     * @ApiParams (name="limit", type="integer", required=false, description="每页条数，默认10，最大50")
     * @ApiParams (name="keyword", type="string", required=false, description="产品名称模糊搜索")
     * @ApiReturnParams (name="code", type="integer", sample="1")
     * @ApiReturnParams (name="msg", type="string", sample="")
     * @ApiReturnParams (name="data.total", type="integer", description="总记录数")
     * @ApiReturnParams (name="data.list", type="array", description="产品列表")
     * @ApiReturnParams (name="data.list[].id", type="integer", description="产品ID")
     * @ApiReturnParams (name="data.list[].name", type="string", description="产品名称")
     * @ApiReturnParams (name="data.list[].thumb", type="string", description="缩略图完整URL")
     * @ApiReturn ({
     *   "code": 1,
     *   "msg": "",
     *   "time": 1716969600,
     *   "data": {
     *     "total": 2,
     *     "list": [{"id": 1, "name": "产品名称", "thumb": "https://cdn.example.com/uploads/thumb.jpg"}]
     *   }
     * })
     */
    public function index()
    {
        $page = max(1, (int)$this->request->param('page', 1));
        $limit = min(50, max(1, (int)$this->request->param('limit', 10)));
        $keyword = trim($this->request->param('keyword', ''));

        $query = ProductModel::where('status', 'normal');
        if ($keyword !== '') {
            $query->where('name', 'like', '%' . $keyword . '%');
        }

        $list = $query->order('weigh desc,id desc')->paginate($limit, false, ['page' => $page]);
        $items = [];
        foreach ($list as $row) {
            $items[] = ProductService::getListItem($row);
        }

        $this->success('', [
            'total' => $list->total(),
            'list'  => $items,
        ]);
    }

    /**
     * 产品详情
     *
     * @ApiTitle (产品详情)
     * @ApiSummary  (H5产品详情页，含轮播图、富文本、合同及保险公司)
     * @ApiMethod (GET)
     * @ApiRoute (/api/product/detail)
     * @ApiWeigh (10)
     * @ApiParams (name="id", type="integer", required=true, description="产品ID")
     * @ApiReturnParams (name="data.product", type="object", description="产品详情")
     * @ApiReturnParams (name="data.product.id", type="integer", description="产品ID")
     * @ApiReturnParams (name="data.product.name", type="string", description="产品名称")
     * @ApiReturnParams (name="data.product.thumb", type="string", description="缩略图URL")
     * @ApiReturnParams (name="data.product.images", type="array", description="轮播图URL列表")
     * @ApiReturnParams (name="data.product.content", type="string", description="产品详情富文本HTML")
     * @ApiReturnParams (name="data.product.service_fee", type="string", description="合同服务费用")
     * @ApiReturnParams (name="data.product.contract", type="object", description="关联合同")
     * @ApiReturnParams (name="data.product.insurance_company", type="object", description="关联保险公司")
     * @ApiReturn ({
     *   "code": 1,
     *   "msg": "",
     *   "data": {
     *     "product": {
     *       "id": 1,
     *       "name": "产品名称",
     *       "thumb": "https://cdn.example.com/thumb.jpg",
     *       "images": ["https://cdn.example.com/1.jpg"],
     *       "content": "<p>详情</p>",
     *       "service_fee": "100.00",
     *       "contract": {"id": 1, "name": "合同A", "service_fee": "100.00"},
     *       "insurance_company": {"id": 1, "name": "某某保险"}
     *     }
     *   }
     * })
     */
    public function detail()
    {
        $id = (int)$this->request->param('id');
        if ($id <= 0) {
            $this->error(__('Invalid parameters'));
        }

        $product = ProductModel::with(['contract', 'insuranceCompany'])
            ->where('status', 'normal')
            ->find($id);
        if (!$product) {
            $this->error(__('No results were found'));
        }

        $this->success('', [
            'product' => ProductService::getDetail($product),
        ]);
    }
}
