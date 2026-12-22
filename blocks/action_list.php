<?php

use XoopsModules\Tadtools\Utility;

// 可報名活動一覽
function action_list($options)
{
    global $xoopsDB;
    $block = [];

    if (!class_exists('XoopsModules\Tadtools\Utility') && file_exists(XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php')) {
        require_once XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
    }

    $sql    = 'SELECT `id`, `title` FROM `' . $xoopsDB->prefix('sign_kind') . '` WHERE `end_date` >= (NOW() - INTERVAL 1 DAY) ORDER BY `id` DESC';
    $result = Utility::query($sql);
    if ($result) {
        while ($row = $xoopsDB->fetchArray($result)) {
            $block[] = [
                'id'    => (int) $row['id'],
                'title' => (string) $row['title'],
            ];
        }
    }

    return $block;
}
