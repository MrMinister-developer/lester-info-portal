const form = document.getElementById('shareForm');
if (form) {
  const status = document.getElementById('status');
  const btn = document.getElementById('submitBtn');
  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    if (!document.getElementById('agree').checked) return;
    btn.disabled = true;
    status.textContent = 'Preparing the details you selected…';
    const wantsLocation = document.getElementById('shareLocation').checked;
    const send = async (coords = null) => {
      const body = new URLSearchParams({
        csrf: form.querySelector('[name=csrf]').value,
        consent: 'yes',
        location_consent: wantsLocation ? 'yes' : 'no',
        user_agent: navigator.userAgent || '',
        timezone: Intl.DateTimeFormat().resolvedOptions().timeZone || '',
        screen: `${screen.width}x${screen.height}`,
        language: navigator.language || '',
        latitude: coords ? String(coords.latitude) : '',
        longitude: coords ? String(coords.longitude) : '',
        accuracy: coords ? String(coords.accuracy) : ''
      });
      try {
        const response = await fetch('/submit.php', {method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body});
        const result = await response.json();
        status.textContent = result.message || result.error || 'Request completed.';
        if (result.ok) form.reset();
      } catch { status.textContent = 'Could not submit. Please try again.'; }
      btn.disabled = false;
    };
    if (wantsLocation) {
      if (!navigator.geolocation) { status.textContent = 'Location is unavailable in this browser. Other selected details can still be shared.'; await send(); return; }
      status.textContent = 'Your browser will ask whether to share your location…';
      navigator.geolocation.getCurrentPosition(
        position => send(position.coords),
        () => { status.textContent = 'Location was not shared. Submitting only the other selected details.'; send(); },
        {enableHighAccuracy:false, timeout:12000, maximumAge:60000}
      );
    } else await send();
  });
}
