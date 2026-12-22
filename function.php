<?php
//  ------------------------------------------------------------------------ //
// 本模組由 prolin 製作
// 製作日期：2014-02-16
// $Id:$
// ------------------------------------------------------------------------- //

use XoopsModules\Tadtools\Utility;

if (!class_exists('XoopsModules\Tadtools\Utility') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
    require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

//需要單位名稱模組(e_stud_import)1.9
if (!file_exists(XOOPS_ROOT_PATH . '/modules/e_stud_import/es_comm_function.php')) {
    redirect_header('http://campus-xoops.tn.edu.tw/modules/tad_modules/index.php?module_sn=33', 3, '需要單位名稱模組(e_stud_import)1.9以上');
}
require_once XOOPS_ROOT_PATH . '/modules/e_stud_import/es_comm_function.php';

/********************* 自訂函數 *********************/
$DEF_SET['export'] = [
    'person_id'     => '身份證',
    'sex'           => '性別',
    'birthday'      => '生日',
    'class_sit_num' => '座號',
    'parent'        => '監護人',
    'tn_id'         => '學號(索引)',
];
//取得預設值
$DEF_SET['fields'] = (int) ($xoopsModuleConfig['es_ss_field_num'] ?? 4) + 1;

/**
 * 防止 Excel 公式注入（Formula Injection）
 *
 * @param mixed $val
 * @return string
 */
function es_stud_sign_safe_excel_cell($val): string
{
    $str = (string) ($val ?? '');
    if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str)) {
        return "'" . $str;
    }

    return $str;
}

/**
 * 驗證 YYYY-MM-DD 日期格式
 *
 * @param string $date
 * @return bool
 */
function es_stud_sign_is_valid_date(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $parts = explode('-', $date);

    return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
}

/**
 * 過濾自訂欄位分隔字元，避免破壞序列化格式
 *
 * @param string $val
 * @return string
 */
function es_stud_sign_clean_delim(string $val): string
{
    $val = str_replace(['##', '__'], ['', '_'], trim($val));

    return $val;
}

//=================================================================================================
function get_class_list($grade = '')
{
    //取得全校班級列表
    global $xoopsDB;
    $data  = [];
    $grade = (string) $grade;

    if ('' === $grade) {
        $sql    = 'SELECT `class_id` FROM `' . $xoopsDB->prefix('e_student') . '` GROUP BY `class_id` ORDER BY `class_id`';
        $result = Utility::query($sql);
    } else {
        $sql    = 'SELECT `class_id` FROM `' . $xoopsDB->prefix('e_student') . '` WHERE INSTR(?, SUBSTR(`class_id`, 1, 1)) > 0 GROUP BY `class_id` ORDER BY `class_id`';
        $result = Utility::query($sql, 's', [$grade]);
    }

    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $data[$row['class_id']] = $row['class_id'];
        }
    }

    return $data;
}

function get_class_grade_list()
{
    //取得全校年級列表
    global $xoopsDB;
    $data   = [];
    $sql    = 'SELECT SUBSTR(`class_id`, 1, 1) AS `grade` FROM `' . $xoopsDB->prefix('e_student') . '` GROUP BY SUBSTR(`class_id`, 1, 1) ORDER BY `grade`';
    $result = Utility::query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $data[$row['grade']] = $row['grade'];
        }
    }

    return $data;
}

function get_class_students($class_id, $mode = 'class')
{
    //取得該班的學生姓名資料   $mode = class, grade (全學年), all (全校)
    global $xoopsDB;
    $data     = [];
    $class_id = (string) $class_id;

    if ('all' === $mode) {
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('e_student') . '` ORDER BY `class_id`, `class_sit_num`';
        $result = Utility::query($sql);
    } elseif ('grade' === $mode) {
        $grade  = substr($class_id, 0, 1) . '%';
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('e_student') . '` WHERE `class_id` LIKE ? ORDER BY `class_id`, `class_sit_num`';
        $result = Utility::query($sql, 's', [$grade]);
    } else {
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('e_student') . '` WHERE `class_id` = ? ORDER BY `class_sit_num`';
        $result = Utility::query($sql, 's', [$class_id]);
    }

    if ($result) {
        while ($stud = $xoopsDB->fetchArray($result)) {
            $data[$stud['stud_id']] = $stud;
        }
    }

    return $data;
}

