<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-05-1
// $Id:$
// ------------------------------------------------------------------------- //

$modversion = [];

//---基本設定---//
$modversion['name']        = '班級報名'; //模組名稱
$modversion['version']     = (isset($_SESSION['xoops_version']) && $_SESSION['xoops_version'] >= 20511) ? '2.2.0-Stable' : '2.2';
$modversion['author']      = 'prolin(prolin@tn.edu.tw)'; //模組作者
$modversion['description'] = '以班級為單位報名'; //模組說明
$modversion['credits']     = 'prolin'; //模組授權者
$modversion['license']     = 'GPL see LICENSE'; //模組版權
$modversion['official']    = 0; //模組是否為官方發佈1，非官方0
$modversion['image']       = 'images/logo.png'; //模組圖示
$modversion['dirname']     = basename(__DIR__); //模組目錄名稱

//---模組狀態資訊---//
$modversion['release_date']        = '2026-12-22';
$modversion['module_website_url']  = 'https://github.com/prolin99/es_stud_sign';
$modversion['module_website_name'] = 'prolin';
$modversion['module_status']       = 'release';
$modversion['author_website_url']  = 'https://github.com/prolin99';
$modversion['author_website_name'] = 'prolin';
$modversion['min_php']             = '8.3';
$modversion['min_xoops']           = '2.5.11';
$modversion['min_db']              = ['mysql' => '5.0.7', 'mysqli' => '5.0.7'];

//---啟動後台管理界面選單---//
$modversion['system_menu'] = 1;

//---資料表架構---//
$modversion['sqlfile']['mysql'] = 'sql/mysql.sql';
$modversion['tables']           = [
    'sign_kind',
    'sign_data',
    'sign_manager',
];

//---管理介面設定---//
$modversion['hasAdmin']   = 1;
$modversion['adminindex'] = 'admin/index.php';
$modversion['adminmenu']  = 'admin/menu.php';

//---使用者主選單設定---//
$modversion['hasMain'] = 1;

//---安裝設定---//
$modversion['onUpdate'] = 'include/onUpdate.php';

//---樣板設定---//
$modversion['templates'] = [
    ['file' => 'esss_index.tpl', 'description' => 'esss_index.tpl'],
    ['file' => 'esss_index_add_tpl.html', 'description' => 'esss_index_add_tpl.html'],
    ['file' => 'esss_index_adm_tpl.html', 'description' => 'esss_index_adm_tpl.html'],
    ['file' => 'esss_adm_manager_tpl.html', 'description' => 'esss_adm_manager_tpl.html'],
];

//---區塊設定---//
$modversion['blocks'] = [
    1 => [
        'file'        => 'action_list.php',
        'name'        => _MI_Es_stud_sign_ACTION_LIST_NAME,
        'description' => _MI_Es_stud_sign_ACTION_LIST_DESCRIPTION,
        'show_func'   => 'action_list',
        'template'    => 'esss_action_list.tpl',
    ],
];

//---偏好設定---//
$modversion['config'] = [
    [
        'name'        => 'es_ss_field_num',
        'title'       => '_MI_ES_SS_CONFIG_T1',
        'description' => '_MI_ES_SS_CONFIG_D1',
        'formtype'    => 'textbox',
        'valuetype'   => 'int',
        'default'     => 4,
    ],
];
