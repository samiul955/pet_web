document.addEventListener('DOMContentLoaded', async () => {
  const nav = document.querySelector('.nav-links');
  if (!nav) return;

  try {
    const response = await fetch('backend/auth_status.php', { credentials: 'same-origin', cache: 'no-store' });
    if (!response.ok) throw new Error('Could not read the current session');
    const auth = await response.json();

    nav.querySelectorAll('[data-auth-link]').forEach(link => link.remove());
    if (auth.authenticated) {
      if (auth.has_shelter && !nav.querySelector('a[href="add-pet.html"]')) {
        const intake = document.createElement('a');
        intake.href = 'add-pet.html';
        intake.textContent = 'Shelter intake';
        nav.append(intake);
      }
      if ((auth.has_shelter || auth.role === 'Admin') && !nav.querySelector('a[href="rescue-center.php"]')) {
        const rescueCenter = document.createElement('a');
        rescueCenter.href = 'rescue-center.php';
        rescueCenter.textContent = 'Rescue center';
        nav.append(rescueCenter);
      }
      if (auth.role === 'Adopter' && !nav.querySelector('a[href="applications.php"]')) {
        const applications = document.createElement('a');
        applications.href = 'applications.php';
        applications.textContent = 'My applications';
        nav.append(applications);
      }

      const greeting = document.createElement('a');
      greeting.href = 'account.php';
      greeting.className = 'nav-user';
      greeting.textContent = `Hi, ${auth.name || 'there'}`;
      greeting.title = 'View and update your account';
      nav.append(greeting);

      addNotificationMenu(nav, auth.csrf_token || '');

      const form = document.createElement('form');
      form.action = 'backend/logout.php';
      form.method = 'post';
      form.dataset.authLink = '';
      const token = document.createElement('input');
      token.type = 'hidden';
      token.name = 'csrf_token';
      token.value = auth.csrf_token || '';
      const button = document.createElement('button');
      button.type = 'submit';
      button.className = 'nav-logout';
      button.textContent = 'Log out';
      form.append(token, button);
      nav.append(form);
    } else {
      const login = document.createElement('a');
      login.href = 'login.html';
      login.textContent = 'Log in';
      login.dataset.authLink = '';
      const register = document.createElement('a');
      register.href = 'register.html';
      register.className = 'btn nav-cta';
      register.textContent = 'Join PetCare';
      register.dataset.authLink = '';
      nav.append(login, register);
    }
  } catch (error) {
    console.error('Unable to load login status:', error);
  }
});