function get_class_all_sit_id($class_id)
{
    //取得該班的學生座號串列
    global $xoopsDB;
    $nums     = [];
    $class_id = (string) $class_id;
    $sql      = 'SELECT `class_sit_num` FROM `' . $xoopsDB->prefix('e_student') . '` WHERE `class_id` = ? ORDER BY `class_sit_num`';
    $result   = Utility::query($sql, 's', [$class_id]);
    if ($result) {
        while ($stud = $xoopsDB->fetchArray($result)) {
            $nums[] = (string) $stud['class_sit_num'];
        }
    }

    return implode(' ', $nums);
}

function get_class_teacher_list()
{
    //取得全部級任名冊
    global $xoopsDB;
    $class_id = [];
    $sql      = 'SELECT t.`uid`, t.`class_id`, u.`name` FROM `' . $xoopsDB->prefix('e_classteacher') . '` t, `' . $xoopsDB->prefix('users') . '` u WHERE t.`uid` = u.`uid`';
    $result   = Utility::query($sql);
    if ($result) {
        while ($data_row = $xoopsDB->fetchArray($result)) {
            $class_id[$data_row['class_id']] = $data_row['name'];
        }
    }

    return $class_id;
}

function get_my_class_id($uid = 0)
{
    //取得 $uid 的任教班級
    global $xoopsDB, $xoopsUser;
    $class_id = '';
    $uid      = (int) $uid;

    if (!$uid) {
        if (!isset($xoopsUser) || !is_object($xoopsUser)) {
            return '';
        }
        $uid = (int) $xoopsUser->uid();
    }

    $sql    = 'SELECT `class_id` FROM `' . $xoopsDB->prefix('e_classteacher') . '` WHERE `uid` = ?';
    $result = Utility::query($sql, 'i', [$uid]);
    if ($result) {
        while ($data_row = $xoopsDB->fetchArray($result)) {
            $class_id = (string) $data_row['class_id'];
        }
    }

    //使用 email 再次查看（額外指定班級填報人）
    if (isset($xoopsUser) && is_object($xoopsUser) && (int) $xoopsUser->uid() === $uid) {
        $email = trim((string) $xoopsUser->email());
        if ('' !== $email) {
            $sql    = 'SELECT `class_id` FROM `' . $xoopsDB->prefix('sign_manager') . '` WHERE `user_email` = ?';
            $result = Utility::query($sql, 's', [$email]);
            if ($result) {
                while ($data_row = $xoopsDB->fetchArray($result)) {
                    $class_id = (string) $data_row['class_id'];
                }
            }
        }
    }

    return $class_id;
}

