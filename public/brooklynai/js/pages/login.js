/* Login page — POST /api/login (Bearer token, no session/CSRF).
   Success: 200 {message, data:{token, user}} -> store token, go to /app.
   401 invalid credentials, 422 validation, 429 rate limited. */
document.addEventListener('DOMContentLoaded', function () {
  var form = document.getElementById('login-form');
  var btn = document.getElementById('login-btn');
  var errBox = document.getElementById('login-error');
  if (BrooklynApi.getToken()) { location.href = '/app'; return; }
  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    App.clearFieldErrors(form); errBox.hidden = true;
    btn.disabled = true; btn.innerHTML = '<span class="spin"></span> Signing in…';
    try {
      var res = await BrooklynApi.post('/login', {
        email: form.email.value.trim(),
        password: form.password.value
      }, { noAuth: true, keepSession: true });
      var data = res.data || res;
      if (!data.token) throw new Error('Login succeeded but the backend returned no token.');
      BrooklynApi.setSession(data.token, data.user);
      App.toast('Welcome back, ' + (data.user && data.user.name ? data.user.name : ''), 'success');
      location.href = '/app';
    } catch (err) {
      if (err.body && err.body.errors) App.fieldErrors(form, err.body.errors);
      errBox.textContent = err.status === 429
        ? 'Too many attempts. Please try again later.'
        : BrooklynApi.errMessage(err);
      errBox.hidden = false;
    } finally { btn.disabled = false; btn.textContent = 'Log in'; }
  });
});
