<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin  製作
// 製作日期：2014-03-01
// $Id:$
// ------------------------------------------------------------------------- //

//載入XOOPS主設定檔（必要）
require_once dirname(dirname(__DIR__)) . '/mainfile.php';
//載入自訂的共同函數檔
require_once __DIR__ . '/function.php';

//判斷是否對該模組有管理權限
$isAdmin = false;
if (isset($xoopsUser) && is_object($xoopsUser) && isset($xoopsModule) && is_object($xoopsModule)) {
    $module_id = $xoopsModule->getVar('mid');
    $isAdmin   = $xoopsUser->isAdmin($module_id);
}

//工具列設定
$interface_menu = [];
$interface_icon = [];

//回模組首頁
$to_mod_label                  = defined('_TAD_TO_MOD') ? _TAD_TO_MOD : '模組首頁';
$interface_menu[$to_mod_label] = 'index.php';
$interface_icon[$to_mod_label] = 'fa-home';

//模組後台
if ($isAdmin) {
    $to_admin_label                  = defined('_TAD_TO_ADMIN') ? _TAD_TO_ADMIN : '管理介面';
    $interface_menu[$to_admin_label] = 'admin/main.php';
    $interface_icon[$to_admin_label] = 'fa-sign-in';
}