//=====================================================
function get_sign_kind($id = 0, $mode = 'list', $class_id = '', $isAdmin = false)
{
    //取得填報項目 ($id 指定單筆資料， list/admin 列出全部(填報)/管理， $class_id 班級判斷可否填報)
    global $xoopsDB;
    $data = [];
    $id   = (int) $id;

    if ($id > 0) {
        //單筆記錄
        $sql    = 'SELECT *, (`end_date` >= (NOW() - INTERVAL 1 DAY)) AS `cando`, (DATEDIFF(`end_date`, NOW()) + 1) AS `d_days` FROM `'
            . $xoopsDB->prefix('sign_kind') . '` WHERE `id` = ?';
        $result = Utility::query($sql, 'i', [$id]);
    } else {
        $sql    = 'SELECT *, (`end_date` >= (NOW() - INTERVAL 1 DAY)) AS `cando`, (DATEDIFF(`end_date`, NOW()) + 1) AS `d_days` FROM `'
            . $xoopsDB->prefix('sign_kind') . '` ORDER BY `cando` DESC, `id` DESC LIMIT 0, 15';
        $result = Utility::query($sql);
    }

    if (!$result) {
        return $data;
    }

    while ($row = $xoopsDB->fetchArray($result)) {
        //每筆資料重置陣列，避免前筆資料殘留
        $fi_list       = [];
        $field_get_set = [];
        $grade_set     = [];

        //把輸入欄位轉換陣列  F1__欄名__格式__欄寬__預設值##
        $i  = 0;
        $fi = preg_split('/##/', (string) ($row['input_data_item'] ?? ''));
        foreach ($fi as $v) {
            if ('' !== trim($v)) {
                ++$i;
                $parts = array_pad(preg_split('/__/', $v), 5, '');
                //如果欄寬未設定或超出範圍
                $width = (int) $parts[3];
                if ($width < 1 || $width > 3) {
                    $width = 1;
                }
                $parts[3]    = $width;
                //如有選項，把逗號切開
                $parts[5]    = array_map('trim', explode(',', (string) $parts[4]));
                $fi_list[$i] = $parts;
            }
        }
        $row['field_input'] = $fi_list;

        //把擷取欄位轉換陣列  birthday,class_sit_num, 以逗號作分隔的資料欄名
        $field_get_array = explode(',', (string) ($row['get_data_item'] ?? ''));
        foreach ($field_get_array as $v) {
            $v = trim($v);
            if ('' !== $v) {
                $field_get_set[$v] = $v;
            }
        }
        $row['field_get'] = $field_get_set;

        //年級限制轉成陣列
        $grade_array = explode(',', (string) ($row['input_classY'] ?? ''));
        foreach ($grade_array as $v) {
            $v = trim($v);
            if ('' !== $v) {
                $grade_set[$v] = $v;
            }
        }
        $row['grade'] = $grade_set;

        //有班級查看
        if ('' !== (string) $class_id && '0' !== (string) $class_id) {
            $row['need']    = in_array(substr((string) $class_id, 0, 1), $grade_set, true);
            $row['inputed'] = check_class_input((int) $row['id'], (string) $class_id);
        } else {
            $row['need']    = true;
            $row['inputed'] = 0;
        }
        if ($isAdmin) {
            $row['need'] = true;
        }

        $row['uid'] = (int) $row['admin'];
        //取得管理員姓名
        $uid_name = \XoopsUser::getUnameFromId($row['uid'], 1);
        if (empty($uid_name)) {
            $uid_name = \XoopsUser::getUnameFromId($row['uid'], 0);
        }
        $row['admin'] = (string) $uid_name;

        $data[$row['id']] = $row;
    }

    return $data;
}

//檢查班級是否已填報過了
function check_class_input($kid, $class_id)
{
    global $xoopsDB;
    $cc     = 0;
    $sql    = 'SELECT COUNT(*) AS `cc` FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `class_id` = ?';
    $result = Utility::query($sql, 'is', [(int) $kid, (string) $class_id]);
    if ($result && ($row = $xoopsDB->fetchArray($result))) {
        $cc = (int) $row['cc'];
    }

    return $cc;
}

function get_sign_kind_item()
{
    //取得填報項目只有代號、名稱
    global $xoopsDB;
    $data   = [];
    $sql    = 'SELECT `id`, `title` FROM `' . $xoopsDB->prefix('sign_kind') . '` ORDER BY `id` DESC';
    $result = Utility::query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $data[$row['id']] = $row['title'];
        }
    }

    return $data;
}

function sum_sign_data()
{
    //統計已填報班數
    global $xoopsDB;
    $data   = [];
    $sql    = 'SELECT `kind`, COUNT(`class_id`) AS `cc` FROM ('
        . 'SELECT `kind`, `class_id` FROM `' . $xoopsDB->prefix('sign_data') . '` GROUP BY `kind`, `class_id`'
        . ') ss GROUP BY `kind`';
    $result = Utility::query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $data[$row['kind']] = (int) $row['cc'];
        }
    }

    return $data;
}

