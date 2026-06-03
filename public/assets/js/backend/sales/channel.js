define(['jquery', 'bootstrap', 'backend', 'table', 'form'], function ($, undefined, Backend, Table, Form) {

    var Controller = {
        index: function () {
            var salesId = Config.sales_id || 0;
            Table.api.init({
                extend: {
                    index_url: 'sales/channel/index' + location.search,
                    table: 'channel',
                }
            });

            var table = $("#table");
            table.bootstrapTable({
                url: $.fn.bootstrapTable.defaults.extend.index_url,
                pk: 'id',
                sortName: 'id',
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
                        {field: 'username', title: __('Username'), operate: 'LIKE'},
                        {field: 'name', title: __('Name'), operate: 'LIKE'},
                        {field: 'job_no', title: __('Job_no'), operate: 'LIKE'},
                        {field: 'address', title: __('Address'), operate: 'LIKE'},
                        {field: 'commission_rate', title: __('Commission_rate'), formatter: function (value) {
                            return parseFloat(value || 0).toFixed(2) + '%';
                        }},
                        {field: 'order_count', title: __('Order_count'), operate: false},
                        {field: 'sales_amount', title: __('Sales_amount'), operate: false, formatter: function (value) {
                            return '¥' + parseFloat(value || 0).toFixed(2);
                        }},
                        {field: 'status', title: __('Status'), formatter: Table.api.formatter.status, searchList: {normal: __('Normal'), hidden: __('Hidden')}},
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
