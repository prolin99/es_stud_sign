<{$toolbar|default:''}>

<{if !empty($data.kind_in)}>
  <{foreach key=key item=sign from=$data.kind_in}>
    <{assign var="i" value=1}>

    <{if !empty($data.admin)}>
      <form action="index.php?id=<{$sign.id|string_format:'%d'}>" method="post" class="mb-3">
        <div class="row g-2 align-items-center">
          <div class="col-auto">
            <label for="admin_class_id" class="col-form-label fw-bold">班級：</label>
          </div>
          <div class="col-12 col-sm-5 col-md-4">
            <select id="admin_class_id" name="admin_class_id" class="form-select form-control" onchange="this.form.submit();">
              <{foreach key=cid item=cname from=$data.class_list_c}>
                <option value="<{$cid|escape:'html'}>" <{if $cid == $data.sel_class}>selected<{/if}>><{$cname|escape:'html'}></option>
              <{/foreach}>
            </select>
          </div>
          <div class="col-auto">
            <span class="badge bg-danger text-white p-2" role="status">管理員權限</span>
          </div>
        </div>
      </form>
    <{else}>
      <h2 class="h4 mb-3">
        班級：<{$data.class_list_c[$data.sel_class]|default:$data.sel_class|escape:'html'}>
      </h2>
    <{/if}>

    <form action="index.php" method="post" id="sign_form">
      <{$XOOPS_TOKEN|default:''}>
      <fieldset>
        <legend class="visually-hidden"><{$sign.title|escape:'html'}> 報名表單</legend>

        <div class="alert alert-info text-dark mb-3">
          <h2 class="h4 alert-heading mb-2"><{$sign.title|escape:'html'}></h2>
          <div><{$sign.doc|escape:'html'|nl2br}></div>
        </div>

        <{if empty($data.my_class)}>
          <div class="alert alert-success text-dark mb-3">
            <label for="q_input" class="form-label fw-bold">
              快速輸入區（輸入學生座號，多人時以空白分隔；移開或按下「取資料」後會自動擷取資料，尚未完成報名）
            </label>
            <div class="row g-2 align-items-center">
              <div class="col-12 col-md-6">
                <input type="text" class="form-control" id="q_input" placeholder="輸入學生座號，多人時以空白分隔" data-fields="<{$sign.get_data_item|escape:'html'}>" aria-describedby="q_input_help">
              </div>
              <div class="col-12 col-md-6 d-flex flex-wrap gap-2">
                <button type="button" class="btn btn-primary" id="btn_q_fetch" data-fields="<{$sign.get_data_item|escape:'html'}>">取資料</button>
                <button type="button" class="btn btn-success" id="btn_all" data-fields="<{$sign.get_data_item|escape:'html'}>" title="把全班的學生座號全部填報，用於全體調查表">全班都填</button>
              </div>
            </div>
            <div id="q_input_help" class="form-text text-dark">輸入完成後請記得點選下方「報名完成」按鈕儲存。</div>
          </div>
        <{/if}>

        <div id="ajax_status" class="small text-muted mb-2" aria-live="polite" role="status"></div>

        <!-- 正取資料輸入 -->
        <h3 class="h5 mt-3 mb-2">正取資料輸入（直接輸入座號，自動轉換姓名）</h3>
        <div class="row g-2 mb-2 fw-bold d-none d-md-flex" aria-hidden="true">
          <div class="col-md-4"><span class="badge bg-info text-dark w-100 py-2">順序. 座號 / 姓名</span></div>
          <{foreach key=fk item=fi from=$sign.field_input}>
            <div class="col-md-<{$fi[3]|string_format:'%d'}>"><span class="badge bg-info text-dark w-100 py-2"><{$fi[1]|escape:'html'}></span></div>
          <{/foreach}>
          <div class="col-md-4"><span class="badge bg-info text-dark w-100 py-2">匯出資料欄</span></div>
        </div>

        <{section name=ti start=0 loop=$sign.stud_get step=1}>
          <{assign var="cur_row" value=$data.my_class[$data.sel_class][$i]|default:null}>
          <{assign var="cur_name" value=$cur_row.stud_name|default:''}>
          <div class="row g-2 mb-2 align-items-center sign-row" data-ord-id="<{$i}>">
            <div class="col-12 col-md-4">
              <label for="sitid_<{$i}>" class="visually-hidden">正取第 <{$i}> 順位座號或姓名</label>
              <input class="form-control sitid" id="sitid_<{$i}>" name="num_id[<{$i}>]" value="<{$cur_name|escape:'html'}>" type="text" title="第 <{$i}> 順位：輸入座號才能擷取出資料" placeholder="<{$i}>. 座號或姓名" data-fields="<{$sign.get_data_item|escape:'html'}>">
            </div>

            <{foreach key=fk item=fi from=$sign.field_input}>
              <{assign var="bar" value="in_"|cat:$fi[0]}>
              <{assign var="field_val" value=$fi[4]|default:''}>
              <{if $cur_name != ''}>
                <{assign var="field_val" value=$cur_row[$bar]|default:''}>
              <{/if}>

              <{if $fi[2] == 'd'}>
                <div class="col-12 col-md-<{$fi[3]|string_format:'%d'}>">
                  <input class="form-control self_input" data-dmode="<{$fi[2]|escape:'html'}>" name="in_<{$fi[0]|escape:'html'}>[<{$i}>]" type="date" aria-label="正取第 <{$i}> 順位 <{$fi[1]|escape:'html'}>" title="<{$fi[1]|escape:'html'}>" value="<{$field_val|escape:'html'}>">
                </div>
              <{elseif $fi[2] == 'o'}>
                <{assign var="my_selected" value=0}>
                <{if $cur_name != ''}>
                  <{assign var="my_selected" value=$cur_row[$bar]|default:0}>
                <{/if}>
                <div class="col-12 col-md-<{$fi[3]|string_format:'%d'}>">
                  <select name="in_<{$fi[0]|escape:'html'}>[<{$i}>]" class="form-select form-control self_input" aria-label="正取第 <{$i}> 順位 <{$fi[1]|escape:'html'}>">
                    <{foreach key=opt_k item=opt_v from=$fi[5]}>
                      <option value="<{$opt_k|escape:'html'}>" <{if $opt_k == $my_selected}>selected<{/if}>><{$opt_v|escape:'html'}></option>
                    <{/foreach}>
                  </select>
                </div>
              <{else}>
                <div class="col-12 col-md-<{$fi[3]|string_format:'%d'}>">
                  <input class="form-control self_input" data-dmode="<{$fi[2]|escape:'html'}>" name="in_<{$fi[0]|escape:'html'}>[<{$i}>]" type="<{if $fi[2] == 'n'}>number<{else}>text<{/if}>" aria-label="正取第 <{$i}> 順位 <{$fi[1]|escape:'html'}>" title="<{$fi[1]|escape:'html'}>" placeholder="<{$fi[1]|escape:'html'}>" value="<{$field_val|escape:'html'}>">
                </div>
              <{/if}>
            <{/foreach}>

            <div class="col-12 col-md-4 d-flex flex-wrap align-items-center" id="get_<{$i}>">
              <{$cur_row.get_hide|default:''}>
            </div>
          </div>
          <{assign var="i" value=$i+1}>
        <{/section}>

        <!-- 備取區 -->
        <{if $sign.stud_get_more > 0}>
          <h3 class="h5 mt-4 mb-2">備取資料輸入（直接輸入座號修改）</h3>
          <{section name=ti_more start=0 loop=$sign.stud_get_more step=1}>
            <{assign var="cur_row" value=$data.my_class[$data.sel_class][$i]|default:null}>
            <{assign var="cur_name" value=$cur_row.stud_name|default:''}>
            <div class="row g-2 mb-2 align-items-center sign-row" data-ord-id="<{$i}>">
              <div class="col-12 col-md-4">
                <label for="sitid_<{$i}>" class="visually-hidden">備取第 <{$i}> 順位座號或姓名</label>
                <input class="form-control sitid" id="sitid_<{$i}>" name="num_id[<{$i}>]" value="<{$cur_name|escape:'html'}>" type="text" title="第 <{$i}> 順位：輸入座號才能擷取出資料" placeholder="<{$i}>. 座號或姓名" data-fields="<{$sign.get_data_item|escape:'html'}>">
              </div>

              <{foreach key=fk item=fi from=$sign.field_input}>
                <{assign var="bar" value="in_"|cat:$fi[0]}>
                <{assign var="field_val" value=$fi[4]|default:''}>
                <{if $cur_name != ''}>
                  <{assign var="field_val" value=$cur_row[$bar]|default:''}>
                <{/if}>

                <{if $fi[2] == 'd'}>
                  <div class="col-12 col-md-<{$fi[3]|string_format:'%d'}>">
                    <input class="form-control self_input" data-dmode="<{$fi[2]|escape:'html'}>" name="in_<{$fi[0]|escape:'html'}>[<{$i}>]" type="date" aria-label="備取第 <{$i}> 順位 <{$fi[1]|escape:'html'}>" title="<{$fi[1]|escape:'html'}>" value="<{$field_val|escape:'html'}>">
                  </div>
                <{elseif $fi[2] == 'o'}>
                  <{assign var="my_selected" value=0}>
                  <{if $cur_name != ''}>
                    <{assign var="my_selected" value=$cur_row[$bar]|default:0}>
                  <{/if}>
                  <div class="col-12 col-md-<{$fi[3]|string_format:'%d'}>">
                    <select name="in_<{$fi[0]|escape:'html'}>[<{$i}>]" class="form-select form-control self_input" aria-label="備取第 <{$i}> 順位 <{$fi[1]|escape:'html'}>">
                      <{foreach key=opt_k item=opt_v from=$fi[5]}>
                        <option value="<{$opt_k|escape:'html'}>" <{if $opt_k == $my_selected}>selected<{/if}>><{$opt_v|escape:'html'}></option>
                      <{/foreach}>
                    </select>
                  </div>
                <{else}>
                  <div class="col-12 col-md-<{$fi[3]|string_format:'%d'}>">
                    <input class="form-control self_input" data-dmode="<{$fi[2]|escape:'html'}>" name="in_<{$fi[0]|escape:'html'}>[<{$i}>]" type="<{if $fi[2] == 'n'}>number<{else}>text<{/if}>" aria-label="備取第 <{$i}> 順位 <{$fi[1]|escape:'html'}>" title="<{$fi[1]|escape:'html'}>" placeholder="<{$fi[1]|escape:'html'}>" value="<{$field_val|escape:'html'}>">
                  </div>
                <{/if}>
              <{/foreach}>

              <div class="col-12 col-md-4 d-flex flex-wrap align-items-center" id="get_<{$i}>">
                <{$cur_row.get_hide|default:''}>
              </div>
            </div>
            <{assign var="i" value=$i+1}>
          <{/section}>
        <{/if}>

        <input type="hidden" name="now_class" value="<{$data.sel_class|escape:'html'}>">
        <input type="hidden" name="now_kind" value="<{$sign.id|string_format:'%d'}>">

        <div class="mt-4 d-flex flex-wrap gap-2">
          <button type="submit" class="btn btn-success" name="ADD" value="add">報名完成</button>
          <{if empty($data.my_class)}>
            <button type="submit" class="btn btn-danger" name="Submit_emp" value="empt" title="如果班上沒有學生符合或要參加，按下這鍵代表貴班已填報過了的記號。">班上沒有學生要報名</button>
          <{/if}>
          <a href="index.php" class="btn btn-secondary">返回列表</a>
        </div>
      </fieldset>
    </form>
  <{/foreach}>

  <script>
    (function($) {
      'use strict';

      var selClass = '<{$data.sel_class|escape:"javascript"}>';
      var allSitList = '<{$data.class_sit_num_list|default:""|escape:"javascript"}>';

      function isValidSeatNumber(val) {
        return /^\d+$/.test($.trim(val));
      }

      function setStatus(msg) {
        $('#ajax_status').text(msg);
      }

      function getdata(class_id, tid, sit_id, get_f) {
        sit_id = $.trim(sit_id);
        if (!isValidSeatNumber(sit_id)) {
          return;
        }
        var splits = tid.split('_');
        var iid = splits[1];
        if (!iid || $('#sitid_' + iid).length === 0) {
          return;
        }

        $.ajax({
          url: 'ajax_get_stud_data.php',
          type: 'GET',
          dataType: 'json',
          data: {
            class_id: class_id,
            class_sit_id: sit_id,
            tid: tid,
            fi: get_f || ''
          }
        })
        .done(function(res) {
          if (res && res.ok) {
            $('#sitid_' + iid).val(res.name);
            $('#get_' + iid).html(res.html);
            setStatus('已載入第 ' + iid + ' 順位學生：' + res.name);
          } else {
            var msg = (res && res.message) ? res.message : '查無此座號學生資料';
            setStatus('座號 ' + sit_id + '：' + msg);
          }
        })
        .fail(function(xhr) {
          var msg = '取得學生資料失敗，請稍後再試。';
          if (xhr.responseJSON && xhr.responseJSON.message) {
            msg = xhr.responseJSON.message;
          }
          setStatus(msg);
        });
      }

      function fetchFromQuickInput(rawStr, get_f) {
        var tokens = $.trim(rawStr).split(/\s+/).filter(function(item) {
          return item.length > 0;
        });
        if (tokens.length === 0) {
          setStatus('請先輸入學生座號。');
          return;
        }
        for (var idx = 0; idx < tokens.length; idx++) {
          var rowNum = idx + 1;
          getdata(selClass, 'sitid_' + rowNum, tokens[idx], get_f);
        }
      }

      $(function() {
        // 單筆座號變更時自動擷取資料
        $('.sitid').on('change', function() {
          var tid = $(this).attr('id');
          var sit_id = $(this).val();
          var get_f = $(this).data('fields') || '';
          getdata(selClass, tid, sit_id, get_f);
        }).on('focus', function() {
          $(this).select();
        });

        // 快速輸入欄變更或按下取資料按鈕
        $('#q_input').on('change', function() {
          fetchFromQuickInput($(this).val(), $(this).data('fields') || '');
        });

        $('#btn_q_fetch').on('click', function() {
          fetchFromQuickInput($('#q_input').val(), $(this).data('fields') || '');
        });

        // 全班都填
        $('#btn_all').on('click', function() {
          fetchFromQuickInput(allSitList, $(this).data('fields') || '');
        });

        // 清除單筆報名記錄
        $(document).on('click', '.del', function() {
          var row = $(this).closest('.sign-row');
          var iid = row.data('ord-id');
          if (iid) {
            $('#sitid_' + iid).val('').focus();
            $('#get_' + iid).empty();
            setStatus('已清除第 ' + iid + ' 順位學生資料。');
          }
        });

        // 數字欄位檢查
        $('.self_input').on('change', function() {
          var dtype = $(this).data('dmode');
          if (dtype === 'n') {
            var input = $.trim($(this).val());
            if (input !== '' && isNaN(Number(input))) {
              alert('欄位內容需要為數字，請再次檢查！');
              $(this).focus();
            }
          }
        });
      });
    })(jQuery);
  </script>

