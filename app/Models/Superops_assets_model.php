<?php

namespace App\Models;

class Superops_assets_model extends Crud_model {

    protected $table = null;

    function __construct() {
        $this->table = "superops_assets";
        parent::__construct($this->table);
    }

    function get_details($options = array()) {
        $assets_table = $this->db->prefixTable("superops_assets");
        $clients_table = $this->db->prefixTable("clients");

        $where = "";

        $id = $this->_get_clean_value($options, "id");
        if ($id) {
            $where .= " AND $assets_table.id=$id";
        }

        $client_id = $this->_get_clean_value($options, "client_id");
        if ($client_id) {
            $where .= " AND $assets_table.client_id=$client_id";
        }

        $mapped_only = $this->_get_clean_value($options, "mapped_only");
        if ($mapped_only) {
            $where .= " AND $assets_table.client_id>0";
        }

        $unmapped_only = $this->_get_clean_value($options, "unmapped_only");
        if ($unmapped_only) {
            $where .= " AND $assets_table.client_id=0";
        }

        $status = $this->_get_clean_value($options, "status");
        if ($status) {
            $where .= " AND $assets_table.status='" . $this->db->escapeString($status) . "'";
        }

        $filter_client_id = $this->_get_clean_value($options, "filter_client_id");
        if ($filter_client_id) {
            $where .= " AND $assets_table.client_id=$filter_client_id";
        }

        $filter_superops_company_id = $this->_get_clean_value($options, "filter_superops_company_id");
        if ($filter_superops_company_id) {
            $where .= " AND $assets_table.superops_company_id='" . $this->db->escapeString($filter_superops_company_id) . "'";
        }

        $show_own_clients_only_user_id = $this->_get_clean_value($options, "show_own_clients_only_user_id");
        if ($show_own_clients_only_user_id) {
            $where .= " AND $assets_table.client_id IN(SELECT $clients_table.id FROM $clients_table WHERE $clients_table.deleted=0 AND ($clients_table.created_by=$show_own_clients_only_user_id OR $clients_table.owner_id=$show_own_clients_only_user_id OR FIND_IN_SET('$show_own_clients_only_user_id', $clients_table.managers)))";
        }

        $client_groups = $this->_get_clean_value($options, "client_groups");
        if ($client_groups) {
            $client_groups_where = $this->prepare_allowed_client_groups_query($clients_table, $client_groups);
            if ($client_groups_where) {
                $where .= " AND $assets_table.client_id IN(SELECT $clients_table.id FROM $clients_table WHERE $clients_table.deleted=0 $client_groups_where)";
            }
        }

        $sql = "SELECT $assets_table.*, $clients_table.company_name AS client_name
        FROM $assets_table
        LEFT JOIN $clients_table ON $clients_table.id=$assets_table.client_id
        WHERE $assets_table.deleted=0 $where
        ORDER BY $assets_table.asset_name ASC";

        return $this->db->query($sql);
    }
}
