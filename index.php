<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-06-01
// $Id:$
// ------------------------------------------------------------------------- //

use Xmf\Request;
use XoopsModules\Tadtools\Utility;

/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';
$xoopsOption['template_main'] = 'esss_index.tpl';
require_once XOOPS_ROOT_PATH . '/header.php';

if (!isset($xoopsUser) || !is_object($xoopsUser)) {
    redirect_header(XOOPS_URL, 3, '需要登入，才能使用！');
}

/*-----------初始化變數--------------*/
$data     = [];
$class_id = get_my_class_id();

/*-----------POST 動作處理區--------------*/
$post_add = Request::getString('ADD', '', 'POST');
$post_emp = Request::getString('Submit_emp', '', 'POST');

if ('add' === $post_add || 'empt' === $post_emp) {
    // CSRF 安全驗證
    Utility::xoops_security_check();

    $now_kind = Request::getInt('now_kind', 0, 'POST');
    if ($now_kind <= 0) {
        redirect_header('index.php', 3, '無效的報名項目！');
    }

    // 從資料庫取得權威的報名表設定，避免信任前端隱藏欄位
    $kind_rows = get_sign_kind($now_kind);
    if (empty($kind_rows[$now_kind])) {
        redirect_header('index.php', 3, '找不到指定的報名項目！');
    }
    $kind_info = $kind_rows[$now_kind];

    // 檢查截止期限（管理員可補登）
    if (!$isAdmin && empty($kind_info['cando'])) {
        redirect_header('index.php', 3, '此報名項目已截止！');
    }

    // 決定並驗證填報班級（防止 IDOR 越權修改他班資料）
    $valid_classes = get_class_list($kind_info['input_classY']);
    if ($isAdmin) {
        $now_class = trim(Request::getString('now_class', '', 'POST'));
        if ('' === $now_class || !isset($valid_classes[$now_class])) {
            redirect_header('index.php?id=' . $now_kind, 3, '選擇的班級不在此報名年級範圍內！');
        }
    } else {
        $now_class = $class_id;
        if ('' === $now_class) {
            redirect_header('index.php', 3, '無負責的班級，無法填報！');
        }
        $grade = substr($now_class, 0, 1);
        if (!in_array($grade, $kind_info['grade'], true)) {
            redirect_header('index.php', 3, '貴班無需填報此項目！');
        }
    }

    if ('add' === $post_add) {
        // 取得此報名表的自訂輸入欄位清單
        $input_fields = [];
        foreach ($kind_info['field_input'] as $fi_item) {
            if (!empty($fi_item[0])) {
                $input_fields[] = $fi_item[0];
            }
        }

        $num_id_arr   = Request::getArray('num_id', [], 'POST');
        $get_data_arr = Request::getArray('get_data', [], 'POST');
        $total_slots  = (int) $kind_info['stud_get'] + (int) $kind_info['stud_get_more'];
        $has_any_stud = false;

        for ($k = 1; $k <= $total_slots; ++$k) {
            $v = isset($num_id_arr[$k]) ? trim((string) $num_id_arr[$k]) : '';
            if ('' !== $v) {
                $has_any_stud = true;
                $get_data_val = isset($get_data_arr[$k]) ? trim((string) $get_data_arr[$k]) : '';

                // 如果是純座號數字（尚未透過 AJAX 轉成姓名），由後端補查學生資料
                if (ctype_digit($v)) {
                    $stud_get_array = get_student_data_array($now_class, (int) $v, 'sitid_' . $k, $kind_info['get_data_item']);
                    if ($stud_get_array) {
                        $v            = $stud_get_array['name'];
                        $get_data_val = $stud_get_array['hide_data'];
                    }
                }

                $input = '';
                foreach ($input_fields as $iv) {
                    $fn      = 'in_' . $iv;
                    $fn_arr  = Request::getArray($fn, [], 'POST');
                    $raw_val = isset($fn_arr[$k]) ? es_stud_sign_clean_delim((string) $fn_arr[$k]) : '';
                    $input .= $iv . '__' . $raw_val . '##';
                }

                // 檢查該順位是否已存在
                $update_id = 0;
                $sql       = 'SELECT `id` FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `class_id` = ? AND `order_pos` = ?';
                $result    = Utility::query($sql, 'isi', [$now_kind, $now_class, $k]);
                if ($result && ($row = $xoopsDB->fetchArray($result))) {
                    $update_id = (int) $row['id'];
                }

                if ($update_id > 0) {
                    $sql = 'UPDATE `' . $xoopsDB->prefix('sign_data') . '` SET `stud_name` = ?, `data_get` = ?, `data_input` = ? WHERE `id` = ?';
                    Utility::query($sql, 'sssi', [$v, $get_data_val, $input, $update_id]);
                } else {
                    $sql = 'INSERT INTO `' . $xoopsDB->prefix('sign_data') . '` (`kind`, `order_pos`, `stud_name`, `data_get`, `data_input`, `class_id`) VALUES (?, ?, ?, ?, ?, ?)';
                    Utility::query($sql, 'iissss', [$now_kind, $k, $v, $get_data_val, $input, $now_class]);
                }
            } else {
                // 移除空白順位
                $sql = 'DELETE FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `class_id` = ? AND `order_pos` = ?';
                Utility::query($sql, 'isi', [$now_kind, $now_class, $k]);
            }
        }

        // 若有實際報名學生，移除先前的「無學生報名(-99)」標記
        if ($has_any_stud) {
            $sql = 'DELETE FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `class_id` = ? AND `order_pos` = -99';
            Utility::query($sql, 'is', [$now_kind, $now_class]);
        }

        redirect_header('index.php?id=' . $now_kind . ($isAdmin ? '&class_id=' . urlencode($now_class) : ''), 2, '報名資料已儲存！');
    }

    if ('empt' === $post_emp) {
        // 無學生要報名
        $update_id = 0;
        $sql       = 'SELECT `id` FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `class_id` = ? LIMIT 1';
        $result    = Utility::query($sql, 'is', [$now_kind, $now_class]);
        if ($result && ($row = $xoopsDB->fetchArray($result))) {
            $update_id = (int) $row['id'];
        }
        if (0 === $update_id) {
            $sql = 'INSERT INTO `' . $xoopsDB->prefix('sign_data') . '` (`kind`, `order_pos`, `class_id`) VALUES (?, -99, ?)';
            Utility::query($sql, 'is', [$now_kind, $now_class]);
        }
        redirect_header('index.php', 2, '已登錄貴班無學生要報名！');
    }
}

