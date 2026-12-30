// Needed by Chrome on Android to show notifications.
self.addEventListener('notificationclick', e => {
  e.notification.close();
  e.waitUntil(clients.matchAll({type: 'window'}).then(c => c.length ? c[0].focus() : clients.openWindow('dashboard.php')));
});
