# 1547H5 API 接口文档

> 版本：v1.0  
> 更新日期：2026-05-29  
> 基础路径：`/api`（示例：`https://your-domain.com/api/product/index`）

---

## 一、通用说明

### 1.1 请求格式

- 默认 `Content-Type: application/x-www-form-urlencoded` 或 `multipart/form-data`
- POST 接口参数放在 Body 中
- GET 接口参数放在 Query String 中

### 1.2 统一响应结构

```json
{
  "code": 1,
  "msg": "提示信息",
  "time": 1716969600,
  "data": {}
}
```

| 字段 | 类型 | 说明 |
|------|------|------|
| code | int | `1` 成功，`0` 业务失败；未登录时可能为 `401` |
| msg | string | 提示文案 |
| time | int | 服务器 Unix 时间戳 |
| data | object/array/null | 业务数据 |

### 1.3 认证方式

销售端、渠道端 H5 接口登录成功后，后续请求需携带 Token：

| 方式 | 示例 |
|------|------|
| HTTP Header（推荐） | `Token: xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx` |
| 请求参数 | `?token=xxxxxxxx` |

- 销售 Token 有效期：30 天（2592000 秒）
- 渠道支持 H5 / PC 多端同时在线（各端独立 Token）
- 账号被禁用（`status=hidden`）后 Token 失效

### 1.4 路由规则（ThinkPHP 5）

| 控制器文件 | 访问路径示例 |
|------------|--------------|
| `api/controller/Product.php` | `/api/product/index` |
| `api/controller/Sales.php` | `/api/sales/login` |
| `api/controller/sales/Order.php` | `/api/sales.order/index` |
| `api/controller/sales/Channel.php` | `/api/sales.channel/index` |
| `api/controller/sales/Commission.php` | `/api/sales.commission/summary` |
| `api/controller/sales/Bankcard.php` | `/api/sales.bankcard/index` |
| `api/controller/Channel.php` | `/api/channel/login` |
| `api/controller/channel/Commission.php` | `/api/channel.commission/summary` |

---

## 二、产品接口（公开）

> 无需登录

### 2.1 产品列表

**接口地址**：`GET /api/product/index`

**说明**：H5 产品列表页，双列卡片展示缩略图与名称。

**请求参数**：

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| page | int | 否 | 页码，默认 1 |
| limit | int | 否 | 每页条数，默认 10，最大 50 |
| keyword | string | 否 | 产品名称模糊搜索 |

**响应示例**：

```json
{
  "code": 1,
  "msg": "",
  "time": 1716969600,
  "data": {
    "total": 2,
    "list": [
      {
        "id": 1,
        "name": "产品名称",
        "thumb": "https://cdn.example.com/uploads/20260529/abc.jpg"
      }
    ]
  }
}
```

---

### 2.2 产品详情

**接口地址**：`GET /api/product/detail`

**说明**：H5 产品详情页，含轮播图、富文本详情、合同及保险公司信息。

**请求参数**：

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 产品 ID |

**响应示例**：

```json
{
  "code": 1,
  "msg": "",
  "time": 1716969600,
  "data": {
    "product": {
      "id": 1,
      "name": "产品名称",
      "thumb": "https://cdn.example.com/uploads/thumb.jpg",
      "images": [
        "https://cdn.example.com/uploads/1.jpg",
        "https://cdn.example.com/uploads/2.jpg"
      ],
      "content": "<p>产品详情富文本 HTML</p>",
      "service_fee": "100.00",
      "contract": {
        "id": 1,
        "name": "服务合同A",
        "service_fee": "100.00"
      },
      "insurance_company": {
        "id": 1,
        "name": "某某保险公司"
      }
    }
  }
}
```

**说明**：
- 仅返回 `status=normal` 的产品
- 轮播图为空时，自动使用缩略图作为单张轮播
- 图片 URL 已拼接 CDN 完整地址