function addNotificationMenu(nav, csrfToken) {
  const wrapper = document.createElement('div');
  wrapper.className = 'notification-menu';
  const toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'notification-toggle';
  toggle.setAttribute('aria-label', 'Notifications');
  toggle.setAttribute('aria-expanded', 'false');
  toggle.innerHTML = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/></svg>';
  const badge = document.createElement('span');
  badge.className = 'notification-badge';
  badge.hidden = true;
  toggle.append(badge);

  const panel = document.createElement('section');
  panel.className = 'notification-panel';
  panel.hidden = true;
  panel.setAttribute('aria-label', 'Your notifications');

  async function loadNotifications() {
    panel.replaceChildren();
    const heading = document.createElement('div');
    heading.className = 'notification-panel-heading';
    const headingCopy = document.createElement('div');
    headingCopy.className = 'notification-heading-copy';
    const headingIcon = document.createElement('span');
    headingIcon.className = 'notification-heading-icon';
    headingIcon.setAttribute('aria-hidden', 'true');
    headingIcon.textContent = '✦';
    const headingText = document.createElement('span');
    headingText.className = 'notification-heading-text';
    const title = document.createElement('strong');
    title.textContent = 'Notifications';
    const subtitle = document.createElement('small');
    subtitle.textContent = 'Your latest PetCare updates';
    headingText.append(title, subtitle);
    headingCopy.append(headingIcon, headingText);
    const markAll = document.createElement('button');
    markAll.type = 'button';
    markAll.className = 'notification-mark-all';
    markAll.textContent = 'Mark all read';
    markAll.hidden = true;
    heading.append(headingCopy, markAll);
    panel.append(heading);

    const content = document.createElement('div');
    content.className = 'notification-list';
    const loading = document.createElement('p');
    loading.className = 'notification-empty';
    loading.textContent = 'Loading your updates…';
    content.append(loading);
    panel.append(content);

    try {
      const response = await fetch('backend/notifications.php', { credentials: 'same-origin', cache: 'no-store' });
      if (!response.ok) throw new Error('Unable to load notifications');
      const data = await response.json();
      setNotificationBadge(badge, data.unread_count || 0);
      content.replaceChildren();

      markAll.hidden = !data.unread_count;
      markAll.addEventListener('click', async () => {
        await updateNotifications({ action: 'read_all', csrf_token: csrfToken });
        loadNotifications();
      });

      if (!data.notifications?.length) {
        const empty = document.createElement('p');
        empty.className = 'notification-empty';
        empty.textContent = 'You’re all caught up. New updates will appear here.';
        content.append(empty);
        return;
      }

      data.notifications.forEach(notification => {
        const item = document.createElement('button');
        item.type = 'button';
        item.className = `notification-item${Number(notification.is_read) ? '' : ' is-unread'}`;
        const marker = document.createElement('span');
        marker.className = 'notification-item-marker';
        marker.setAttribute('aria-hidden', 'true');
        const copy = document.createElement('span');
        copy.className = 'notification-item-copy';
        const message = document.createElement('span');
        message.className = 'notification-item-message';
        message.textContent = notification.message || 'You have a new update.';
        const time = document.createElement('time');
        time.className = 'notification-item-time';
        time.dateTime = String(notification.created_at || '').replace(' ', 'T');
        const parsedDate = new Date(time.dateTime);
        time.textContent = Number.isNaN(parsedDate.getTime()) ? '' : new Intl.DateTimeFormat(undefined, { dateStyle: 'medium', timeStyle: 'short' }).format(parsedDate);
        copy.append(message, time);
        item.append(marker, copy);
        item.addEventListener('click', async () => {
          if (Number(notification.is_read)) return;
          await updateNotifications({ notification_id: notification.notification_id, csrf_token: csrfToken });
          loadNotifications();
        });
        content.append(item);
      });
    } catch (error) {
      content.replaceChildren();
      const failed = document.createElement('p');
      failed.className = 'notification-empty';
      failed.textContent = 'We couldn’t load notifications. Please try again.';
      content.append(failed);
      console.error(error);
    }
  }

  toggle.addEventListener('click', () => {
    const isOpen = !panel.hidden;
    panel.hidden = isOpen;
    toggle.setAttribute('aria-expanded', String(!isOpen));
    if (!isOpen) loadNotifications();
  });
  document.addEventListener('click', event => {
    if (!wrapper.contains(event.target)) {
      panel.hidden = true;
      toggle.setAttribute('aria-expanded', 'false');
    }
  });

  wrapper.append(toggle, panel);
  nav.append(wrapper);
  async function refreshNotificationBadge() {
    try {
      const response = await fetch('backend/notifications.php', { credentials: 'same-origin', cache: 'no-store' });
      if (!response.ok) throw new Error('Unable to count notifications');
      const data = await response.json();
      setNotificationBadge(badge, data.unread_count || 0);
      if (!panel.hidden) loadNotifications();
    } catch (error) {
      console.error(error);
    }
  }

  refreshNotificationBadge();
  window.setInterval(refreshNotificationBadge, 30000);
  window.addEventListener('focus', refreshNotificationBadge);
}

function setNotificationBadge(badge, count) {
  badge.hidden = !count;
  badge.textContent = count > 9 ? '9+' : String(count);
  badge.setAttribute('aria-label', `${count} unread notifications`);
  badge.closest('.notification-menu')?.classList.toggle('has-unread', count > 0);
}

async function updateNotifications(fields) {
  const body = new URLSearchParams(fields);
  const response = await fetch('backend/notifications.php', {
    method: 'POST',
    credentials: 'same-origin',
    headers: { 'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8' },
    body
  });
  if (!response.ok) throw new Error('Unable to update notifications');
}
