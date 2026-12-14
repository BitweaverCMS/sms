{legend legend="SMS Gateway Configuration"}
<p><a class="btn btn-default" href="{$smarty.const.SMS_PKG_URL}admin/consent.php">{booticon iname="fa-list"} {tr}Text Message Opt-Ins And Send Log{/tr}</a></p>

{if $feedback.success}
<div class="alert alert-success">{$feedback.success}</div>
{/if}
{if $feedback.error}
<div class="alert alert-danger">{$feedback.error}</div>
{/if}

{form}
<h4>{tr}General Settings{/tr}</h4>
<table class="table table-striped">
	<thead>
		<tr><th width="35%">{tr}Setting{/tr}</th><th>{tr}Value{/tr}</th></tr>
	</thead>
	<tbody>
	{foreach from=$brokerKeys key=key item=meta}
		<tr>
			<td><label for="{$key}">{$meta.label}</label></td>
			<td>
			{if $meta.type == 'select'}
				<select name="{$key}" id="{$key}" class="form-control">
				{foreach from=$meta.options key=val item=label}
					<option value="{$val}"{if $currentConfig[$key] == $val} selected{/if}>{$label}</option>
				{/foreach}
				</select>
			{else}
				<input type="text" name="{$key}" id="{$key}" class="form-control" value="{$currentConfig[$key]|escape}"/>
			{/if}
			</td>
		</tr>
	{/foreach}
	</tbody>
</table>

{foreach from=$gatewayConfigKeys key=gwName item=gw}
<div id="sms-gw-{$gwName}" class="sms-gateway-section" style="display:none">
	<h4>{$gw.label} {tr}Settings{/tr}</h4>
	<table class="table table-striped">
		<thead>
			<tr><th width="35%">{tr}Setting{/tr}</th><th>{tr}Value{/tr}</th></tr>
		</thead>
		<tbody>
		{foreach from=$gw.keys key=key item=meta}
			<tr>
				<td><label for="{$key}">{$meta.label}</label></td>
				<td>
				{if $meta.type == 'password'}
					<input type="password" name="{$key}" id="{$key}" class="form-control" value="{$currentConfig[$key]|escape}" autocomplete="new-password"/>
				{elseif $meta.type == 'select'}
					<select name="{$key}" id="{$key}" class="form-control">
					{foreach from=$meta.options key=val item=label}
						<option value="{$val}"{if $currentConfig[$key] == $val} selected{/if}>{$label}</option>
					{/foreach}
					</select>
				{else}
					<input type="text" name="{$key}" id="{$key}" class="form-control" value="{$currentConfig[$key]|escape}"/>
				{/if}
				</td>
			</tr>
		{/foreach}
		</tbody>
	</table>
</div>
{/foreach}

<button type="submit" name="save_config" value="1" class="btn btn-primary">{tr}Save Configuration{/tr}</button>
{/form}

<script>
(function() {
	function showGateway(name) {
		document.querySelectorAll('.sms-gateway-section').forEach(function(el) {
			el.style.display = (el.id === 'sms-gw-' + name) ? '' : 'none';
		});
	}
	var sel = document.getElementById('sms_default_gateway');
	if (sel) {
		showGateway(sel.value);
		sel.addEventListener('change', function() { showGateway(this.value); });
	}
})();
</script>

{/legend}

{legend legend="Test Send"}
<p class="text-muted">Sends a test SMS using the credentials saved above. Make sure you save first.</p>
{form}
<div class="form-group row">
	<label class="col-sm-3 col-form-label" for="test_phone">Phone Number</label>
	<div class="col-sm-4">
		<input type="text" class="form-control" name="test_phone" id="test_phone" placeholder="+15551234567 or 555-123-4567"/>
	</div>
</div>
<div class="form-group row">
	<label class="col-sm-3 col-form-label" for="test_region">Region (ISO-2)</label>
	<div class="col-sm-2">
		<input type="text" class="form-control" name="test_region" id="test_region" value="US" maxlength="2"/>
	</div>
</div>
<div class="form-group row">
	<label class="col-sm-3 col-form-label" for="test_message">Message</label>
	<div class="col-sm-6">
		<input type="text" class="form-control" name="test_message" id="test_message" value="SMS gateway test."/>
	</div>
</div>
<div class="form-group row">
	<label class="col-sm-3 col-form-label" for="test_gateway">Gateway</label>
	<div class="col-sm-3">
		<select name="test_gateway" id="test_gateway" class="form-control">
			<option value="">{tr}Default{/tr}</option>
			{foreach from=$gatewayOptions key=val item=label}
				<option value="{$val}">{$label}</option>
			{/foreach}
		</select>
	</div>
</div>
<button type="submit" name="send_test" value="1" class="btn btn-default">{booticon iname="fa-mobile-screen-button"} {tr}Send Test SMS{/tr}</button>
{/form}
{/legend}
