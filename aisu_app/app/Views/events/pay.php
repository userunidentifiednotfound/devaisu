<?php /** @var array $registration; @var string $keyId, $orderId, $currency, $siteName; @var int $amountPaise */ ?>
<section class="page-hero">
  <div class="container">
    <span class="eyebrow">Secure payment</span>
    <h1><?= e($registration['event_title']) ?></h1>
    <p>Registration <?= e($registration['registration_no']) ?> · <?= e(money($registration['amount'])) ?></p>
    <div class="breadcrumb-aisu"><a href="<?= url('events') ?>">Events</a><span>/</span><span>Payment</span></div>
  </div>
</section>
<section class="section">
  <div class="container">
    <div class="row g-5">
      <div class="col-lg-7">
        <div class="form-card">
          <h2 class="h6">Complete your registration</h2>
          <ul class="list-unstyled small mb-3">
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Name</span><strong><?= e($registration['name']) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">E-mail</span><strong><?= e($registration['email']) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Mobile</span><strong><?= e($registration['mobile']) ?></strong></li>
            <li class="d-flex justify-content-between py-2 border-bottom"><span class="text-muted-2">Institution</span><strong><?= e($registration['institution']) ?></strong></li>
            <li class="d-flex justify-content-between py-2"><span class="text-muted-2">Amount payable</span><strong><?= e(money($registration['amount'])) ?></strong></li>
          </ul>

          <div id="payment-error" class="alert alert-danger d-none" role="alert"></div>

          <button id="pay-button" class="btn btn-brand btn-lg" type="button">Pay <?= e(money($registration['amount'])) ?> securely</button>
          <noscript><p class="small text-muted-2 mt-3">JavaScript is required for the Razorpay checkout. Please enable it, or contact the national office with registration <?= e($registration['registration_no']) ?>.</p></noscript>
          <p class="small text-muted-2 mt-3 mb-0">Payment is collected by Razorpay. This site never sees your card or UPI credentials, and your registration is confirmed only after Razorpay's signature is verified here.</p>
        </div>
      </div>
      <aside class="col-lg-5">
        <div class="panel" style="background:var(--aisu-cream-2);border-color:#F6DCC8">
          <h3 style="font-size:.9rem">If something goes wrong</h3>
          <p class="small mb-0">If money was debited but this page does not confirm the registration, contact the national office with registration number <strong><?= e($registration['registration_no']) ?></strong>. You will not be charged twice for the same registration.</p>
        </div>
      </aside>
    </div>
  </div>
</section>
<script src="https://checkout.razorpay.com/v1/checkout.js"></script>
<script>
(function () {
  var button = document.getElementById('pay-button');
  var errorBox = document.getElementById('payment-error');
  if (!button || !window.Razorpay) { return; }

  function showError(message) {
    errorBox.textContent = message;
    errorBox.classList.remove('d-none');
  }

  var checkout = new window.Razorpay({
    key: <?= json_encode($keyId, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    amount: <?= (int) $amountPaise ?>,
    currency: <?= json_encode($currency, JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    name: <?= json_encode($siteName, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    description: <?= json_encode((string) $registration['event_title'], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    order_id: <?= json_encode($orderId, JSON_HEX_TAG | JSON_HEX_AMP) ?>,
    prefill: {
      name: <?= json_encode((string) $registration['name'], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP) ?>,
      email: <?= json_encode((string) $registration['email'], JSON_HEX_TAG | JSON_HEX_AMP) ?>,
      contact: <?= json_encode((string) $registration['mobile'], JSON_HEX_TAG | JSON_HEX_AMP) ?>
    },
    notes: { registration_no: <?= json_encode((string) $registration['registration_no'], JSON_HEX_TAG | JSON_HEX_AMP) ?> },
    theme: { color: '#F47716' },
    handler: function (response) { verify(response); },
    modal: {
      ondismiss: function () {
        showError('Payment was cancelled. You can try again whenever you are ready.');
      }
    }
  });

  button.addEventListener('click', function (event) {
    event.preventDefault();
    errorBox.classList.add('d-none');
    checkout.open();
  });

  function verify(response) {
    button.disabled = true;
    button.textContent = 'Verifying payment…';
    var body = new FormData();
    body.append('_token', <?= json_encode(csrf_token(), JSON_HEX_TAG | JSON_HEX_AMP) ?>);
    body.append('razorpay_order_id', response.razorpay_order_id || '');
    body.append('razorpay_payment_id', response.razorpay_payment_id || '');
    body.append('razorpay_signature', response.razorpay_signature || '');

    fetch(<?= json_encode(url('events/payment/verify'), JSON_HEX_TAG | JSON_HEX_AMP) ?>, {
      method: 'POST',
      body: body,
      headers: { 'Accept': 'application/json' },
      credentials: 'same-origin'
    }).then(function (res) {
      if (!res.ok) {
        throw new Error(res.status === 419
          ? 'Your session expired. Reload this page and try again.'
          : 'The payment could not be verified. Please contact the national office with your registration number.');
      }
      return res.json();
    }).then(function (data) {
      if (data && data.ok && data.redirect) {
        window.location = data.redirect;
        return;
      }
      throw new Error((data && data.message) || 'The payment could not be verified.');
    }).catch(function (error) {
      showError(error.message + ' Your registration number is <?= e($registration['registration_no']) ?>.');
      button.disabled = false;
      button.textContent = 'Retry payment';
    });
  }
})();
</script>
