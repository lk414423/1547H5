define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            var salesId = Config.sales_id || 0;
            Table.api.init({
                extend: {
                    index_url: 'sales/withdraw/index' + location.search,
                    table: 'sales_withdraw',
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
                        {field: 'sales_username', title: __('Sales_username'), operate: false, visible: salesId <= 0},
                        {field: 'sales_name', title: __('Sales_name'), operate: false, visible: salesId <= 0},
                        {field: 'amount', title: __('Amount'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'real_name', title: __('Real_name'), operate: 'LIKE'},
                        {field: 'bank_display', title: __('Bank_display'), operate: false},
                        {field: 'card_no', title: __('Card_no'), operate: 'LIKE'},
                        {field: 'status', title: __('Status'), searchList: {
                            pending: __('Pending'),
                            approved: __('Approved'),
                            rejected: __('Rejected')
                        }, formatter: Table.api.formatter.status},
                        {field: 'remark', title: __('Remark'), operate: 'LIKE'},
                        {field: 'admin_remark', title: __('Admin_remark'), operate: 'LIKE'},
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
                                    url: 'sales/withdraw/detail'
                                },
                                {
                                    name: 'approve',
                                    text: __('Approve'),
                                    title: __('Approve'),
                                    classname: 'btn btn-xs btn-success btn-ajax',
                                    icon: 'fa fa-check',
                                    url: 'sales/withdraw/approve',
                                    confirm: __('Are you sure you want to approve?'),
                                    success: function () {
                                        table.bootstrapTable('refresh');
                                    },
                                    visible: function (row) {
                                        return row.status === 'pending';
                                    }
                                },
                                {
                                    name: 'reject',
                                    text: __('Reject'),
                                    title: __('Reject'),
                                    classname: 'btn btn-xs btn-danger btn-dialog',
                                    icon: 'fa fa-times',
                                    url: 'sales/withdraw/reject',
                                    visible: function (row) {
                                        return row.status === 'pending';
                                    }
                                }
                            ],
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });
            Table.api.bindevent(table);
        },
        reject: function () {
            Controller.api.bindevent();
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            }
        }
    };
    return Controller;
});