/*-----------執行動作判斷區----------*/
$id = Request::getInt('id', 0, 'GET');

if ($id > 0) {
    //取得中文班名
    $all_class_list_c = es_class_name_list_c('long');

    //取得報名項目
    $data['kind_in'] = get_sign_kind($id);
    if (empty($data['kind_in'][$id])) {
        redirect_header('index.php', 3, '找不到指定的報名項目！');
    }
    $kind_item = $data['kind_in'][$id];

    //檢查是否過期（非管理員不可進入已截止項目）
    if (!$isAdmin && empty($kind_item['cando'])) {
        redirect_header('index.php', 3, '此報名項目已截止！');
    }

    if ($isAdmin) {
        //管理者可以選取符合年級的多班
        $data['admin']      = true;
        $data['class_list'] = get_class_list($kind_item['input_classY']);

        //只列出符合此報名年級的中文班名選項
        $filtered_class_c = [];
        foreach ($data['class_list'] as $cid) {
            $filtered_class_c[$cid] = $all_class_list_c[$cid] ?? $cid;
        }
        $data['class_list_c'] = $filtered_class_c;

        $req_class_id = trim(Request::getString('admin_class_id', Request::getString('class_id', '')));
        if ('' !== $req_class_id && isset($data['class_list'][$req_class_id])) {
            $class_id = $req_class_id;
        } elseif ('' === $class_id || !isset($data['class_list'][$class_id])) {
            $class_id = (string) key($data['class_list']);
        }
    } else {
        $data['admin']        = false;
        $data['class_list_c'] = $all_class_list_c;

        if ('' === $class_id) {
            redirect_header('index.php', 3, '無負責的班級，無法填報');
        }
        $grade = substr($class_id, 0, 1);
        if (!in_array($grade, $kind_item['grade'], true)) {
            redirect_header('index.php', 3, '貴班無需填報');
        }
    }

    //取得現在班級學生資料
    $data['class_stud']         = get_class_students($class_id);
    $data['class_sit_num_list'] = get_class_all_sit_id($class_id);
    $data['sel_class']          = $class_id;

    //取得已填報資料
    $data['my_class'] = get_sign_data($id, $class_id);
} else {
    //取得所有報名期別
    $data['kind'] = get_sign_kind(0, 'list', $class_id, $isAdmin);
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign('toolbar', Utility::toolbar_bootstrap($interface_menu, false, $interface_icon));
$xoopsTpl->assign('bootstrap', Utility::get_bootstrap());
$xoopsTpl->assign('jquery', Utility::get_jquery(true));
$xoopsTpl->assign('XOOPS_TOKEN', $GLOBALS['xoopsSecurity']->getTokenHTML());

$xoopsTpl->assign('data', $data);
$xoopsTpl->assign('DEF_SET', $DEF_SET);
$xoopsTpl->assign('no_bootstrap_v2', (int) ($_SESSION['bootstrap'] ?? 5) >= 3);

require_once XOOPS_ROOT_PATH . '/footer.php';
