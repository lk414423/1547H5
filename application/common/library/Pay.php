<?php

namespace app\common\library;

use Alipay\EasySDK\Kernel\Config;
use Alipay\EasySDK\Kernel\Factory;
use Alipay\EasySDK\Kernel\Util\ResponseChecker;
use app\api\controller\Shop;
use app\common\controller\Api;
use app\common\logic\MessageLogic;
use app\common\model\Ann;
use app\common\model\circle\Join;
use app\common\model\goods\Goods as GoodsGoods;
use app\common\model\order\Tirba;
use app\common\model\order\Vip;
use app\common\model\order\Wx;
use app\common\model\shop\Cabinet;
use app\common\model\shop\Goods;
use app\common\model\shop\Order;
use app\common\model\shop\Shop as ShopShop;
use app\common\model\User;
use app\common\model\user\Circle;
use app\common\model\user\Tirba as UserTirba;
use GuzzleHttp\Client;
use think\Db;
use think\Exception;
use think\Log;
use Throwable;

/**
 * 统一支付接口
 */
class Pay extends Api
{
    protected $noNeedLogin = ['*'];
    protected $noNeedRight = ['*'];
    protected $config;
    /**
     * 封装统一支付方法
     *
     */
    public static function pay($id, $user, $attach = 'order')
    {

        Db::startTrans();
        try {
            switch ($attach) {
                case 'order':
                    // $order = Order::get($id);
                    break;
            }
            // if ($order->pay_fee <= 0) {
            //     $attach = $attach . 'Fulfillment';
            //     Pay::$attach($order->sn);
            // } else {
            //     $result = Pay::wechatPay($order, $user['openid'], $attach);
            // }
            // $order->save();
            Db::commit();
        } catch (\Exception $e) {
            Db::rollback();
            exception($e->getMessage());
        }
        return isset($result) ? $result : '';
    }


