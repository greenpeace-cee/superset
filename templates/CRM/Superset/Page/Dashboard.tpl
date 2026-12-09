{if !$isConfigured}
  <div class="messages status no-popup">
    {ts}Superset is not configured yet.{/ts}
  </div>
{elseif !$sdkInstalled}
  <div class="messages error no-popup">
    {ts}The Superset embedded SDK is missing. Run "composer install --no-dev" in the superset extension directory.{/ts}
  </div>
{else}
  <div id="superset-dashboard" class="superset-dashboard"></div>
{/if}
