define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            var franchiseeId = Config.franchisee_id || Config.franchisee_uid || 0;
            var isFranchisee = Config.is_franchisee == 1;
            var indexUrl = 'franchisee/balance_log/index' + location.search;

            Table.api.init({
                extend: {
                    index_url: indexUrl,
                    table: 'franchisee_balance_log',
                }
            });

            var table = $("#table");

            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
                sortOrder: 'desc',
                queryParams: function (params) {
                    if (franchiseeId > 0) {
                        params.franchisee_id = franchiseeId;
                    }
                    return params;
                },
                columns: [
                    [
                        {field: 'id', title: __('Id'), sortable: true},
                        {field: 'franchisee.name', title: __('Franchisee_id'), operate: 'LIKE', visible: !isFranchisee && franchiseeId <= 0},
                        {field: 'type', title: __('Type'), searchList: {"recharge": __('Recharge'), "deduct": __('Deduct')}, formatter: Table.api.formatter.normal},
                        {field: 'money', title: __('Money'), operate: 'BETWEEN', sortable: true, formatter: function (value, row) {
                            var prefix = row.type === 'deduct' ? '-' : '+';
                            return prefix + '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'before', title: __('Before'), operate: false, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'after', title: __('After'), operate: false, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'reason', title: __('Reason'), operate: 'LIKE'},
                        {field: 'admin_name', title: __('Admin_name'), operate: 'LIKE'},
                        {field: 'createtime', title: __('Createtime'), formatter: Table.api.formatter.datetime, operate: 'RANGE', addclass: 'datetimerange', sortable: true}
                    ]
                ]
            });

            Table.api.bindevent(table);
        },
        api: {
            bindevent: function () {
                Form.api.bindevent($("form[role=form]"));
            }
        }
    };
    return Controller;
});
