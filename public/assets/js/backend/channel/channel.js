define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            Table.api.init({
                extend: {
                    index_url: 'channel/channel/index' + location.search,
                    add_url: 'channel/channel/add',
                    edit_url: 'channel/channel/edit',
                    del_url: 'channel/channel/del',
                    multi_url: 'channel/channel/multi',
                    table: 'channel',
                }
            });

            var table = $("#table");

            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        {checkbox: true},
                        {field: 'id', title: __('Id'), sortable: true},
                        {field: 'owner_name', title: __('Owner_name'), operate: false},
                        {field: 'owner_type', title: __('Owner_type'), visible: false, searchList: {platform: __('Platform'), franchisee: __('Franchisee')}},
                        {field: 'franchisee.name', title: __('Franchisee'), operate: 'LIKE', visible: false},
                        {field: 'username', title: __('Username'), operate: 'LIKE'},
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'job_no', title: __('Job_no'), operate: 'LIKE'},
                        {field: 'commission_rate', title: __('Commission_rate'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return parseFloat(value || 0).toFixed(2) + '%';
                        }},
                        {field: 'address', title: __('Address'), operate: 'LIKE'},
                        {field: 'sales_username', title: __('Sales_username'), operate: false},
                        {field: 'sales_name', title: __('Sales_name'), operate: false},
                        {field: 'sales.username', title: __('Sales_username'), operate: 'LIKE', visible: false},
                        {field: 'sales.name', title: __('Sales_name'), operate: 'LIKE', visible: false},
                        {field: 'order_count', title: __('Order_count'), operate: 'BETWEEN', sortable: true},
                        {field: 'sales_amount', title: __('Sales_amount'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'remain_commission', title: __('Remain_commission'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'total_commission', title: __('Total_commission'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'withdrawn_commission', title: __('Withdrawn_commission'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'show_commission', title: __('Show_commission'), searchList: {'1': __('Show'), '0': __('Hide')}, formatter: function (value) {
                            return parseInt(value, 10) === 1 ? __('Show') : __('Hide');
                        }},
                        {field: 'status', title: __('Status'), formatter: Table.api.formatter.status, searchList: {normal: __('Normal'), hidden: __('Hidden')}},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true, visible: false},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: [
                                {
                                    name: 'resetpwd',
                                    text: __('Reset password'),
                                    title: __('Reset password'),
                                    classname: 'btn btn-xs btn-warning btn-dialog',
                                    icon: 'fa fa-key',
                                    url: 'channel/channel/resetpwd'
                                }
                            ],
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });

            Table.api.bindevent(table);
        },
        add: function () {
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.bindevent();
        },
        resetpwd: function () {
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