function get_all_sign_list($id)
{
    //統計應填報班級
    global $xoopsDB;
    $data          = [];
    $sign_class    = [];
    $sign_class_no = [];
    $id            = (int) $id;

    //應該填報的年級
    $sql    = 'SELECT `input_classY` FROM `' . $xoopsDB->prefix('sign_kind') . '` WHERE `id` = ?';
    $result = Utility::query($sql, 'i', [$id]);
    $row    = $result ? $xoopsDB->fetchArray($result) : null;
    if (!$row) {
        return $data;
    }
    $class_Y = array_filter(array_map('trim', explode(',', (string) ($row['input_classY'] ?? ''))), static function ($v) {
        return '' !== $v;
    });

    //全部班級
    $all_class = get_class_list();

    //有填報的班級人數統計
    $sql    = 'SELECT `class_id`, COUNT(*) AS `cc` FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? GROUP BY `class_id`';
    $result = Utility::query($sql, 'i', [$id]);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $sign_class[$row['class_id']] = (int) $row['cc'];
        }
    }

    //有填報的班級，但為 -99 即無人要報名
    $sql    = 'SELECT `class_id`, COUNT(*) AS `cc` FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `order_pos` = -99 GROUP BY `class_id`';
    $result = Utility::query($sql, 'i', [$id]);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $sign_class_no[$row['class_id']] = (int) $row['cc'];
        }
    }

    //選擇只列出需填報班級
    foreach ($all_class as $k => $v) {
        if (in_array(substr((string) $k, 0, 1), $class_Y, true)) {
            $count = $sign_class[$k] ?? 0;
            $no    = $sign_class_no[$k] ?? 0;
            if (1 === $count && $no > 0) {
                $data[$k] = '無人報名';
            } else {
                $data[$k] = $count;
            }
        }
    }

    return $data;
}

function get_sign_data($kind_id, $class_id)
{
    //取得該項的填報學生，$class_id = 'all' 表示全部，order_pos = -99 代表已填報無學生參加
    global $xoopsDB;
    $data    = [];
    $kind_id = (int) $kind_id;

    if ('all' !== $class_id) {
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `order_pos` <> -99 AND `class_id` = ? ORDER BY `class_id`, `order_pos`';
        $result = Utility::query($sql, 'is', [$kind_id, (string) $class_id]);
    } else {
        $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ? AND `order_pos` <> -99 ORDER BY `class_id`, `order_pos`';
        $result = Utility::query($sql, 'i', [$kind_id]);
    }

    if (!$result) {
        return $data;
    }

    while ($row = $xoopsDB->fetchArray($result)) {
        //輸入值  F1__值##
        $fi = preg_split('/##/', (string) ($row['data_input'] ?? ''));
        foreach ($fi as $v) {
            if ('' !== trim($v)) {
                $parts               = array_pad(preg_split('/__/', $v, 2), 2, '');
                $row['in_' . $parts[0]] = $parts[1];
            }
        }

        //擷取欄  name:王小明,birthday:2015-01-01,
        $show_data     = '';
        $get_stud_data = [];

        $fi = explode(',', (string) ($row['data_get'] ?? ''));
        foreach ($fi as $v) {
            if ('' !== trim($v)) {
                $parts = array_pad(explode(':', $v, 2), 2, '');
                $fn    = trim($parts[0]);
                $fv    = trim($parts[1]);
                if ('' !== $fn) {
                    $get_stud_data[$fn] = $fv;
                    $show_data .= '<span class="badge bg-secondary text-white me-1">' . htmlspecialchars($fv, ENT_QUOTES, 'UTF-8') . '</span>';
                }
            }
        }

        $order_pos    = (int) $row['order_pos'];
        $safe_data_get = htmlspecialchars((string) ($row['data_get'] ?? ''), ENT_QUOTES, 'UTF-8');
        $row['get_hide'] = '<button type="button" class="btn btn-sm btn-danger del me-1" aria-label="清除第 ' . $order_pos . ' 筆學生資料" title="清除此筆學生資料">'
            . '<i class="fa fa-times" aria-hidden="true"></i><span class="visually-hidden">刪除</span></button>'
            . $show_data
            . '<input type="hidden" name="get_data[' . $order_pos . ']" id="get_data_' . $order_pos . '" value="' . $safe_data_get . '">';

        $row['get_field_2']                     = $get_stud_data;
        $data[$row['class_id']][$order_pos] = $row;
    }

    return $data;
}

