{* sms: optional text-message opt-in on the checkout confirmation page (commerce_checkout_confirmation_tpl) *}
{if $smsOptIn}{sms_opt_in_offered order=$order assign=smsOffered}{/if}
{if $smsOptIn && $smsOffered}
{sms_order_phone order=$order assign=smsPhone}
{fieldset legend="Text Message Updates" class="width100p sms-opt-in"}
	<div class="checkbox">
		<label>
			<input type="checkbox" name="{$smsOptIn.field_check}" value="y" id="sms-opt-in-check"/>
			{$smsOptIn.disclosure|escape}
			{if $smsOptIn.terms_url}<a href="{$smsOptIn.terms_url|escape}" target="_blank" rel="noopener">{tr}Terms{/tr}</a>{/if}
			{if $smsOptIn.privacy_url}{if $smsOptIn.terms_url} &amp; {/if}<a href="{$smsOptIn.privacy_url|escape}" target="_blank" rel="noopener">{tr}Privacy Policy{/tr}</a>{/if}
		</label>
	</div>
	<div class="form-group" id="sms-opt-in-phone-group" style="display:none">
		<label for="sms-opt-in-phone">{tr}Mobile Number{/tr}</label>
		<input type="tel" name="{$smsOptIn.field_phone}" id="sms-opt-in-phone" class="form-control" value="{$smsPhone|escape}" autocomplete="tel"/>
		<p class="help-block">{tr}Optional. Not required to place your order.{/tr}</p>
	</div>
{/fieldset}
<script>
$(function() {
	$('#sms-opt-in-check').on('change', function() {
		$('#sms-opt-in-phone-group').toggle(this.checked);
		$('#sms-opt-in-phone').prop('required', this.checked);
	});
});
</script>
{/if}
