const TOKEN_KEY = 'pi_api_token';
const USER_KEY = 'pi_api_user';

window.AppClient = {
  getToken() {
    return localStorage.getItem(TOKEN_KEY);
  },

  getUser() {
    try {
      const raw = localStorage.getItem(USER_KEY);
      return raw ? JSON.parse(raw) : null;
    } catch {
      return null;
    }
  },

  setSession(token, user) {
    localStorage.setItem(TOKEN_KEY, token);
    localStorage.setItem(USER_KEY, JSON.stringify(user));
  },

  clearSession() {
    localStorage.removeItem(TOKEN_KEY);
    localStorage.removeItem(USER_KEY);
  },

  formatNaira(amount) {
    return '₦' + Number(amount || 0).toLocaleString('en-NG');
  },

  escapeHtml(value) {
    return String(value ?? '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  },

  showAlert(containerId, type, message) {
    const el = document.getElementById(containerId);
    if (!el) return;
    const isError = type === 'error';
    el.className = isError
      ? 'mb-4 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800'
      : 'mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800';
    el.textContent = message;
    el.classList.remove('hidden');
  },

  hideAlert(containerId) {
    const el = document.getElementById(containerId);
    if (el) el.classList.add('hidden');
  },

  async api(path, options = {}) {
    const headers = {
      'Accept': 'application/json',
      'Content-Type': 'application/json',
      ...(options.headers || {}),
    };

    const token = this.getToken();
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }

    const response = await fetch(path, {
      ...options,
      headers,
    });

    const data = await response.json().catch(() => ({
      success: false,
      message: 'Unexpected server response.',
    }));

    if (response.status === 401 && !options.skipAuthRedirect) {
      this.clearSession();
      window.location.href = '/login';
      throw new Error('Session expired. Please log in again.');
    }

    if (!response.ok) {
      const firstValidation = data.errors
        ? Object.values(data.errors).flat()[0]
        : null;
      throw new Error(firstValidation || data.message || 'Request failed.');
    }

    return data;
  },

  requireAuth() {
    if (!this.getToken()) {
      window.location.href = '/login';
      return false;
    }
    return true;
  },

  async syncNavbar() {
    const guestNav = document.getElementById('nav-guest');
    const authNav = document.getElementById('nav-auth');
    const adminLink = document.getElementById('nav-admin-link');
    const mobileAdminLink = document.getElementById('mobile-admin-link');
    const userLabel = document.getElementById('nav-user-name');

    const token = this.getToken();
    if (!token) {
      guestNav?.classList.remove('hidden');
      authNav?.classList.add('hidden');
      return null;
    }

    guestNav?.classList.add('hidden');
    authNav?.classList.remove('hidden');

    let user = this.getUser();
    try {
      const me = await this.api('/api/auth/me', { skipAuthRedirect: true });
      user = me.data.user;
      localStorage.setItem(USER_KEY, JSON.stringify(user));
    } catch {
      this.clearSession();
      guestNav?.classList.remove('hidden');
      authNav?.classList.add('hidden');
      return null;
    }

    if (userLabel && user) {
      userLabel.textContent = `${user.name} (${user.role})`;
    }

    const isAdmin = user && user.role === 'admin';
    if (isAdmin) {
      adminLink?.classList.remove('hidden');
      mobileAdminLink?.classList.remove('hidden');
    } else {
      adminLink?.classList.add('hidden');
      mobileAdminLink?.classList.add('hidden');
    }

    return user;
  },

  async logout() {
    try {
      await this.api('/api/auth/logout', { method: 'POST', skipAuthRedirect: true });
    } catch {
      // Ignore if token already invalidated
    }
    this.clearSession();
    window.location.href = '/login';
  },
};

document.addEventListener('DOMContentLoaded', () => {
  const mobileBtn = document.getElementById('mobile-menu-btn');
  const mobileMenu = document.getElementById('mobile-menu');
  if (mobileBtn && mobileMenu) {
    mobileBtn.addEventListener('click', () => {
      mobileMenu.classList.toggle('hidden');
    });
  }
});
