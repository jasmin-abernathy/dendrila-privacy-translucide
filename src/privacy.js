/*! Dendrila Privacy — consentement local, aucun service tiers. GPL-2.0-or-later. */
(() => {
  'use strict';
  const root = document.querySelector('[data-dp-root]');
  if (!root) return;
  const configNode = root.querySelector('script[type="application/json"]');
  let cfg;
  try { cfg = JSON.parse(configNode.textContent); } catch { return; }
  const idPattern = /^[a-z][a-z0-9_-]{0,40}$/;
  if (!cfg || !Array.isArray(cfg.categories) || !Array.isArray(cfg.services) ||
      typeof cfg.version !== 'string' || !cfg.version.trim() ||
      typeof cfg.site !== 'string' || !idPattern.test(cfg.site)) return;
  const categories = cfg.categories.filter(c => c && idPattern.test(c.id) && c.label && c.description);
  const ids = categories.map(c => c.id);
  if (new Set(ids).size !== ids.length) return;
  const services = cfg.services.filter(s => s && idPattern.test(s.id) && ids.includes(s.category) &&
    typeof s.name === 'string' && typeof s.description === 'string' && s.name.trim() && s.description.trim());
  if (!services.length || new Set(services.map(s => s.id)).size !== services.length) return;
  const active = categories.filter(c => services.some(s => s.category === c.id));
  const keys = active.map(c => c.id);
  const key = 'dendrila_privacy_' + cfg.site;
  const age = 180 * 24 * 60 * 60 * 1000;
  const gpc = navigator.globalPrivacyControl === true;
  const deny = () => Object.fromEntries(keys.map(k => [k, false]));
  const valid = r => r && r.version === cfg.version && Number.isFinite(r.timestamp) &&
    r.timestamp <= Date.now() && Date.now() - r.timestamp < age &&
    r.choices && keys.every(k => typeof r.choices[k] === 'boolean');
  let receipt = null;
  try { const r = JSON.parse(localStorage.getItem(key)); if (valid(r)) receipt = r; } catch {}
  let choices = gpc ? deny() : receipt ? receipt.choices : deny();
  const inserted = new Map();
  const el = (tag, text, cls) => {
    const n = document.createElement(tag);
    if (text) n.textContent = text;
    if (cls) n.className = cls;
    return n;
  };
  const button = (text, fn) => {
    const b = el('button', text);
    b.type = 'button';
    b.addEventListener('click', fn);
    return b;
  };
  const frames = new WeakMap();
  function policy(s) {
    try {
      if (typeof s.policy !== 'string') return;
      const url = new URL(s.policy, location.href);
      if (url.protocol === 'https:' || url.origin === location.origin) {
        const a = el('a','Confidentialité'); a.href = url.href; return a;
      }
    } catch {}
  }
  function frame(t,s) {
    if (!t.content.querySelector('iframe,img,video,audio,object,embed')) return;
    let f = frames.get(t);
    const c = active.find(x => x.id === s.category);
    if (!f) {
      const box = el('div'); box.setAttribute('data-dp-context','');
      const info = el('p',s.name+' — '+c.description);
      services.filter(x=>x.category===c.id).forEach(x=>{
        const row=el('span',x.name+' : '+x.description+' ', 'dp-desc'), a=policy(x);
        if(a) row.append(a);
        info.append(row);
      });
      const b = button('',()=>save({...choices,[c.id]:!choices[c.id]}));
      b.disabled = gpc;
      box.append(info,b);
      t.before(box); f={box,b}; frames.set(t,f);
    }
    const label = gpc ? 'Refus imposé par votre navigateur' : (choices[c.id]?'Retirer l’autorisation : ':'Autoriser : ')+c.label;
    if(f.b.textContent!==label) f.b.textContent=label;
    f.box.classList.toggle('dp-loaded',!!choices[c.id]);
  }
  // Only developer-authored inert templates are executable. Never consume untrusted editorial HTML as scripts.
  function activate() {
    document.querySelectorAll('template[data-dp-service]').forEach(t => {
      const s = services.find(x => x.id === t.dataset.dpService);
      if (!s) return;
      frame(t,s);
      if (inserted.has(t) || !choices[s.category] || gpc) return;
      // Construct scripts explicitly so browsers execute them only after the choice.
      const copy = t.content.cloneNode(true);
      const scripts = [...copy.querySelectorAll('script')];
      const markers = scripts.map(old => {
        const marker = document.createComment('dp-script');
        old.replaceWith(marker);
        return marker;
      });
      const nodes = [...copy.childNodes];
      t.after(copy);
      inserted.set(t, nodes);
      // Preserve dependency order (e.g. Leaflet library before a map initializer).
      // A revoked service must never start another queued script.
      (async () => {
        for (let i = 0; i < scripts.length; i++) {
          const old = scripts[i], marker = markers[i];
          if (!choices[s.category] || gpc || !marker.isConnected) return;
          const script = document.createElement('script');
          for (const attr of old.attributes) script.setAttribute(attr.name, attr.value);
          script.async = false;
          script.textContent = old.textContent;
          const mustWait = !!old.getAttribute('src') || old.type === 'module';
          const ready = mustWait ? new Promise(resolve => {
            script.addEventListener('load', () => resolve(true), {once:true});
            script.addEventListener('error', () => resolve(false), {once:true});
          }) : Promise.resolve(true);
          marker.replaceWith(script);
          // Keep top-level scripts removable as well.
          const ix = nodes.indexOf(marker);
          if (ix !== -1) nodes[ix] = script;
          if (!await ready) {
            t.dispatchEvent(new CustomEvent('dendrila:service-error', {bubbles:true,detail:{service:s.id}}));
            return;
          }
        }
        if (choices[s.category] && !gpc)
          t.dispatchEvent(new CustomEvent('dendrila:activated', {bubbles:true, detail:{service:s.id}}));
      })();
    });
  }
  function cleanRevoked(next, previous) {
    services.filter(s => previous[s.category] && !next[s.category]).forEach(s => {
      // Only explicitly declared first-party keys. Never wipe unrelated or authentication data.
      (Array.isArray(s.cookies) ? s.cookies : []).forEach(name => {
        if (typeof name === 'string' && /^[A-Za-z0-9_.-]+$/.test(name))
          document.cookie = name + '=; Max-Age=0; Path=/; SameSite=Lax' + (location.protocol === 'https:' ? '; Secure' : '');
      });
      (Array.isArray(s.storage) ? s.storage : []).forEach(name => {
        if (typeof name !== 'string' || name === key) return;
        try { localStorage.removeItem(name); sessionStorage.removeItem(name); } catch {}
      });
    });
  }
  let opener = null;
  const manage = button('Gérer mes choix de confidentialité', () => open(true, manage));
  manage.className = 'dp-manage';
  const panel = el('section', '', 'dp-panel');
  panel.setAttribute('aria-labelledby', 'dp-title');
  panel.hidden = true;
  const h = el('h2', 'Vos choix de confidentialité');
  h.id = 'dp-title';
  h.tabIndex = -1;
  panel.append(h,el('p', 'Les services facultatifs restent désactivés tant que vous ne les autorisez pas. Vous pouvez revenir sur votre décision à tout moment.'));
  if (gpc) panel.append(el('p', 'Votre navigateur demande de refuser les traceurs facultatifs. Cette préférence est respectée.'));
  const controls = el('fieldset');
  controls.append(el('legend', 'Choisir par finalité'));
  const checkboxes = new Map();
  active.forEach(c => {
    const label = el('label', '', 'dp-choice');
    const input = el('input');
    input.type = 'checkbox';
    input.disabled = gpc;
    checkboxes.set(c.id, input);
    const copy = el('span');
    copy.append(el('strong', c.label), el('span', c.description, 'dp-desc'));
    services.filter(s => s.category === c.id).forEach(s => {
      const row = el('span', s.name + ' : ' + s.description, 'dp-desc');
      const a = policy(s); if (a) row.append(' — ',a);
      copy.append(row);
    });
    label.append(input,copy); controls.append(label);
  });
  const actions = el('div', '', 'dp-actions');
  const status = el('p', '', 'dp-status');
  status.setAttribute('role','status');
  function open(focus, origin) {
    opener = origin || null;
    checkboxes.forEach((input,k) => { input.checked = !!choices[k]; });
    panel.hidden = false;
    if (focus) h.focus();
  }
  function close() {
    panel.hidden = true;
    if (opener && opener.isConnected) opener.focus();
    else if (panel.contains(document.activeElement)) manage.focus();
    opener = null;
  }
  function save(next) {
    if (gpc) next = deny();
    const previous = choices;
    const updated = {version:cfg.version,timestamp:Date.now(),choices:next};
    try {
      localStorage.setItem(key,JSON.stringify(updated));
      if (localStorage.getItem(key) !== JSON.stringify(updated)) throw Error('storage');
    } catch {
      choices = deny();
      cleanRevoked(choices,previous);
      inserted.forEach(nodes => nodes.forEach(n => n.remove()));
      try { localStorage.removeItem(key); } catch {}
      if (keys.some(k => previous[k])) {
        try { if (!valid(JSON.parse(localStorage.getItem(key)))) { location.reload(); return; } } catch {}
        status.textContent = 'Le retrait n’a pas pu être mémorisé. Fermez cette page et effacez les données du site dans votre navigateur.';
      } else {
        status.textContent = 'Vos choix ne peuvent pas être enregistrés ; les services facultatifs restent bloqués.';
      }
      activate(); open(false); return;
    }
    receipt = updated; choices = next;
    if (keys.some(k => previous[k] && !next[k])) {
      cleanRevoked(next,previous);
      inserted.forEach(nodes => nodes.forEach(n => n.remove()));
      location.reload(); return;
    }
    activate(); status.textContent = ''; close();
    document.dispatchEvent(new CustomEvent('dendrila:consent', {detail:{...choices}}));
  }
  const refuse = button('Tout refuser', () => save(deny()));
  const accept = button('Tout accepter', () => save(Object.fromEntries(keys.map(k => [k,true]))));
  accept.disabled = gpc;
  const custom = button('Enregistrer mes choix', () => save(Object.fromEntries(keys.map(k => [k,checkboxes.get(k).checked]))));
  actions.append(refuse,accept,custom,button('Fermer sans modifier',close));
  panel.append(controls,actions,status);
  root.append(manage,panel);
  document.addEventListener('click', event => {
    const trigger = event.target.closest && event.target.closest('[data-dp-open]');
    if (trigger) { event.preventDefault(); open(true,trigger); }
  });
  panel.addEventListener('keydown', event => { if (event.key === 'Escape') close(); });
  // A new/changed policy never inherits obsolete authorisations.
  if (!receipt || (gpc && keys.some(k => receipt.choices[k]))) open(false);
  activate();
  new MutationObserver(activate).observe(document.body,{childList:true,subtree:true});
  // Withdrawals on another tab take effect on this tab as well.
  window.addEventListener('storage', event => {
    if (event.key !== key && event.key !== null) return;
    let r; try { r = JSON.parse(event.newValue); } catch {}
    const next = !gpc && valid(r) ? r.choices : deny();
    if (keys.some(k => choices[k] && !next[k])) {
      cleanRevoked(next,choices);
      inserted.forEach(nodes => nodes.forEach(n => n.remove()));
      location.reload();
    } else { choices = next; receipt = valid(r) ? r : null; activate(); }
  });
})();