function delete_sign_kind($kind_id)
{
    //刪除整份填報
    global $xoopsDB;
    $kind_id = (int) $kind_id;

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ?';
    Utility::query($sql, 'i', [$kind_id]);

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('sign_kind') . '` WHERE `id` = ?';
    Utility::query($sql, 'i', [$kind_id]);
}

function clear_sign_kind($kind_id)
{
    //清空填報資料
    global $xoopsDB;
    $kind_id = (int) $kind_id;

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('sign_data') . '` WHERE `kind` = ?';
    Utility::query($sql, 'i', [$kind_id]);
}

function get_student_data_array($class_id, $class_sit_id, $tid, $fi)
{
    //由班級、座號、所在格、匯出欄取得學生資料
    global $xoopsDB, $DEF_SET;

    $class_id     = (string) $class_id;
    $class_sit_id = (int) $class_sit_id;
    if ('' === $class_id || $class_sit_id <= 0) {
        return null;
    }

    $sql    = 'SELECT * FROM `' . $xoopsDB->prefix('e_student') . '` WHERE `class_id` = ? AND `class_sit_num` = ? LIMIT 1';
    $result = Utility::query($sql, 'si', [$class_id, $class_sit_id]);
    $data   = $result ? $xoopsDB->fetchArray($result) : null;

    if (!$data) {
        return null;
    }

    //擷取格號（安全驗證為整數）
    $tid_parts = explode('_', (string) $tid);
    $row_idx   = isset($tid_parts[1]) ? (int) $tid_parts[1] : 0;

    $allowed_fields = array_keys($DEF_SET['export']);
    $stud_name      = (string) ($data['name'] ?? '');
    $safe_name      = htmlspecialchars($stud_name, ENT_QUOTES, 'UTF-8');

    $show_data = '<button type="button" class="btn btn-sm btn-danger del me-1" aria-label="清除第 ' . $row_idx . ' 筆學生資料" title="清除此筆學生資料">'
        . '<i class="fa fa-times" aria-hidden="true"></i><span class="visually-hidden">刪除</span></button>'
        . '<span class="badge bg-secondary text-white me-1">' . $safe_name . '</span>';

    $hide_data  = 'name:' . $stud_name . ',';
    $field_get  = explode(',', (string) $fi);
    $json_array = [
        'name' => $stud_name,
    ];

    foreach ($field_get as $v) {
        $v = trim($v);
        //僅允許白名單欄位，防止任意資料表欄位外洩
        if ('' !== $v && in_array($v, $allowed_fields, true) && isset($data[$v]) && '' !== (string) $data[$v]) {
            $val_str   = (string) $data[$v];
            $show_data .= '<span class="badge bg-secondary text-white me-1">' . htmlspecialchars($val_str, ENT_QUOTES, 'UTF-8') . '</span>';
            $hide_data .= $v . ':' . $val_str . ',';
        }
    }

    $safe_hide_data          = htmlspecialchars($hide_data, ENT_QUOTES, 'UTF-8');
    $json_array['hide_data'] = $hide_data;
    $json_array['html']      = $show_data
        . '<input type="hidden" name="get_data[' . $row_idx . ']" id="get_data_' . $row_idx . '" value="' . $safe_hide_data . '">';

    return $json_array;
}
