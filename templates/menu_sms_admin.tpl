{strip}
{if $packageMenuTitle}<a href="#"> {tr}SMS{/tr}</a>{/if}
<ul class="{$packageMenuClass}">
	<li><a class="item" href="{$smarty.const.SMS_PKG_URL}admin/index.php">{tr}SMS Gateway Configuration{/tr}</a></li>
	<li><a class="item" href="{$smarty.const.SMS_PKG_URL}admin/consent.php">{tr}Text Message Opt-Ins And Send Log{/tr}</a></li>
</ul>
{/strip}
