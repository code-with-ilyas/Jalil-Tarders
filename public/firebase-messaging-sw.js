importScripts('https://www.gstatic.com/firebasejs/9.0.0/firebase-app-compat.js');
importScripts('https://www.gstatic.com/firebasejs/9.0.0/firebase-messaging-compat.js');

firebase.initializeApp({
    apiKey: "AIzaSyC1-HPoARhwe6lygvgNlhDjqTVZIzC0pNQ",
    authDomain: "jalil-traders.firebaseapp.com",
    projectId: "jalil-traders",
    storageBucket: "jalil-traders.firebasestorage.app",
    messagingSenderId: "182527048849",
    appId: "1:182527048849:web:10ed579e7fc917552cd330",
});

const messaging = firebase.messaging();

messaging.onBackgroundMessage((payload) => {
    console.log('[SW] Background message:', payload);
    const title = payload.notification?.title || 'Jalil Traders';
    const options = {
        body: payload.notification?.body || '',
        icon: '/favicon.ico',
        badge: '/favicon.ico',
        data: { url: payload.data?.url || '/dashboard' },
    };
    self.registration.showNotification(title, options);
});

self.addEventListener('notificationclick', function(event) {
    event.notification.close();
    event.waitUntil(
        clients.openWindow(event.notification.data.url || '/dashboard')
    );
});