---

## 三、销售 H5 接口

### 3.1 登录

**接口地址**：`POST /api/sales/login`  
**认证**：不需要

**请求参数**：

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| account | string | 是 | 销售账号 |
| password | string | 是 | 登录密码 |

**响应示例**：

```json
{
  "code": 1,
  "msg": "登录成功",
  "data": {
    "salesinfo": {
      "id": 1,
      "username": "sales001",
      "name": "张三",
      "job_no": "S001",
      "commission_rate": "10.00",
      "owner_type": "platform",
      "franchisee_id": 0,
      "status": "normal",
      "channel_count": 3,
      "order_count": 10,
      "sales_amount": "50000.00",
      "remain_commission": "1200.00",
      "total_commission": "5000.00",
      "withdrawn_commission": "3800.00",
      "pending_withdraw": "0.00",
      "token": "uuid-token-string"
    }
  }
}
```

---

### 3.2 退出登录

**接口地址**：`POST /api/sales/logout`  
**认证**：需要 Token

---

### 3.3 个人资料

**接口地址**：`GET /api/sales/profile`  
**认证**：需要 Token

**响应**：同登录接口 `salesinfo` 结构（含最新统计数据）

---

### 3.4 工作台

**接口地址**：`GET /api/sales/dashboard`  
**认证**：需要 Token

**响应示例**：

```json
{
  "code": 1,
  "data": {
    "profile": { "id": 1, "username": "sales001", "..." : "..." },
    "today_orders": 2,
    "today_amount": "1500.00",
    "pending_orders": 1
  }
}
```

---

### 3.5 修改密码

**接口地址**：`POST /api/sales/changepwd`  
**认证**：需要 Token

**请求参数**：

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| oldpassword | string | 是 | 原密码 |
| newpassword | string | 是 | 新密码，6-30 位非空白字符 |

**说明**：修改成功后当前 Token 失效，需重新登录。

---

## 四、销售 - 渠道管理

> 以下接口均需销售 Token。渠道账号由后台创建，销售端仅查看旗下渠道数据。

### 4.1 渠道列表

**接口地址**：`GET /api/sales.channel/index`

**说明**：H5 渠道管理页，顶部汇总 + 渠道卡片列表。

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| page | int | 否 | 页码，默认 1 |
| limit | int | 否 | 每页条数，默认 10，最大 50 |
| keyword | string | 否 | 搜索渠道名称/账号/工号 |

**响应示例**：

```json
{
  "code": 1,
  "data": {
    "summary": {
      "channel_count": 4,
      "total_commission": "10902.00"
    },
    "total": 4,
    "list": [
      {
        "id": 1,
        "name": "渠道名称",
        "username": "channel001",
        "job_no": "C001",
        "commission_amount": "2989.00",
        "order_count": 10,
        "sales_amount": "22930.00",
        "commission_rate": "8.00",
        "status": "normal"
      }
    ]
  }
}
```

| 列表字段 | 说明 |
|----------|------|
| name | 渠道名称 |
| username | 渠道账号 |
| commission_amount | 渠道总获得佣金 |
| order_count | 总成交订单数 |
| sales_amount | 销售额 |

| 汇总字段 | 说明 |
|----------|------|
| channel_count | 渠道总数（与搜索条件一致） |
| total_commission | 总佣金（旗下渠道 total_commission 之和） |

---

### 4.2 渠道详情

**接口地址**：`GET /api/sales.channel/detail`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 渠道 ID |

**响应**：返回渠道完整统计信息（不含密码等敏感字段）。

---

## 五、销售 - 订单

### 5.1 订单列表

**接口地址**：`GET /api/sales.order/index`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| page | int | 否 | 页码 |
| limit | int | 否 | 每页条数 |
| status | string | 否 | 订单状态：`pending`/`approved`/`payment_confirmed`/`rejected`/`refunded` |
| channel_id | int | 否 | 按渠道筛选 |

