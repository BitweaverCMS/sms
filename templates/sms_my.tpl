{* sms: customer Text Message Settings page (my.php) *}
<div class="page-header">
	<h1>{tr}Text Message Settings{/tr}</h1>
</div>
{formfeedback hash=$feedback}

{if $smsActive}
	<p>{tr}These numbers get order and shipping text messages from{/tr} {$smsBrand|escape}. {tr}You can also reply STOP to any text.{/tr}</p>
	<table class="table">
		<thead><tr><th>{tr}Mobile Number{/tr}</th><th>{tr}Signed Up{/tr}</th><th></th></tr></thead>
		<tbody>
		{foreach from=$smsActive item=row}
			<tr>
				<td>{$row.phone_e164|escape}</td>
				<td>{$row.consented_at|date_format:"%Y-%m-%d"}</td>
				<td class="text-right">
					{form}
						<input type="hidden" name="stop_phone" value="{$row.phone_e164|escape}"/>
						<button type="submit" class="btn btn-default btn-sm">{booticon iname="fa-ban"} {tr}Stop Texts To This Number{/tr}</button>
					{/form}
				</td>
			</tr>
		{/foreach}
		</tbody>
	</table>
{else}
	<p>{tr}You are not signed up for text messages. You can sign up for order and shipping updates when you place an order.{/tr}</p>
{/if}

{if $smsStopped}
	<h4>{tr}Stopped{/tr}</h4>
	<ul class="list-unstyled">
	{foreach from=$smsStopped item=row}
		<li>{$row.phone_e164|escape} &ndash; {tr}stopped{/tr} {$row.revoked_at|date_format:"%Y-%m-%d"}</li>
	{/foreach}
	</ul>
{/if}
