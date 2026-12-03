<div class="auth-card">
  <div class="text-center mb-4">
    <img src="<?= e(asset('assets/images/logo-sm.png')) ?>" alt="Channel Softech (P) Ltd." style="max-width:280px" class="img-fluid">
  </div>
  <div class="card shadow-sm border-0">
    <div class="card-body p-4">
      <h1 class="h5 mb-1">Forgot your password?</h1>
      <p class="text-muted small mb-4">Enter the email you sign in with and we will send you a link to choose a new password.</p>
      <div class="alert alert-success small d-none" id="forgotDone" role="status"></div>
      <form data-ajax data-success="#forgotDone" action="<?= e(url('forgot-password')) ?>" novalidate>
        <?= csrf_field() ?>
        <div class="alert alert-danger form-alert d-none py-2 small" role="alert"></div>
        <div class="mb-4">
          <label class="form-label" for="email">Email</label>
          <input class="form-control" type="email" id="email" name="email" autocomplete="username" required autofocus>
        </div>
        <button class="btn btn-primary w-100" type="submit" data-busy-text="Sending…">Send reset link</button>
      </form>
      <p class="text-center small mt-3 mb-0"><a href="<?= e(url('login')) ?>">Back to sign in</a></p>
    </div>
  </div>
  <p class="text-center text-muted small mt-3">© <?= date('Y') ?> Channel Softech (P) Ltd.</p>
</div>