**订单 status 枚举**：

| 值 | 说明 |
|----|------|
| pending | 待审核 |
| approved | 已通过（待财务确认收款） |
| payment_confirmed | 财务确认收款 |
| rejected | 未通过 |
| refunded | 已退单 |

---

### 5.2 订单详情

**接口地址**：`GET /api/sales.order/detail`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 订单 ID |

---

### 5.3 订单状态统计

**接口地址**：`GET /api/sales.order/stat`

**响应示例**：

```json
{
  "code": 1,
  "data": {
    "stat": {
      "pending": 1,
      "approved": 1,
      "payment_confirmed": 2,
      "rejected": 1,
      "refunded": 0
    }
  }
}
```

---

## 六、销售 - 佣金与提现

### 6.1 佣金概览

**接口地址**：`GET /api/sales.commission/summary`

**说明**：佣金明细页顶部汇总。订单数、销售额按**订单付款时间**统计；剩余/冻结/已提现为账户实时余额。

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| product_id | int | 否 | 产品 ID，0 为全部 |
| start_date | string | 否 | 开始日期 `Y-m-d` |
| end_date | string | 否 | 结束日期 `Y-m-d` |

**响应字段**：

| 字段 | 说明 |
|------|------|
| order_count | 订单数（筛选范围内） |
| sales_amount | 销售额（筛选范围内） |
| remain_commission | 剩余佣金 |
| total_commission | 总佣金（无筛选为账户累计，有筛选为期间获得佣金） |
| withdrawn_commission | 已提现佣金 |
| frozen_commission | 冻结佣金（不可提现） |
| pending_withdraw | 待审核提现金额 |
| available_withdraw | 可提现金额 |
| commission_rate | 销售默认佣金比例(%) |

---

### 6.2 佣金产品筛选

**接口地址**：`GET /api/sales.commission/products`

**响应**：`list` 数组，首项 `{id:0,name:"全部产品"}`，其余为有关联订单/佣金记录的产品。

---

### 6.3 佣金明细

**接口地址**：`GET /api/sales.commission/log`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| page | int | 否 | 页码 |
| limit | int | 否 | 每页条数 |
| type | string | 否 | `earn`/`withdraw`/`deduct`/`refund` |
| product_id | int | 否 | 产品 ID，0 为全部 |
| start_date | string | 否 | 开始日期 `Y-m-d` |
| end_date | string | 否 | 结束日期 `Y-m-d` |

**列表项字段**：

| 字段 | 说明 |
|------|------|
| title | 展示标题，如 `订单号: xxx` / `提现` / `提现失败` |
| money_display | 带符号金额，如 `+100.00` / `-100.00` |
| type | 类型 |
| createtime_text | 时间文本 |

---

### 6.4 申请提现

**接口地址**：`POST /api/sales.commission/withdraw`

**说明**：可提现余额 = 剩余佣金 - 冻结佣金 - 待审核提现。

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| amount | float | 是 | 提现金额 |
| bank_card_id | int | 否 | 银行卡 ID，不传则使用默认银行卡 |
| remark | string | 否 | 申请备注 |

---

### 6.5 提现记录

**接口地址**：`GET /api/sales.commission/withdrawList`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| page | int | 否 | 页码 |
| limit | int | 否 | 每页条数 |
| status | string | 否 | `pending`/`approved`/`rejected`/`paid` |

---

### 6.6 提现详情

**接口地址**：`GET /api/sales.commission/withdrawDetail`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 提现记录 ID |

---

## 七、销售 - 银行卡管理

> 需销售 Token

### 7.1 银行卡列表

**接口地址**：`GET /api/sales.bankcard/index`

**响应**：`list` 数组，默认卡排在前面。

