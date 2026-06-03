<?php

namespace app\common\library;

use GuzzleHttp\Client;

/**
 * 快递类
 */
class Express
{
    //快递100授权码
    public $key = 'QvFTxBrq8711';
    //快递100查询公司编号
    public $customer = '0A360072B4ED5AFE45ABE2FC996C422C';
    public $params;
    public $url = 'https://poll.kuaidi100.com/poll/query.do';
    public function __construct($data)
    {
        $array = [
            'com' => $data['express_com'],             // 快递公司编码
            'num' => $data['express_no'],    // 快递单号
            'phone' => $data['consign_mobile'],    // 收货人电话

            'resultv2' => 1
        ];
        $json = json_encode($array);
        $this->params = [
            'form_params' =>
            [
                'customer' => $this->customer,
                'param' => $json,
                'sign' => strtoupper(md5($json . $this->key . $this->customer))
            ]
        ];
    }
    /**
     * Json方式 快递100查询订单物流轨迹
     * @param string $shipper
     * @param string $code
     * @return int|string
     */
    public function getOrderTracesByJson()
    {
        $result = new client();
        $result = $result->post($this->url, $this->params);
        $body = $result->getBody()->getContents();
        // 第二个参数为true，表示格式化输出json
        $data = json_decode($body, true);
        return $data;
    }
}
