// Run in a logged-in WMS tab on the local development server.
(async () => {
  if (!['localhost','127.0.0.1'].includes(location.hostname)) throw Error('Khusus localhost');
  const stats = [];
  for (const concurrency of [1, 2, 4]) {
    const timings = [];
    let errors = 0;
    const start = performance.now();
    async function worker() {
      for (let i=0; i<4; i++) {
        const t = performance.now();
        try {
          const r = await fetch('/wms/daily', {headers:{Accept:'application/json'},
            redirect:'error', cache:'no-store', signal:AbortSignal.timeout(10000)});
          if (!r.ok || !Array.isArray((await r.json()).rows.data)) throw Error('Respons tidak valid');
          timings.push(performance.now()-t);
        } catch { errors++; }
      }
    }
    await Promise.all(Array.from({length:concurrency}, worker));
    timings.sort((a,b)=>a-b);
    const pct = p => timings.length ? Math.round(timings[Math.ceil(timings.length*p)-1]) : null;
    stats.push({concurrency, success:timings.length, errors, p50_ms:pct(.5), p95_ms:pct(.95),
      success_per_second:+(1000*timings.length/(performance.now()-start)).toFixed(2)});
    if (!timings.length) break;
  }
  console.table(stats);
  return stats;
})();