| 字段 | 说明 |
|------|------|
| real_name | 姓名 |
| bank_display | 开户行+支行展示，如「中国银行成都支行」 |
| card_no | 银行卡号 |
| is_default | 是否默认：1 是 |
| is_default_text | 默认标签文案，默认卡为「默认」 |

---

### 7.2 银行卡详情

**接口地址**：`GET /api/sales.bankcard/detail`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 银行卡 ID |

---

### 7.3 添加银行卡

**接口地址**：`POST /api/sales.bankcard/add`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| real_name | string | 是 | 姓名 |
| bank_name | string | 是 | 开户行 |
| branch_name | string | 是 | 支行 |
| card_no | string | 是 | 银行卡号 |
| is_default | int | 否 | 是否默认：0/1，首张卡自动设为默认 |

---

### 7.4 编辑银行卡

**接口地址**：`POST /api/sales.bankcard/edit`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 银行卡 ID |
| real_name | string | 是 | 姓名 |
| bank_name | string | 是 | 开户行 |
| branch_name | string | 是 | 支行 |
| card_no | string | 是 | 银行卡号 |
| is_default | int | 否 | 是否默认：0/1 |

---

### 7.5 删除银行卡

**接口地址**：`POST /api/sales.bankcard/del`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 银行卡 ID |

**说明**：有待审核提现关联的银行卡不可删除；删除默认卡后自动将最新一张设为默认。

---

## 八、渠道 H5 接口

### 8.1 登录

**接口地址**：`POST /api/channel/login`  
**认证**：不需要

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| account | string | 是 | 渠道账号 |
| password | string | 是 | 登录密码 |

**响应示例**：

```json
{
  "code": 1,
  "msg": "登录成功",
  "data": {
    "channelinfo": {
      "id": 1,
      "username": "channel001",
      "name": "渠道A",
      "job_no": "C001",
      "commission_rate": "8.00",
      "address": "渠道地址",
      "owner_type": "platform",
      "franchisee_id": 0,
      "sales_id": 1,
      "sales": { "id": 1, "username": "sales001", "name": "张三" },
      "status": "normal",
      "show_commission": 1,
      "order_count": 5,
      "sales_amount": "20000.00",
      "remain_commission": "800.00",
      "total_commission": "2000.00",
      "withdrawn_commission": "1200.00",
      "pending_withdraw": "0.00",
      "token": "uuid-token-string"
    }
  }
}
```

**说明**：当 `show_commission=0` 时，profile 中不返回佣金相关字段。

---

### 8.2 退出登录

**接口地址**：`POST /api/channel/logout`  
**认证**：需要 Token

---

### 8.3 个人资料

**接口地址**：`GET /api/channel/profile`  
**认证**：需要 Token

---

### 8.4 工作台

**接口地址**：`GET /api/channel/dashboard`  
**认证**：需要 Token

**响应**：含 `profile`、`today_orders`、`today_amount`、`pending_orders`；佣金模块关闭时不含佣金字段。

---

### 8.5 修改密码

**接口地址**：`POST /api/channel/changepwd`  
**认证**：需要 Token

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| oldpassword | string | 是 | 原密码 |
| newpassword | string | 是 | 新密码，6-30 位 |

---

## 九、渠道 - 佣金与提现

> 需渠道 Token，且后台 `show_commission=1` 时才可访问

### 8.1 佣金概览

**接口地址**：`GET /api/channel.commission/summary`

---

### 8.2 佣金明细

**接口地址**：`GET /api/channel.commission/log`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| page | int | 否 | 页码 |
| limit | int | 否 | 每页条数 |
| type | string | 否 | `earn`/`withdraw`/`deduct`/`refund` |

---

### 8.3 申请提现

**接口地址**：`POST /api/channel.commission/withdraw`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| amount | float | 是 | 提现金额 |
| remark | string | 否 | 申请备注 |

---

### 8.4 提现记录

**接口地址**：`GET /api/channel.commission/withdrawList`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| page | int | 否 | 页码 |
| limit | int | 否 | 每页条数 |
| status | string | 否 | 提现状态 |

