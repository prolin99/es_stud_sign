<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-03-01
// $Id:$
// ------------------------------------------------------------------------- //

use Xmf\Request;
use XoopsModules\Tadtools\Utility;

/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = 'esss_index_add_tpl.html';
require_once __DIR__ . '/header.php';
require_once dirname(__DIR__) . '/function.php';

/*-----------初始化--------------*/
$uid            = (isset($xoopsUser) && is_object($xoopsUser)) ? (int) $xoopsUser->uid() : 0;
$is_sys_admin   = (isset($xoopsUser) && is_object($xoopsUser) && in_array(1, $xoopsUser->groups(), false));
$allowed_modes  = ['s', 'n', 'd', 'o'];
$allowed_export = array_keys($DEF_SET['export']);
$data           = [];

/*-----------執行動作判斷區----------*/
if ('POST' === ($_SERVER['REQUEST_METHOD'] ?? '')) {
    $post_add   = Request::getString('ADD', '', 'POST');
    $post_templ = Request::getString('templ', '', 'POST');
    $post_del   = Request::getString('btn_del', '', 'POST');
    $post_clear = Request::getString('btn_clear', '', 'POST');

    // 新增或修改報名表
    if ('' !== $post_add) {
        Utility::xoops_security_check();

        $title = trim(Request::getString('doc_title', '', 'POST'));
        if ('' === $title) {
            redirect_header('add_kind.php', 3, '報名表名稱不可空白！');
        }
        $doc      = trim(Request::getText('txtDoc', '', 'POST'));
        $beg_date = trim(Request::getString('beg_date', '', 'POST'));
        $end_date = trim(Request::getString('end_date', '', 'POST'));

        if (!es_stud_sign_is_valid_date($beg_date)) {
            $beg_date = date('Y-m-d');
        }
        if (!es_stud_sign_is_valid_date($end_date)) {
            $end_date = date('Y-m-d', strtotime('+10 days'));
        }

        $grade_post   = Request::getArray('grade', [], 'POST');
        $input_classY = '';
        foreach ($grade_post as $k => $v) {
            $g = preg_replace('/[^0-9A-Za-z]/', '', (string) $k);
            if ('' !== $g) {
                $input_classY .= $g . ',';
            }
        }

        $stud_get      = max(0, Request::getInt('txtGet', 10, 'POST'));
        $stud_get_more = max(0, Request::getInt('txtGetMore', 0, 'POST'));

        $stud_post     = Request::getArray('stud', [], 'POST');
        $get_data_item = '';
        foreach ($stud_post as $v) {
            $field = trim((string) $v);
            if (in_array($field, $allowed_export, true)) {
                $get_data_item .= $field . ',';
            }
        }

        $item_names      = Request::getArray('txtItemName', [], 'POST');
        $item_modes      = Request::getArray('selI_Mode', [], 'POST');
        $item_widths     = Request::getArray('txtI_Width', [], 'POST');
        $item_defs       = Request::getArray('txtI_def', [], 'POST');
        $input_data_item = '';

        foreach ($item_names as $k => $v) {
            $col_name = es_stud_sign_clean_delim((string) $v);
            if ('' !== $col_name) {
                $mode  = (string) ($item_modes[$k] ?? 's');
                $mode  = in_array($mode, $allowed_modes, true) ? $mode : 's';
                $width = (int) ($item_widths[$k] ?? 2);
                if ($width < 1 || $width > 3) {
                    $width = 2;
                }
                $def = es_stud_sign_clean_delim((string) ($item_defs[$k] ?? ''));
                $input_data_item .= 'F' . ((int) $k + 1) . '__' . $col_name . '__' . $mode . '__' . $width . '__' . $def . '##';
            }
        }

        $okind_id = Request::getInt('okind_id', 0, 'POST');
        if ($okind_id > 0) {
            // 權限檢查：僅建立者或系統管理員可修改
            $existing = get_sign_kind($okind_id);
            if (empty($existing[$okind_id])) {
                redirect_header('main.php', 3, '找不到指定的報名表！');
            }
            if ((int) $existing[$okind_id]['uid'] !== $uid && !$is_sys_admin) {
                redirect_header('main.php', 3, '沒有權限修改這張報名表！');
            }

            $sql = 'UPDATE `' . $xoopsDB->prefix('sign_kind') . '` SET `title` = ?, `doc` = ?, `beg_date` = ?, `end_date` = ?, `input_classY` = ?, `stud_get` = ?, `stud_get_more` = ?, `get_data_item` = ?, `input_data_item` = ? WHERE `id` = ?';
            Utility::query($sql, 'sssssiissi', [
                $title,
                $doc,
                $beg_date,
                $end_date,
                $input_classY,
                $stud_get,
                $stud_get_more,
                $get_data_item,
                $input_data_item,
                $okind_id,
            ]);
            redirect_header('main.php', 2, '已更新報名表！');
        } else {
            $sql = 'INSERT INTO `' . $xoopsDB->prefix('sign_kind') . '` (`title`, `doc`, `beg_date`, `end_date`, `input_classY`, `stud_get`, `stud_get_more`, `get_data_item`, `input_data_item`, `admin`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
            Utility::query($sql, 'sssssiisss', [
                $title,
                $doc,
                $beg_date,
                $end_date,
                $input_classY,
                $stud_get,
                $stud_get_more,
                $get_data_item,
                $input_data_item,
                (string) $uid,
            ]);
            redirect_header('main.php', 2, '已新增一筆報名表！');
        }
    }

    // 複製套用舊表格
    if ('' !== $post_templ) {
        Utility::xoops_security_check();

        $old_templ_id = Request::getInt('old_templ', 0, 'POST');
        $title        = trim(Request::getString('doc_title', '', 'POST'));
        if ('' === $title || $old_templ_id <= 0) {
            redirect_header('add_kind.php', 3, '請輸入報名表名稱並選擇舊樣版！');
        }

        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('sign_kind') . '` WHERE `id` = ?';
        $result = Utility::query($sql, 'i', [$old_templ_id]);
        $row    = $result ? $xoopsDB->fetchArray($result) : null;
        if (!$row) {
            redirect_header('add_kind.php', 3, '找不到選取的舊樣版！');
        }

        $beg_date = trim(Request::getString('beg_date', '', 'POST'));
        $end_date = trim(Request::getString('end_date', '', 'POST'));
        if (!es_stud_sign_is_valid_date($beg_date)) {
            $beg_date = date('Y-m-d');
        }
        if (!es_stud_sign_is_valid_date($end_date)) {
            $end_date = date('Y-m-d', strtotime('+10 days'));
        }

        $sql = 'INSERT INTO `' . $xoopsDB->prefix('sign_kind') . '` (`title`, `doc`, `beg_date`, `end_date`, `input_classY`, `stud_get`, `stud_get_more`, `get_data_item`, `input_data_item`, `admin`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        Utility::query($sql, 'sssssiisss', [
            $title,
            (string) ($row['doc'] ?? ''),
            $beg_date,
            $end_date,
            (string) ($row['input_classY'] ?? ''),
            (int) ($row['stud_get'] ?? 0),
            (int) ($row['stud_get_more'] ?? 0),
            (string) ($row['get_data_item'] ?? ''),
            (string) ($row['input_data_item'] ?? ''),
            (string) $uid,
        ]);
        $new_kind_id = (int) $xoopsDB->getInsertId();
        redirect_header("add_kind.php?do=edit&id={$new_kind_id}", 2, '已複製一筆報名表！');
    }

    // 刪除這個報名
    if ('del' === $post_del) {
        Utility::xoops_security_check();
        $okind_id = Request::getInt('okind_id', 0, 'POST');
        $existing = $okind_id > 0 ? get_sign_kind($okind_id) : [];
        if (empty($existing[$okind_id])) {
            redirect_header('main.php', 3, '找不到指定的報名表！');
        }
        if ((int) $existing[$okind_id]['uid'] !== $uid && !$is_sys_admin) {
            redirect_header('main.php', 3, '沒有權限刪除這張報名表！');
        }
        delete_sign_kind($okind_id);
        redirect_header('main.php', 2, '已刪除報名表！');
    }

    // 清空報名資料
    if ('clear' === $post_clear) {
        Utility::xoops_security_check();
        $okind_id = Request::getInt('okind_id', 0, 'POST');
        $existing = $okind_id > 0 ? get_sign_kind($okind_id) : [];
        if (empty($existing[$okind_id])) {
            redirect_header('main.php', 3, '找不到指定的報名表！');
        }
        if ((int) $existing[$okind_id]['uid'] !== $uid && !$is_sys_admin) {
            redirect_header('main.php', 3, '沒有權限清空這張報名表！');
        }
        clear_sign_kind($okind_id);
        redirect_header('main.php', 2, '已清空報名資料！');
    }
}

$do      = Request::getString('do', '', 'GET');
$edit_id = Request::getInt('id', 0, 'GET');

if ('edit' === $do && $edit_id > 0) {
    // 要編修表單
    $data['edit_kind'] = get_sign_kind($edit_id);
    if (empty($data['edit_kind'][$edit_id])) {
        redirect_header('main.php', 3, '找不到指定的報名表！');
    }
    // 檢查是否為擁有者或系統管理員
    if ((int) $data['edit_kind'][$edit_id]['uid'] !== $uid && !$is_sys_admin) {
        redirect_header('main.php', 3, '沒有權限修改這張報名表！');
    }
}

// 取得最近的期別選單（提供套用）
$data['kind']     = get_sign_kind_item();
// 取得學生年級
$data['grade']    = get_class_grade_list();
$data['beg_date'] = date('Y-m-d');
$data['end_date'] = date('Y-m-d', strtotime('+10 days'));

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);
$xoopsTpl->assign('XOOPS_TOKEN', $GLOBALS['xoopsSecurity']->getTokenHTML());

require_once __DIR__ . '/footer.php';
