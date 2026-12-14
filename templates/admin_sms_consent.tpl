{* sms: admin opt-ins and send log (admin/consent.php) *}
<div class="page-header">
	<h1>{tr}Text Message Opt-Ins And Send Log{/tr}</h1>
	<a href="{$smarty.const.SMS_PKG_URL}admin/index.php">{tr}SMS Gateway Configuration{/tr}</a>
</div>
{formfeedback hash=$feedback}

<form method="get" class="row mb-3">
	<div class="col-xs-6 col-sm-3"><label for="phone">{tr}Phone{/tr}</label><input type="tel" name="phone" id="phone" class="form-control" value="{$search.phone|escape}"/></div>
	<div class="col-xs-6 col-sm-3"><label for="orders_id">{tr}Order Number{/tr}</label><input type="number" name="orders_id" id="orders_id" class="form-control" value="{$search.orders_id|escape}"/></div>
	<div class="col-xs-6 col-sm-3"><label for="user_id">{tr}Customer User ID{/tr}</label><input type="number" name="user_id" id="user_id" class="form-control" value="{$search.user_id|escape}"/></div>
	<div class="col-xs-6 col-sm-3"><label>&nbsp;</label><div><button type="submit" class="btn btn-default">{booticon iname="fa-magnifying-glass"} {tr}Search{/tr}</button> {if $filter}<a class="btn btn-link" href="?">{tr}Show All{/tr}</a>{/if}</div></div>
</form>

<h2>{tr}Opt-Ins{/tr}</h2>
<table class="table table-condensed">
	<thead><tr><th>{tr}Phone{/tr}</th><th>{tr}Purpose{/tr}</th><th>{tr}Signed Up{/tr}</th><th>{tr}How{/tr}</th><th>{tr}Order{/tr}</th><th>{tr}User{/tr}</th><th>{tr}Stopped{/tr}</th><th>{tr}Wording Shown{/tr}</th><th></th></tr></thead>
	<tbody>
	{foreach from=$consents item=row}
		<tr>
			<td><a href="?phone={$row.phone_e164|escape:url}">{$row.phone_e164|escape}</a></td>
			<td>{$row.purpose|escape}</td>
			<td>{$row.consented_at|date_format:"%Y-%m-%d %H:%M"}<br/><small>{$row.ip_address|escape}</small></td>
			<td>{$row.source|escape}</td>
			<td>{if $row.orders_id}<a href="{$smarty.const.BITCOMMERCE_PKG_URL}admin/orders.php?oID={$row.orders_id}">{$row.orders_id}</a>{/if}</td>
			<td>{if $row.user_id}<a href="?user_id={$row.user_id}">{$row.user_id}</a>{/if}</td>
			<td>{if $row.revoked_at}{$row.revoked_at|date_format:"%Y-%m-%d %H:%M"} ({$row.revoked_source|escape}){/if}</td>
			<td><small>{$row.disclosure_text|escape}</small></td>
			<td>{if !$row.revoked_at}
				{form}<input type="hidden" name="revoke_phone" value="{$row.phone_e164|escape}"/><button type="submit" class="btn btn-default btn-xs" onclick="return confirm('{tr}Stop all texts to this number?{/tr}');">{tr}Stop Texts{/tr}</button>{/form}
			{/if}</td>
		</tr>
	{foreachelse}
		<tr><td colspan="9">{tr}No opt-ins found.{/tr}</td></tr>
	{/foreach}
	</tbody>
</table>

<h2>{tr}Send Log{/tr}</h2>
<p class="help-block">{tr}One row per text sent, held back or refused, and per reply received (in_stop, in_start, in_help, in_other). Message wording is not stored.{/tr}</p>
<table class="table table-condensed">
	<thead><tr><th>{tr}When{/tr}</th><th>{tr}Phone{/tr}</th><th>{tr}Status{/tr}</th><th>{tr}Purpose{/tr}</th><th>{tr}Order{/tr}</th><th>{tr}Gateway{/tr}</th><th>{tr}Provider ID{/tr}</th><th>{tr}Note{/tr}</th></tr></thead>
	<tbody>
	{foreach from=$messageLog item=row}
		<tr>
			<td>{$row.created_at|date_format:"%Y-%m-%d %H:%M"}</td>
			<td>{if $row.phone_e164}<a href="?phone={$row.phone_e164|escape:url}">{$row.phone_e164|escape}</a>{/if}</td>
			<td>{$row.status|escape}</td>
			<td>{$row.purpose|escape}</td>
			<td>{if $row.orders_id}<a href="{$smarty.const.BITCOMMERCE_PKG_URL}admin/orders.php?oID={$row.orders_id}">{$row.orders_id}</a>{/if}</td>
			<td>{$row.gateway|escape}</td>
			<td><small>{$row.provider_message_id|escape}</small></td>
			<td><small>{$row.error_text|escape}</small></td>
		</tr>
	{foreachelse}
		<tr><td colspan="8">{tr}No log rows found.{/tr}</td></tr>
	{/foreach}
	</tbody>
</table>

<h2>{tr}Replies (STOP, HELP){/tr}</h2>
<p>{tr}Set this as the incoming message webhook (HTTP POST) on the number or messaging service:{/tr} <code>{$webhookUrl|escape}</code></p>
