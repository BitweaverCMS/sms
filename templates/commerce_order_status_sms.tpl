{* sms: "SMS Customer" box on the admin order status form (commerce_order_status_form_tpl) *}
{sms_order_text_form order=$gBitOrder}
{if $smsOrderText}
<div id="sms-section">
	{forminput label="checkbox"}
		<input name="{$smsOrderText.field_send}" type="checkbox" value="y" id="notify_sms"> {booticon iname="fa-mobile-screen-button" iexplain="SMS"} {tr}SMS Customer{/tr}
		{if $smsOrderText.consent}
			<span class="text-success small">{tr}Opted in to texts{/tr} {$smsOrderText.consent.consented_at|date_format:"%Y-%m-%d"}</span>
		{else}
			<span class="text-muted small">{tr}Not opted in to texts: a text will not be sent.{/tr}</span>
		{/if}
	{/forminput}
	<div id="sms-details" style="display:none">
		<div class="form-group">
			<label for="sms_to">{tr}SMS To{/tr}</label>
			<input type="tel" name="{$smsOrderText.field_to}" id="sms_to" class="form-control" value="{$smsOrderText.phone|escape}"/>
		</div>
		<div class="form-group">
			<label for="sms_message">{tr}SMS Message{/tr}</label>
			<input type="text" name="{$smsOrderText.field_message}" id="sms_message" class="form-control" value="{$smsOrderText.default_message|escape}"/>
			{formhelp note="The brand name is added to the start of the text."}
		</div>
	</div>
</div>
<script>
$(function() {
	$('#notify_sms').on('change', function() {
		$('#sms-details').toggle(this.checked);
	});
});
</script>
{/if}
