<?php

use XoopsModules\Es_stud_sign\Update;

if (!class_exists(Update::class)) {
    require_once dirname(__DIR__) . '/class/Update.php';
}

function xoops_module_update_es_stud_sign(&$module, $old_version)
{
    if (!Update::chk_manger()) {
        Update::go_manger();
    }

    return true;
}
