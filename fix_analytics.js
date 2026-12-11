const fs = require('fs');
const path = 'c:/Users/PC/Desktop/KabaroApp/src/services/analyticsService.ts';
let content = fs.readFileSync(path, 'utf8');

const old = `  if (DEV_MODE) {
    // In dev, just echo to console so flows are observable without a provider.
    console.debug('[analytics] verification_completed (stub)', event)
  }

  // TODO: Replace stub with real analytics provider call. Keep payload below
  // identical — no PII additions permitted.
  //
  // fetch('https://analytics.kabaro.app/v1/track', {
  //   method: 'POST',
  //   headers: { 'Content-Type': 'application/json' },
  //   body: JSON.stringify(event),
  // }).catch(() => {})
}`;

const newNode = `  // Always POST to the analytics endpoint. DEV_MODE no longer short-circuits
  // to a console.echo stub: the fetch must run in every mode so event delivery
  // is consistent across environments. Failures are silent — analytics must
  // never break the verified-badge UX.
  try {
    fetch('/api/analytics/event', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(event),
    }).catch(() => {})
  } catch (e) {
    console.error('analytics event failed:', e)
  }
}`;

if (content.includes(old)) {
  content = content.replace(old, newNode);
  fs.writeFileSync(path, content, 'utf8');
  console.log('Replacement done');
} else {
  console.log('Old text not found');
  if (content.includes('verification_completed') && content.includes('console.debug')) {
    console.log('Found verification_completed console.debug block');
  } else {
    console.log('Neither found');
  }
}
