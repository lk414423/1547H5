define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            var salesId = Config.sales_id || 0;
            Table.api.init({
                extend: {
                    index_url: 'sales/order/index' + location.search,
                    table: 'order',
                }
            });

            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                sortOrder: 'desc',
                queryParams: function (params) {
                    if (salesId > 0) {
                        params.sales_id = salesId;
                    }
                    return params;
                },
                columns: [
                    [
                        {field: 'id', title: __('Id'), sortable: true},
                        {field: 'order_sn', title: __('Order_sn'), operate: 'LIKE'},
                        {field: 'sales_username', title: __('Sales_username'), operate: false, visible: salesId <= 0},
                        {field: 'sales_name', title: __('Sales_name'), operate: false, visible: salesId <= 0},
                        {field: 'channel_name', title: __('Channel_name'), operate: false},
                        {field: 'product_name', title: __('Product_name'), operate: false},
                        {field: 'owner_name', title: __('Owner_name'), operate: 'LIKE'},
                        {field: 'phone', title: __('Phone'), operate: 'LIKE'},
                        {field: 'plate_no', title: __('Plate_no'), operate: 'LIKE'},
                        {field: 'amount', title: __('Amount'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'commission', title: __('Commission'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'status', title: __('Status'), searchList: {
                            pending: __('Pending'),
                            approved: __('Approved'),
                            payment_confirmed: __('Payment_confirmed'),
                            rejected: __('Rejected'),
                            refunded: __('Refunded')
                        }, formatter: Table.api.formatter.status},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'detail',
                                    text: __('Detail'),
                                    title: __('Detail'),
                                    classname: 'btn btn-xs btn-info btn-dialog',
                                    icon: 'fa fa-list',
                                    url: 'sales/order/detail'
                                },
                                {
                                    name: 'approve',
                                    text: __('Approve order'),
                                    title: __('Approve order'),
                                    classname: 'btn btn-xs btn-success btn-ajax',
                                    icon: 'fa fa-check',
                                    url: 'sales/order/approve',
                                    confirm: __('Approve order confirm'),
                                    success: function () {
                                        table.bootstrapTable('refresh');
                                    },
                                    visible: function (row) {
                                        return row.status === 'pending';
                                    }
                                },
                                {
                                    name: 'reject',
                                    text: __('Reject order'),
                                    title: __('Reject order'),
                                    classname: 'btn btn-xs btn-danger btn-dialog',
                                    icon: 'fa fa-times',
                                    url: 'sales/order/reject',
                                    visible: function (row) {
                                        return row.status === 'pending';
                                    }
                                },
                                {
                                    name: 'confirmPayment',
                                    text: __('Confirm payment'),
                                    title: __('Confirm payment'),
                                    classname: 'btn btn-xs btn-success btn-dialog',
                                    icon: 'fa fa-money',
                                    url: 'sales/order/confirmPayment',
                                    visible: function (row) {
                                        return row.status === 'approved';
                                    }
                                },
                                {
                                    name: 'supplementInsurance',
                                    text: __('Supplement insurance'),
                                    title: __('Supplement insurance'),
                                    classname: 'btn btn-xs btn-warning btn-dialog',
                                    icon: 'fa fa-file-image-o',
                                    url: 'sales/order/supplementInsurance',
                                    visible: function (row) {
                                        return row.status === 'approved' || row.status === 'payment_confirmed';
                                    }
                                },
                                {
                                    name: 'refund',
                                    text: __('Refund order'),
                                    title: __('Refund order'),
                                    classname: 'btn btn-xs btn-danger btn-dialog',
                                    icon: 'fa fa-undo',
                                    url: 'sales/order/refund',
                                    visible: function (row) {
                                        return row.status === 'approved' && !row.has_claim;
                                    }
                                },
                                {
                                    name: 'remarks',
                                    text: __('Remarks'),
                                    title: __('Remarks'),
                                    classname: 'btn btn-xs btn-primary btn-dialog',
                                    icon: 'fa fa-commenting-o',
                                    url: 'sales/order/remarks',
                                    extend: 'data-area=\'["600px","80%"]\''
                                }
                            ],
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });
            Table.api.bindevent(table);
        },
        remarks: function () {
            Controller.api.bindevent();
        },
        confirmpayment: function () {
            Controller.api.bindevent();
        },
        refund: function () {
            Controller.api.bindevent();
        },
        supplementinsurance: function () {
            Controller.api.bindevent();
        },
        reject: function () {
            Controller.api.bindevent();
        },
        approve: function () {
            Controller.api.bindevent();
        },
        _empty: function () {
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
                // selectpicker 变更后触发校验，避免按钮一直 disabled
                $("form[role=form] .selectpicker").on('changed.bs.select', function () {
                    $(this).trigger('change');
                });
            }
        }
    };
    return Controller;
});
