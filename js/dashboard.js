(function ($, CRM) {
  'use strict';

  $(function () {
    var vars = CRM.vars.superset;
    var tokenErrorShown = false;

    function showError(message) {
      CRM.alert(message, ts('Superset'), 'error');
    }

    supersetEmbeddedSdk.embedDashboard({
      id: vars.embedId,
      supersetDomain: vars.supersetUrl,
      mountPoint: document.getElementById('superset-dashboard'),
      fetchGuestToken: function () {
        return CRM.api4('SupersetDashboard', 'guestToken', {id: vars.dashboardId})
          .then(function (result) {
            return result[0].guest_token;
          }, function (error) {
            // Shown here because the SDK ignores errors when it renews the token.
            // Without a JSON response (e.g. a network error), error is undefined.
            tokenErrorShown = true;
            showError((error && error.error_message) || ts('Could not load the Superset dashboard.'));
            throw error;
          });
      },
      dashboardUiConfig: {
        hideTitle: true,
        filters: {expanded: false}
      }
    }).catch(function (error) {
      if (!tokenErrorShown) {
        showError(String(error));
      }
    });
  });
})(CRM.$, CRM);
