<?php /** @var string $token @var bool $valid */ ?>
<div class="auth-card">
  <div class="text-center mb-4">
    <img src="<?= e(asset('assets/images/logo-sm.png')) ?>" alt="Channel Softech (P) Ltd." style="max-width:280px" class="img-fluid">
  </div>
  <div class="card shadow-sm border-0">
    <div class="card-body p-4">
      <h1 class="h5 mb-1">Choose a new password</h1>
      <?php if (!$valid): ?>
        <div class="alert alert-warning small mt-3" role="alert">This reset link has expired or has already been used. Links work once, for one hour.</div>
        <a class="btn btn-primary w-100" href="<?= e(url('forgot-password')) ?>">Request a new link</a>
      <?php else: ?>
        <p class="text-muted small mb-4">At least 10 characters, with letters and numbers.</p>
        <form data-ajax action="<?= e(url('reset-password')) ?>" novalidate>
          <?= csrf_field() ?>
          <input type="hidden" name="token" value="<?= e($token) ?>">
          <div class="alert alert-danger form-alert d-none py-2 small" role="alert"></div>
          <div class="mb-3">
            <label class="form-label" for="password">New password</label>
            <input class="form-control" type="password" id="password" name="password" autocomplete="new-password" required autofocus>
          </div>
          <div class="mb-4">
            <label class="form-label" for="password_confirmation">Repeat the new password</label>
            <input class="form-control" type="password" id="password_confirmation" name="password_confirmation" autocomplete="new-password" required>
          </div>
          <button class="btn btn-primary w-100" type="submit" data-busy-text="Saving…">Save new password</button>
        </form>
      <?php endif; ?>
      <p class="text-center small mt-3 mb-0"><a href="<?= e(url('login')) ?>">Back to sign in</a></p>
    </div>
  </div>
  <p class="text-center text-muted small mt-3">© <?= date('Y') ?> Channel Softech (P) Ltd.</p>
</div>
