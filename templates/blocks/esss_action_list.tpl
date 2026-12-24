<{if !empty($block)}>
  <ul class="list-group">
    <{foreach from=$block item=action}>
      <li class="list-group-item d-flex align-items-center gap-2">
        <span class="badge bg-info text-dark">報名</span>
        <a href="<{$xoops_url}>/modules/es_stud_sign/index.php?id=<{$action.id|string_format:'%d'}>"><{$action.title|escape:'html'}></a>
      </li>
    <{/foreach}>
  </ul>
<{else}>
  <p class="text-muted small mb-0">目前沒有進行中的報名項目。</p>
<{/if}>