---

### 8.5 提现详情

**接口地址**：`GET /api/channel.commission/withdrawDetail`

| 参数 | 类型 | 必填 | 说明 |
|------|------|------|------|
| id | int | 是 | 提现记录 ID |

---

## 十、公共接口（FastAdmin 内置）

### 9.1 文件上传

**接口地址**：`POST /api/common/upload`  
**认证**：需会员 Token（前台用户体系）

**响应示例**：

```json
{
  "code": 1,
  "data": {
    "url": "/uploads/20260529/xxx.jpg",
    "fullurl": "https://cdn.example.com/uploads/20260529/xxx.jpg"
  }
}
```

### 9.2 初始化配置

**接口地址**：`GET /api/common/init`

---

## 十一、产品佣金结算说明

订单佣金计算逻辑（后台已配置）：

1. 查询 `fa_product_commission` 是否存在该产品 + 销售/渠道的单独配置
2. **有配置**：使用产品专属佣金比例
3. **无配置**：使用销售/渠道账号的统一 `commission_rate`

相关服务类：`app\common\library\ProductService::getCommissionRate($productId, $targetType, $targetId)`

---

## 十二、错误码说明

| code | 说明 |
|------|------|
| 1 | 请求成功 |
| 0 | 业务失败（见 msg） |
| 401 | 未登录或 Token 失效 |
| 403 | 无权限 |

---

## 十三、接口清单速查

| 模块 | 方法 | 路径 | 登录 |
|------|------|------|------|
| 产品 | GET | /api/product/index | 否 |
| 产品 | GET | /api/product/detail | 否 |
| 销售 | POST | /api/sales/login | 否 |
| 销售 | POST | /api/sales/logout | 是 |
| 销售 | GET | /api/sales/profile | 是 |
| 销售 | GET | /api/sales/dashboard | 是 |
| 销售 | POST | /api/sales/changepwd | 是 |
| 销售渠道 | GET | /api/sales.channel/index | 是 |
| 销售渠道 | GET | /api/sales.channel/detail | 是 |
| 销售订单 | GET | /api/sales.order/index | 是 |
| 销售订单 | GET | /api/sales.order/detail | 是 |
| 销售订单 | GET | /api/sales.order/stat | 是 |
| 销售佣金 | GET | /api/sales.commission/summary | 是 |
| 销售佣金 | GET | /api/sales.commission/products | 是 |
| 销售佣金 | GET | /api/sales.commission/log | 是 |
| 销售佣金 | POST | /api/sales.commission/withdraw | 是 |
| 销售佣金 | GET | /api/sales.commission/withdrawList | 是 |
| 销售佣金 | GET | /api/sales.commission/withdrawDetail | 是 |
| 销售银行卡 | GET | /api/sales.bankcard/index | 是 |
| 销售银行卡 | GET | /api/sales.bankcard/detail | 是 |
| 销售银行卡 | POST | /api/sales.bankcard/add | 是 |
| 销售银行卡 | POST | /api/sales.bankcard/edit | 是 |
| 销售银行卡 | POST | /api/sales.bankcard/del | 是 |
| 渠道 | POST | /api/channel/login | 否 |
| 渠道 | POST | /api/channel/logout | 是 |
| 渠道 | GET | /api/channel/profile | 是 |
| 渠道 | GET | /api/channel/dashboard | 是 |
| 渠道 | POST | /api/channel/changepwd | 是 |
| 渠道佣金 | GET | /api/channel.commission/summary | 是 |
| 渠道佣金 | GET | /api/channel.commission/log | 是 |
| 渠道佣金 | POST | /api/channel.commission/withdraw | 是 |
| 渠道佣金 | GET | /api/channel.commission/withdrawList | 是 |
| 渠道佣金 | GET | /api/channel.commission/withdrawDetail | 是 |
