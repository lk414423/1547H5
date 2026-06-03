define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var moneyFormatter = function (value) {
        return '¥' + parseFloat(value || 0).toFixed(2);
    };

    var Controller = {
        index: function () {
            Table.api.init({
                extend: {
                    index_url: 'sales/commissionfee/index',
                    table: 'order',
                }
            });

            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                sortOrder: 'desc',
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        {field: 'order_sn', title: __('Order_sn'), operate: 'LIKE', fixed: true},
                        {field: 'service_fee', title: __('Service_fee'), operate: 'BETWEEN', sortable: true, formatter: moneyFormatter},
                        {field: 'product_name', title: __('Product_name'), operate: 'LIKE'},
                        {field: 'insurance_commission_rate', title: __('Insurance_commission_rate'), operate: false},
                        {field: 'insurance_company_name', title: __('Insurance_company'), operate: 'LIKE'},
                        {field: 'sales_username', title: __('Sales_username'), operate: 'LIKE'},
                        {field: 'sales_name', title: __('Sales_name'), operate: 'LIKE'},
                        {field: 'sales_commission_rate', title: __('Sales_commission_rate'), operate: false},
                        {field: 'sales_commission_amount', title: __('Sales_commission_amount'), operate: 'BETWEEN', sortable: true, formatter: moneyFormatter},
                        {field: 'channel_username', title: __('Channel_username'), operate: 'LIKE'},
                        {field: 'channel_name', title: __('Channel_name'), operate: 'LIKE'},
                        {field: 'channel_commission_rate', title: __('Channel_commission_rate'), operate: false},
                        {field: 'channel_commission_amount', title: __('Channel_commission_amount'), operate: 'BETWEEN', sortable: true, formatter: moneyFormatter},
                        {field: 'status', title: __('Status'), searchList: {
                            pending: __('Pending'),
                            approved: __('Approved'),
                            payment_confirmed: __('Payment_confirmed'),
                            rejected: __('Rejected'),
                            refunded: __('Refunded')
                        }, formatter: Table.api.formatter.status},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {field: 'approve_time', title: __('Approve_time'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'detail',
                                    text: __('Order detail'),
                                    title: __('Order detail'),
                                    classname: 'btn btn-xs btn-info btn-dialog',
                                    icon: 'fa fa-list',
                                    url: 'sales/order/detail'
                                }
                            ],
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });
            Table.api.bindevent(table);
        }
    };
    return Controller;
});