<{else}>
  <!-- 列出報名總表 -->
  <h2 class="h4 mb-3">班級報名項目列表</h2>
  <{if empty($data.kind)}>
    <div class="alert alert-secondary" role="status">目前還沒有報名表。</div>
  <{else}>
    <{foreach key=key item=sign from=$data.kind}>
      <div class="card mb-3">
        <div class="card-body">
          <div class="row g-2 align-items-center">
            <div class="col-12 col-md-2">
              <{if !empty($sign.cando)}>
                <{if !empty($sign.need)}>
                  <{if !empty($sign.inputed)}>
                    <a class="btn btn-info text-dark w-100" href="index.php?id=<{$sign.id|string_format:'%d'}>" title="已填寫過，再次修正！">修改</a>
                  <{else}>
                    <a class="btn btn-success w-100" href="index.php?id=<{$sign.id|string_format:'%d'}>" title="第一次輸入！">報名</a>
                  <{/if}>
                <{else}>
                  <span class="badge bg-secondary text-white d-inline-block w-100 py-2" title="所在的年級無需填報">無需填報</span>
                <{/if}>
              <{else}>
                <span class="badge bg-dark text-white d-inline-block w-100 py-2">過期</span>
              <{/if}>
            </div>

            <div class="col-12 col-md-5">
              <div class="alert alert-info text-dark mb-2 py-2">
                <span class="badge bg-primary text-white me-1"><{$sign.id|string_format:'%d'}></span>
                <strong><{$sign.title|escape:'html'}></strong>
              </div>
              <div class="ps-2"><{$sign.doc|escape:'html'|nl2br}></div>
            </div>

            <div class="col-6 col-md-2 text-md-center">
              <span class="text-muted small d-block">承辦人</span>
              <{$sign.admin|escape:'html'}>
            </div>

            <div class="col-6 col-md-3">
              <{if $sign.d_days > 0}>
                <span class="badge bg-info text-dark mb-1">還有 <{$sign.d_days|string_format:'%d'}> 天</span>
                <div class="small">填報年級：<{$sign.input_classY|escape:'html'}></div>
              <{else}>
                <span class="badge bg-secondary text-white">已截止</span>
              <{/if}>
            </div>
          </div>
        </div>
      </div>
    <{/foreach}>
  <{/if}>
<{/if}>
