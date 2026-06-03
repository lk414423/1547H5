define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            var isFranchisee = Config.is_franchisee == 1;

            Table.api.init({
                extend: {
                    index_url: 'franchisee/franchisee/index' + location.search,
                    add_url: isFranchisee ? '' : 'franchisee/franchisee/add',
                    edit_url: 'franchisee/franchisee/edit',
                    del_url: isFranchisee ? '' : 'franchisee/franchisee/del',
                    multi_url: isFranchisee ? '' : 'franchisee/franchisee/multi',
                    table: 'franchisee',
                }
            });

            var table = $("#table");
            var operateButtons = [];

            if (!isFranchisee) {
                operateButtons.push({
                    name: 'balance',
                    text: __('Balance change'),
                    title: __('Balance change'),
                    classname: 'btn btn-xs btn-success btn-dialog',
                    icon: 'fa fa-money',
                    url: 'franchisee/franchisee/balance',
                    callback: function () {
                        table.bootstrapTable('refresh');
                    }
                });
            }

            operateButtons.push({
                name: 'balancelog',
                text: __('Balance log'),
                title: __('Balance log'),
                classname: 'btn btn-xs btn-info btn-dialog',
                icon: 'fa fa-list-alt',
                url: isFranchisee ? 'franchisee/balance_log/index' : 'franchisee/balance_log/index?franchisee_id={ids}',
                extend: 'data-area=\'["90%","90%"]\''
            });

            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                fixedColumns: true,
                fixedRightNumber: 1,
                columns: [
                    [
                        {checkbox: true, visible: !isFranchisee},
                        {field: 'id', title: __('Id'), sortable: true},
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'username', title: __('Username'), operate: 'LIKE'},
                        {field: 'contact', title: __('Contact'), operate: 'LIKE'},
                        {field: 'mobile', title: __('Mobile'), operate: 'LIKE'},
                        {field: 'order_count', title: __('Order_count'), operate: 'BETWEEN', sortable: true},
                        {field: 'sales_amount', title: __('Sales_amount'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'balance', title: __('Balance'), operate: 'BETWEEN', sortable: true, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'status', title: __('Status'), formatter: Table.api.formatter.status, searchList: {normal: __('Normal'), hidden: __('Hidden')}, visible: !isFranchisee},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true, visible: false},
                        {
                            field: 'operate',
                            title: __('Operate'),
                            table: table,
                            events: Table.api.events.operate,
                            buttons: operateButtons,
                            formatter: Table.api.formatter.operate
                        }
                    ]
                ]
            });

            if (isFranchisee) {
                $('#toolbar').find('.btn-add, .btn-del, .btn-multi').addClass('hide');
            }

            Table.api.bindevent(table);
        },
        add: function () {
            Controller.api.bindevent();
        },
        edit: function () {
            Controller.api.bindevent();
        },
        balance: function () {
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
