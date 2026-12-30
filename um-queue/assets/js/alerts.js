// Watches the student's ticket and alerts when the turn is near or called.
const button = document.getElementById('alerts');
let audio, last = '';

function unlock() {          // Browsers allow sound only after a tap.
  audio ??= new (window.AudioContext || window.webkitAudioContext)();
  audio.resume();
}
function beep() {
  if (!audio) return;
  [0, .4, .8].forEach(at => {
    const o = audio.createOscillator();
    o.connect(audio.destination); o.frequency.value = 880;
    o.start(audio.currentTime + at); o.stop(audio.currentTime + at + .25);
  });
}
async function alertStudent(title, body) {
  beep();
  navigator.vibrate?.([500, 200, 500, 200, 500]);
  const box = document.getElementById('popup');   // on-screen fallback, always works
  box.querySelector('h2').textContent = title;
  box.querySelector('p').textContent = body;
  box.hidden = false;
  try {
    if (window.Notification?.permission === 'granted')
      (await navigator.serviceWorker.ready).showNotification(title, {body, tag: 'queue', renotify: true});
  } catch (e) {}
}
function check() {
  const d = document.getElementById('live').dataset;
  const near = d.status === 'waiting' && d.checked === '1' && Number(d.ahead) <= 2;
  const key = d.status === 'called' ? 'called ' + d.call : d.status === 'ready' ? 'ready ' + d.call : near ? 'near ' + d.num : '';
  if (!key || key === last || sessionStorage.getItem('alerted') === key) return;
  last = key; sessionStorage.setItem('alerted', key);
  if (d.status === 'called') alertStudent('YOUR NUMBER IS NOW BEING CALLED!', `Queue Number: ${d.num}. Please proceed to ${d.place}.`);
  else if (near) alertStudent('Your turn is near', `${d.num}: please go near ${d.place}.`);
  else alertStudent('Your documents are ready', `${d.num}: wait to be called at ${d.place}.`);
}
button.addEventListener('click', async () => {
  unlock(); beep(); navigator.vibrate?.(200);
  let state = 'unsupported';
  try {
    if (window.isSecureContext && 'serviceWorker' in navigator && window.Notification) {
      await navigator.serviceWorker.register('sw.js');
      state = await Notification.requestPermission();
    }
  } catch (e) {}
  button.textContent = state === 'granted' ? 'Alerts are on' : 'Sound alerts on (no notifications on this browser)';
});
document.addEventListener('click', () => audio?.resume());
document.getElementById('popup').querySelector('button').onclick = e => e.target.closest('#popup').hidden = true;

setInterval(async () => {
  try {
    const page = new DOMParser().parseFromString(await (await fetch(location.href)).text(), 'text/html');
    const fresh = page.getElementById('live'), live = document.getElementById('live');
    if (!fresh) return location.reload();
    if (live.contains(document.activeElement) && document.activeElement.tagName === 'INPUT') {
      Object.assign(live.dataset, fresh.dataset);
    } else live.replaceWith(fresh);
    check();
  } catch (e) {}
}, 5000);
check();