    //小程序&公众号支付
    public static function wechatPay($order, $openid, $attach = 'order')
    {
        $out_trade_no = $order['sn'];
        $money = $order['pay_fee'];

        if (empty($out_trade_no)) {
            exception('缺少参数order_sn');
        }
        // 官方提供网址
        $url = "https://api.mch.weixin.qq.com/v3/pay/transactions/jsapi";
        $urlarr = parse_url($url); //拆解为：[scheme=>https,host=>api.mch.weixin.qq.com,path=>/v3/pay/transactions/native]
        $time = time(); //时间戳
        $noncestr = self::getNonceStr();
        $appid = config('wechat.min_app_id'); //appID
        $mchid = config('wechat.mchid'); //商户ID
        $xlid = config('wechat.xlid'); //证书序列号

        $data['appid'] = $appid;
        $data['mchid'] = $mchid;
        $data['attach'] = $attach;
        $data['description'] = '商品描述'; //商品描述
        $data['out_trade_no'] = $out_trade_no; //订单编号，订单号在微信支付里是唯一的
        $data['notify_url'] = cdnurl("/api/notify/wechatNotify", request()->domain()); //需根据自己的情况修改回调接口，也可以为空
        $data['amount']['total'] = round($money * 100, 0); //金额 单位 分
        $data['scene_info']['payer_client_ip'] = $_SERVER["REMOTE_ADDR"];; //场景ip
        $data['payer']['openid'] = $openid; //openid
        $array = json_encode($data, JSON_UNESCAPED_UNICODE);
        //签名，包含了$data数据、微信指定地址、随机数和时间
        $key = self::getSign($array, $urlarr['path'], $noncestr, $time);
        $token = sprintf('mchid="%s",serial_no="%s",nonce_str="%s",timestamp="%d",signature="%s"', $mchid, $xlid, $noncestr, $time, $key);
        //头部信息
        $header = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent:*/*',
            'Authorization: WECHATPAY2-SHA256-RSA2048 ' . $token
        );
        $res = self::curl_post_https($url, $array, $header);
        $res = json_decode($res, true);
        if (!isset($res['prepay_id'])) {
            exception($res['message']);
        }
        $prepay_id = $res['prepay_id'];
        $paySign = self::getWechartSign($appid, $time, $noncestr, 'prepay_id=' . $prepay_id);
        $payData = [
            'timeStamp' => (string) $time,
            'nonceStr' => $noncestr,
            'package' => 'prepay_id=' . $prepay_id,
            'signType' => 'RSA',
            'paySign' => $paySign,
            'appid' => $appid,
        ];
        return $payData;
    }
    //微信Native支付
    public static function wechatNativePay($sn, $pay_fee, $attach = 'order')
    {
        $out_trade_no = $sn;
        $money = $pay_fee;

        if (empty($out_trade_no)) {
            exception('缺少参数order_sn');
        }
        // 官方提供网址
        $url = "https://api.mch.weixin.qq.com/v3/pay/transactions/native";
        $urlarr = parse_url($url); //拆解为：[scheme=>https,host=>api.mch.weixin.qq.com,path=>/v3/pay/transactions/native]
        $time = time(); //时间戳
        $noncestr = self::getNonceStr();
        $appid = config('wechat.min_app_id'); //appID
        $mchid = config('wechat.mchid'); //商户ID
        $xlid = config('wechat.xlid'); //证书序列号

        $data['appid'] = $appid;
        $data['mchid'] = $mchid;
        $data['attach'] = $attach;
        $data['description'] = '商品描述'; //商品描述
        $data['out_trade_no'] = $out_trade_no; //订单编号，订单号在微信支付里是唯一的
        $data['notify_url'] = "https://yingtuyi.cn/api/notify/wechatNotify"; //需根据自己的情况修改回调接口，也可以为空
        $data['amount']['total'] = round($money * 100, 0); //金额 单位 分
        $data['scene_info']['payer_client_ip'] = $_SERVER["REMOTE_ADDR"];; //场景ip
        // $data['payer']['openid'] = $openid; //openid
        $array = json_encode($data, JSON_UNESCAPED_UNICODE);
        //签名，包含了$data数据、微信指定地址、随机数和时间
        $key = self::getSign($array, $urlarr['path'], $noncestr, $time);
        $token = sprintf('mchid="%s",serial_no="%s",nonce_str="%s",timestamp="%d",signature="%s"', $mchid, $xlid, $noncestr, $time, $key);
        //头部信息
        $header = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent:*/*',
            'Authorization: WECHATPAY2-SHA256-RSA2048 ' . $token
        );
        $res = self::curl_post_https($url, $array, $header);
        return json_decode($res, true);
    }
    // php -f D:\phpstudy_pro\WWW\1255\vendor\wechatpay\wechatpay\bin\CertificateDownloader.php -- -k QbyyrkXYWbwSVT3kw3FwBj1xv9b8rLLu -m 1586569011 -f C:\Users\Administrator\Desktop\1586569011_20230628_cert\apiclient_key.pem -s 63005C1EB8FE15AF1EA278F9C3F774D168929FCD -o C:\Users\Administrator\Desktop\1586569011_20230628_cert\
    // 0 1 * * *  /usr/bin/php /www/wwwroot/1214test.ciyuantiaoyue.com/1214-3.0/public/index.php /addons/crontab/autotask/index     //微信app支付
    private static function wechatAppPay($order, $attach)
    {
        $wechat = new Wechat('wechatPay');

        // 统一下单参数
        $order = [
            'body' => '商品描述',
            'attach' => $attach,
            'out_trade_no' => $order['sn'], // 商户订单号
            'notify_url' => cdnurl('/api/notify/wechatNotify', request()->domain()), // 回调地址
            'total_fee' => intval($order['pay_fee'] * 100),                     // 金额（单位：分）
            'trade_type' => 'APP',                  // 指定为 APP 支付
        ];

        $result = $wechat->order($order);

        if ($result['return_code'] === 'SUCCESS' && $result['result_code'] === 'SUCCESS') {
            // 生成 App 支付参数
            return $wechat->jssdk()->appConfig($result['prepay_id']);
        } else {
            // return json(['code' => 500, 'msg' => '支付失败：' . $result['err_code_des']]);
            exception($result['err_code_des']);
        }
    }
    private static function wechatAppPay($order, $attach)
    {
        $out_trade_no = $order['sn'];
        $money = $order['pay_fee'];

        if (empty($out_trade_no)) {
            exception('缺少参数order_sn');
        }
        // 官方提供网址
        $url = "https://api.mch.weixin.qq.com/v3/pay/transactions/app";
        $urlarr = parse_url($url); //拆解为：[scheme=>https,host=>api.mch.weixin.qq.com,path=>/v3/pay/transactions/native]
        $time = time(); //时间戳
        $noncestr = self::getNonceStr();
        $appid = config('wechat.app_id'); //appID
        $mchid = config('wechat.mchid'); //商户ID
        $xlid = config('wechat.xlid'); //证书序列号
        $data = array();
        $data['appid'] = $appid;
        $data['mchid'] = $mchid;
        $data['attach'] = $attach;
        $data['description'] = '商品描述'; //商品描述
        $data['out_trade_no'] = $out_trade_no; //订单编号，订单号在微信支付里是唯一的
        $data['notify_url'] = cdnurl('/api/notify/wechatNotify', true); //需根据自己的情况修改回调接口，也可以为空
        $data['amount']['total'] = $money * 100; //金额 单位 分
        $data['scene_info']['payer_client_ip'] = $_SERVER["REMOTE_ADDR"];; //场景ip
        // $data['payer']['openid'] = $openid; //app支付不需要openid
        $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        //签名，包含了$data数据、微信指定地址、随机数和时间
        $key = self::getSign($data, $urlarr['path'], $noncestr, $time);
        $token = sprintf('mchid="%s",serial_no="%s",nonce_str="%s",timestamp="%d",signature="%s"', $mchid, $xlid, $noncestr, $time, $key);
        //头部信息
        $header = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent:*/*',
            'Authorization: WECHATPAY2-SHA256-RSA2048 ' . $token
        );
        //向微信接口地址提交json格式的$data和header的头部信息，得到返回值
        $res = self::curl_post_https($url, $data, $header);

        $result = json_decode($res, true);

        if (!isset($result['prepay_id'])) {
            exception($result['message']);
        }
        $prepay_id = $result['prepay_id'];
        $paySign = self::getWechartSign($appid, $time, $noncestr, $prepay_id);
        $payData = [
            'appid' => $appid,
            'partnerid' => $mchid,
            'prepayid' => $prepay_id,
            'package' => "Sign=WXPay",
            'noncestr' => $noncestr,
            'timestamp' => (string) $time,
            'sign' => $paySign
        ];
        return $payData;
    }

    //订单支付成功
    public static function orderFulfillment($sn, $transaction_id = null)
    {
        $time = time();
        Db::startTrans();
        try {
            $order = Order::get(['sn' => $sn, 'status' => '0']);
            if ($order) {
                $order->status = 10;
                $order->paytime = $time;
                $order->allowField(true)->save();
                $product = GoodsGoods::get($order->goods_id);
                $product->setInc('sale');
                $shop = ShopShop::get($order->shop_id);
                if ($product['commission_rate']) {
                    $commisson = bcsub($order->pay_fee, $order->pay_fee * ($product['commission_rate'] / 100), 2);
                    User::money($commisson, $shop->uid, '出售商品', ['source' => $order->user_id, 'sn' => $order->sn]);
                }
                $goods = Goods::where('c_id', $order->c_id)->where('goods_id', $order->goods_id)->where('has_something', 1)->find();
                if (!$goods) {
                    Log::error($order->sn . '开柜异常');
                } else {
                    $client = new Client();
                    $client->request('POST', 'http://127.0.0.1:11524/api/sendMessage', [
                        'json' => [
                            'device' => $goods->manager_id,
                            'command' => 'open_door',
                            'doors' => [$goods->door]
                        ],
                        'headers' => [
                            'Content-Type' => 'application/json',
                        ],
                    ]);
                    $goods->has_something = 0;
                    $goods->save();
                }
                $user = User::get($order['user_id']);
                $msg = "{$user['nickname']}在平台下单{$order['pay_fee']}元";
                Ann::create([
                    'type' => 2,
                    'intro' => $msg,
                ]);
            }
            Db::commit();
        } catch (\Exception | Exception | Throwable $e) {
            Db::rollback();
            Log::error('支付异常' . var_export($e, 1));
            exception($e->getMessage());
        }
    }

    //获取随机字符串
    public static function getNonceStr()
    {
        $strs = "QWERTYUIOPASDFGHJKLZXCVBNM1234567890";
        $name = substr(str_shuffle($strs), mt_rand(0, strlen($strs) - 11), 32);
        return $name;
    }

    //微信支付签名
    public static function getSign($data, $url, $randstr = '', $time = '')
    {
        $str = "POST" . "\n" . $url . "\n" . $time . "\n" . $randstr . "\n" . $data . "\n";
        $key = file_get_contents(ROOT_PATH . str_replace('/', DS, substr('/application/certs/apiclient_key.pem', 1))); //在商户平台下载的秘钥,读取到变量
        $str = self::getSha256WithRSA($str, $key);
        return $str;
    }

    //调起支付的签名
    public static function getWechartSign($appid, $timeStamp, $noncestr, $prepay_id)
    {
        $str = $appid . "\n" . $timeStamp . "\n" . $noncestr . "\n" . $prepay_id . "\n";
        $key = file_get_contents(ROOT_PATH . str_replace('/', DS, substr('/application/certs/apiclient_key.pem', 1))); //在商户平台下载的秘钥,读取到变量
        $str = self::getSha256WithRSA($str, $key);
        return $str;
    }

    //加密
    public static function getSha256WithRSA($content, $privateKey)
    {
        $binary_signature = "";
        $algo = "SHA256";
        openssl_sign($content, $binary_signature, $privateKey, $algo);
        $sign = base64_encode($binary_signature);
        return $sign;
    }

    /* PHP CURL HTTPS POST */
    public static function curl_post_https($url, $data, $header)
    { // 模拟提交数据函数
        $curl = curl_init(); // 启动一个CURL会话
        curl_setopt($curl, CURLOPT_URL, $url); // 要访问的地址
        curl_setopt($curl, CURLOPT_SSL_VERIFYPEER, 0); // 对认证证书来源的检查
        curl_setopt($curl, CURLOPT_SSL_VERIFYHOST, 0); // 从证书中检查SSL加密算法是否存在，如果出错则修改为0，默认为1
        curl_setopt($curl, CURLOPT_USERAGENT, $_SERVER['HTTP_USER_AGENT']); // 模拟用户使用的浏览器
        curl_setopt($curl, CURLOPT_FOLLOWLOCATION, 1); // 使用自动跳转
        curl_setopt($curl, CURLOPT_AUTOREFERER, 1); // 自动设置Referer
        curl_setopt($curl, CURLOPT_POST, 1); // 发送一个常规的Post请求
        curl_setopt($curl, CURLOPT_POSTFIELDS, $data); // Post提交的数据包
        curl_setopt($curl, CURLOPT_TIMEOUT, 30); // 设置超时限制防止死循环
        curl_setopt($curl, CURLOPT_HEADER, 0); // 显示返回的Header区域内容
        curl_setopt($curl, CURLOPT_RETURNTRANSFER, 1); // 获取的信息以文件流的形式返回
        curl_setopt($curl, CURLOPT_HTTPHEADER, $header);
        $tmpInfo = curl_exec($curl); // 执行操作
        if (curl_errno($curl)) {
            echo 'Errno' . curl_error($curl); //捕抓异常
        }
        curl_close($curl); // 关闭CURL会话
        return $tmpInfo; // 返回数据，json格式
    }

    //退款
    public static function refund($refund_fee, $total_fee, $out_refund_no, $out_trade_no)
    {
        //商户订单号,微信生成的退款订单号 二选一即可
        $time = time();
        $refundData = [
            'out_refund_no' => $out_refund_no, //退款编号
            'reason' => '商品退款',
            'notify_url' => cdnurl('/api/notify/refundNotify', true),
            'funds_account' => 'AVAILABLE',
            'amount' => [
                'refund' => (float) bcmul($refund_fee, 100, 0), //退款标价金额，单位为分，可以做部分退款
                'total' => (float) bcmul($total_fee, 100, 0), //订单总金额，单位为分
                'currency' => 'CNY'
            ]
        ];
        $refundData['out_trade_no'] = $out_trade_no;
        $url = 'https://api.mch.weixin.qq.com/v3/refund/domestic/refunds';
        $urlarr = parse_url($url); //拆解为：[scheme=>https,host=>api.mch.weixin.qq.com,path=>/v3/pay/transactions/native]
        $mchid = config('wechat.mchid'); //商户ID
        $xlid = config('wechat.xlid'); //证书序列号
        $refundData = json_encode($refundData);
        $nonce = self::getNonceStr();
        $key = self::getSign($refundData, $urlarr['path'], $nonce, $time);
        $token = sprintf('mchid="%s",serial_no="%s",nonce_str="%s",timestamp="%d",signature="%s"', $mchid, $xlid, $nonce, $time, $key);
        $header = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent:*/*',
            'Authorization: WECHATPAY2-SHA256-RSA2048 ' . $token
        );

        $res = self::curl_post_https($url, $refundData, $header);
        $res_array = json_decode($res, true);
        if (isset($res_array['status']) && ($res_array['status'] == 'PROCESSING' || $res_array['status'] == 'SUCCESS') && isset($res_array['status'])) {
            return true;
        } else {
            exception($res_array['message']);
        }
    }

    //商家付款到零钱
    public static function batches($out_batch_no, $total_amount, $openid)
    {
        if (empty($out_batch_no)) {
            exception('缺少参数out_batch_no');
        }
        // 官方提供网址
        $url = "https://api.mch.weixin.qq.com/v3/transfer/batches";
        $urlarr = parse_url($url); //拆解为：[scheme=>https,host=>api.mch.weixin.qq.com,path=>/v3/pay/transactions/native]
        $time = time(); //时间戳
        $noncestr = self::getNonceStr();
        $appid = config('wechat.min_app_id'); //appID
        $mchid = config('wechat.mchid'); //商户ID
        $xlid = config('wechat.xlid'); //证书序列号
        $data = array();
        $data['appid'] = $appid;
        $data['out_batch_no'] = $out_batch_no; // 商户系统内部的商家批次单号，要求此参数只能由数字、大小写字母组成，在商户系统内部唯一
        $data['batch_name'] = '余额提现'; //该笔批量转账的名称
        $data['batch_remark'] = '余额提现'; //转账说明
        $data['total_amount'] = (int) round($total_amount * 100, 0);
        $data['total_num'] = 1;
        $data['transfer_detail_list'] = [];
        array_push($data['transfer_detail_list'], [
            'out_detail_no' => $out_batch_no,
            'transfer_amount' => (int) round($total_amount * 100, 0),
            'transfer_remark' => '余额提现',
            'openid' => $openid,
        ]);
        $data = json_encode($data, JSON_UNESCAPED_UNICODE);
        //签名，包含了$data数据、微信指定地址、随机数和时间
        $key = self::getSign($data, $urlarr['path'], $noncestr, $time);
        $token = sprintf('mchid="%s",serial_no="%s",nonce_str="%s",timestamp="%d",signature="%s"', $mchid, $xlid, $noncestr, $time, $key);
        //头部信息
        $header = array(
            'Accept: application/json',
            'Content-Type: application/json',
            'User-Agent:*/*',
            'Authorization: WECHATPAY2-SHA256-RSA2048 ' . $token
        );

        //向微信接口地址提交json格式的$data和header的头部信息，得到返回值
        $res = self::curl_post_https($url, $data, $header);
        $result = json_decode($res, true);
        if (isset($result['code'])) {
            return $result['message'];
        }
        return true;
    }
}
