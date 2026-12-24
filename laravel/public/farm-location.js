(() => {
  const form = document.getElementById('farm-registration');
  if (!form) return;
  const field = name => form.elements.namedItem(name);
  const status = document.getElementById('farm-location-status');
  const boundaryStatus = document.getElementById('farm-boundary-status');
  const preview = document.getElementById('farm-boundary-preview');
  const buttons = [...form.querySelectorAll('[data-location-action]')];
  let points = [], busy = false;
  try {
    const saved = JSON.parse(field('field_boundary').value);
    if (saved.type === 'Polygon' && Array.isArray(saved.coordinates?.[0]) && saved.coordinates[0].length >= 4 && saved.coordinates[0].length <= 101 && saved.coordinates[0].every(p => Array.isArray(p) && p.length === 2 && p.every(Number.isFinite))) points = saved.coordinates[0].slice(0, -1);
  } catch (_) { /* A fresh form has no boundary. */ }
  function draw() {
    const complete = points.length >= 3;
    field('size_ha').readOnly = complete;
    field('field_boundary').value = '';
    boundaryStatus.textContent = `${points.length} / 100 boundary points. Walk around the field in order and add each corner. GPS area is an estimate.`;
    preview.hidden = points.length === 0;
    if (!points.length) return;
    const xs = points.map(p => p[0]), ys = points.map(p => p[1]);
    const minX = Math.min(...xs), maxY = Math.max(...ys);
    const scaleX = Math.cos(points[0][1] * Math.PI / 180);
    const width = (Math.max(...xs) - minX) * scaleX, height = maxY - Math.min(...ys);
    const scale = Math.min(280 / (width || 1e-9), 120 / (height || 1e-9));
    preview.querySelector('polygon').setAttribute('points', points.map(p => `${20 + (p[0]-minX)*scaleX*scale},${20 + (maxY-p[1])*scale}`).join(' '));
    if (!complete) return;
    const ring = [...points, points[0]];
    const rad = n => n * Math.PI / 180;
    let sum = 0;
    for (let i=0; i<points.length; i++) sum += rad(ring[i+1][0]-ring[i][0])*(2+Math.sin(rad(ring[i][1]))+Math.sin(rad(ring[i+1][1])));
    const hectares = Math.abs(sum)*6371008.8**2/20000;
    field('size_ha').value = hectares.toFixed(6);
    field('field_boundary').value = JSON.stringify({type:'Polygon', coordinates:[ring]});
    boundaryStatus.textContent = `${points.length} boundary points · Estimated area: ${hectares.toFixed(4)} ha. Check that the outline follows the field without crossing itself.`;
  }
  function locate(corner = false) {
    if (busy) return;
    if (!window.isSecureContext || !navigator.geolocation) {
      status.textContent = 'Automatic location needs HTTPS and a supported browser. Enter the location manually instead.';
      return;
    }
    if (corner && points.length >= 100) { status.textContent = 'Maximum 100 boundary points. Undo a point or save this field.'; return; }
    busy = true;
    buttons.forEach(button => button.disabled = true);
    status.textContent = 'Getting a fresh GPS position. Allow location access and wait outdoors…';
    navigator.geolocation.getCurrentPosition(position => {
      busy = false;
      buttons.forEach(button => button.disabled = false);
      const c = position.coords;
      if (!Number.isFinite(c.latitude) || !Number.isFinite(c.longitude)) { status.textContent = 'No valid GPS coordinates received. Try again.'; return; }
      if (!corner || points.length === 0) {
        field('latitude').value = c.latitude.toFixed(7);
        field('longitude').value = c.longitude.toFixed(7);
        field('altitude').value = Number.isFinite(c.altitude) && c.altitude >= -500 && c.altitude <= 10000 ? c.altitude.toFixed(1) : '';
      }
      status.textContent = `Location detected · Horizontal accuracy: ${Math.round(c.accuracy)} m. ${c.accuracy > 20 ? 'Low precision: wait for a better GPS fix before recording a boundary point. ' : ''}${Number.isFinite(c.altitude) ? 'GPS altitude available.' : 'Altitude is unavailable; leave it blank or enter it manually.'}`;
      if (corner) {
        if (c.accuracy > 20) return;
        const p = [Number(c.longitude.toFixed(7)), Number(c.latitude.toFixed(7))];
        if (points.some(old => old[0] === p[0] && old[1] === p[1])) { status.textContent = 'This point is already captured. Move to the next corner.'; return; }
        points.push(p);
        draw();
      }
    }, error => {
      busy = false;
      buttons.forEach(button => button.disabled = false);
      status.textContent = ({1:'Location permission was denied. Enable it in browser settings, then retry, or enter coordinates manually.',2:'GPS location is unavailable. Turn on location services, move outdoors and retry.',3:'GPS timed out. Move outdoors and retry.'})[error.code] || 'Could not detect location. Retry or enter it manually.';
    }, {enableHighAccuracy:true, timeout:20000, maximumAge:0});
  }
  buttons.forEach(button => button.addEventListener('click', () => {
    switch (button.dataset.locationAction) {
      case 'detect': locate(); break;
      case 'corner': locate(true); break;
      case 'undo': points.pop(); field('size_ha').value = ''; draw(); break;
      case 'clear': points = []; field('size_ha').value = ''; draw(); break;
    }
  }));
  form.addEventListener('submit', event => {
    if (busy || (points.length > 0 && points.length < 3)) {
      event.preventDefault();
      status.textContent = busy ? 'Wait for location detection to finish before saving.' : 'Capture at least 3 boundary points, or clear the boundary and enter area manually.';
    }
  });
  draw();
  if (!field('latitude').value && !field('longitude').value) locate();
})();
