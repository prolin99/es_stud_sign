<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-07-01
// $Id:$
// ------------------------------------------------------------------------- //

use Xmf\Request;
use XoopsModules\Tadtools\Utility;

/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'esss_index_adm_tpl.html';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------執行動作判斷區----------*/
$system_admin = (isset($xoopsUser) && is_object($xoopsUser) && in_array(1, $xoopsUser->groups(), false));

if ($system_admin && 'POST' === ($_SERVER['REQUEST_METHOD'] ?? '')) {
    $op      = Request::getString('op', '', 'POST');
    $kind_id = Request::getInt('kind_id', 0, 'POST');

    if ('del' === $op && $kind_id > 0) {
        Utility::xoops_security_check();
        delete_sign_kind($kind_id);
        redirect_header('main.php', 2, '已刪除報名表！');
    }

    if ('clear' === $op && $kind_id > 0) {
        Utility::xoops_security_check();
        clear_sign_kind($kind_id);
        redirect_header('main.php', 2, '已清空報名資料！');
    }
}

$data                 = [];
$data['class_list_c'] = es_class_name_list_c();
$data['kind']         = get_sign_kind(0, 'admin');
$data['input_sum']    = [];

foreach ($data['kind'] as $id => $kind) {
    $data['input_sum'][$id] = get_all_sign_list($id);
}

//取得已報名的班級數
$data['class_sum'] = sum_sign_data();

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('system_admin', $system_admin);
$xoopsTpl->assign('XOOPS_TOKEN', $GLOBALS['xoopsSecurity']->getTokenHTML());

require_once __DIR__ . '/footer.php';
