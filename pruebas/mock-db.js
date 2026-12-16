// Mock of claude.use('db') following the runtime contract: path grammar, frozen snapshots, async delivery.
(() => {
  const store = new Map(); const subs = new Set();
  const SEG = /^[A-Za-z0-9_\-.~:@+]+$/;
  const check = (path, even) => { const s = path.split('/'); for (const x of s) if (!SEG.test(x) || x === '.' || x === '..') throw new TypeError('bad segment: ' + x); if ((s.length % 2 === 0) !== even) throw new TypeError('parity'); };
  const snapOf = (path) => { const d = store.get(path); return Object.freeze({id: path.split('/').pop(), exists: !!d, data: () => d, metadata: {fromCache: false, hasPendingWrites: false}}); };
  const notify = () => setTimeout(() => subs.forEach(f => f()), 5);
  window.__store = store; window.__log = [];
  const db = Object.freeze({
    doc(path) { check(path, true); return {
      id: path.split('/').pop(), path,
      async get() { return snapOf(path); },
      async set(d) { window.__log.push(['set', path]); store.set(path, Object.freeze(JSON.parse(JSON.stringify(d)))); notify(); },
      async update(d) { window.__log.push(['update', path]); if (!store.has(path)) throw {code: 'invalid_argument', message: 'missing'}; store.set(path, Object.freeze({...store.get(path), ...d})); notify(); },
      async delete() { window.__log.push(['delete', path]); store.delete(path); notify(); },
    }; },
    collection(path) { check(path, false); return {
      onSnapshot(next) { const f = () => { const docs = [...store.keys()].filter(k => k.startsWith(path + '/') && k.split('/').length === path.split('/').length + 1).sort().map(snapOf); next({docs, size: docs.length, empty: !docs.length, metadata: {fromCache: false, hasPendingWrites: false}, docChanges: () => []}); }; subs.add(f); setTimeout(f, 20); return () => subs.delete(f); },
    }; },
  });
  window.claude = {use: async n => { await new Promise(r => setTimeout(r, 30)); return n === 'db' ? db : null; }};
})();
