/* Exam screen: timer (server controlled), autosave, navigator, flag, submit. */
(function () {
  'use strict';
  var E = window.EXAM;
  var qs = E.questions;
  var answers = E.answers || {};
  var flags = E.flags || {};
  var cur = 0;
  var deadline = Date.now() + E.remaining * 1000;
  var pending = {};          // question id -> latest unsaved payload
  var submitting = false;
  var timerEl = document.getElementById('timer');
  var panel = document.getElementById('qpanel');
  var grid = document.getElementById('navgrid');
  var progress = document.getElementById('progress');
  var modal = document.getElementById('modal');
  var saveStateEl = null;

  function pad(n) { return (n < 10 ? '0' : '') + n; }

  function post(url, body) {
    return fetch(url, {
      method: 'POST',
      credentials: 'same-origin',
      headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-Token': E.csrf },
      body: JSON.stringify(body)
    }).then(function (r) { return r.json(); });
  }

  function setState(text, bad) {
    if (!saveStateEl) { return; }
    saveStateEl.textContent = text;
    saveStateEl.className = 'savestate' + (bad ? ' err' : '');
  }

  function handleReply(res) {
    if (res && (res.expired || res.finished)) { window.location.href = E.resultUrl; return false; }
    if (res && typeof res.remaining === 'number') { deadline = Date.now() + res.remaining * 1000; }
    return true;
  }

  function save(qid) {
    var body = { attempt_id: E.attemptId, question_id: qid,
                 option_id: answers[qid] !== undefined ? answers[qid] : null,
                 flagged: flags[qid] ? 1 : 0 };
    pending[qid] = body;
    setState('Saving...', false);
    return post(E.saveUrl, body).then(function (res) {
      if (res && res.ok) {
        delete pending[qid];
        if (handleReply(res)) { setState(Object.keys(pending).length ? 'Saving...' : 'Saved', false); }
      } else if (res && (res.expired || res.finished)) {
        handleReply(res);
      } else if (res && res.login) {
        setState('Session ended. Log in again.', true);
      } else {
        setState('Not saved: ' + ((res && res.error) || 'error'), true);
      }
    }).catch(function () { setState('No connection. Retrying...', true); });
  }

  // retry anything that failed to save
  setInterval(function () {
    var ids = Object.keys(pending);
    if (!ids.length || submitting) { return; }
    ids.forEach(function (id) {
      post(E.saveUrl, pending[id]).then(function (res) {
        if (res && res.ok) { delete pending[id]; handleReply(res); if (!Object.keys(pending).length) { setState('Saved', false); } }
        else if (res && (res.expired || res.finished)) { handleReply(res); }
      }).catch(function () { setState('No connection. Retrying...', true); });
    });
  }, 4000);

  // keep the clock in step with the server every 30 seconds
  setInterval(function () {
    if (submitting) { return; }
    post(E.saveUrl, { attempt_id: E.attemptId }).then(handleReply).catch(function () {});
  }, 30000);

  function tick() {
    var left = Math.max(0, Math.round((deadline - Date.now()) / 1000));
    timerEl.textContent = pad(Math.floor(left / 3600)) + ':' + pad(Math.floor((left % 3600) / 60)) + ':' + pad(left % 60);
    timerEl.className = 'timer' + (left <= 300 ? ' low' : '');
    if (left <= 0 && !submitting) { doSubmit(true); }
  }
  setInterval(tick, 500);

  function answeredCount() {
    var n = 0;
    qs.forEach(function (q) { if (answers[q.id] !== undefined && answers[q.id] !== null) { n++; } });
    return n;
  }

  function renderNav() {
    grid.innerHTML = '';
    qs.forEach(function (q, i) {
      var b = document.createElement('button');
      b.type = 'button';
      b.textContent = i + 1;
      var cls = [];
      if (answers[q.id] !== undefined && answers[q.id] !== null) { cls.push('ans'); }
      if (flags[q.id]) { cls.push('flag'); }
      if (i === cur) { cls.push('cur'); }
      b.className = cls.join(' ');
      b.onclick = function () { cur = i; render(); };
      grid.appendChild(b);
    });
    progress.textContent = 'Answered ' + answeredCount() + ' of ' + qs.length;
  }

  function render() {
    var q = qs[cur];
    panel.innerHTML = '';
    var num = document.createElement('div');
    num.className = 'qnum';
    num.textContent = 'Question ' + (cur + 1) + ' of ' + qs.length;
    panel.appendChild(num);
    var t = document.createElement('div');
    t.className = 'qtext';
    t.textContent = q.text;
    panel.appendChild(t);
    if (q.img) {
      var im = document.createElement('img');
      im.src = q.img; im.className = 'qimg'; im.alt = 'Question image';
      panel.appendChild(im);
    }
    var letters = 'ABCDE';
    q.options.forEach(function (o, i) {
      var d = document.createElement('div');
      d.className = 'opt' + (answers[q.id] === o.id ? ' sel' : '');
      var l = document.createElement('span'); l.className = 'letter'; l.textContent = letters.charAt(i) + '.';
      var tx = document.createElement('span'); tx.textContent = o.text;
      d.appendChild(l); d.appendChild(tx);
      d.onclick = function () { answers[q.id] = o.id; render(); save(q.id); };
      panel.appendChild(d);
    });
    var nav = document.createElement('div');
    nav.className = 'qnav';
    var prev = document.createElement('button'); prev.type = 'button'; prev.textContent = '< Previous'; prev.disabled = cur === 0;
    prev.onclick = function () { if (cur > 0) { cur--; render(); } };
    var flag = document.createElement('button'); flag.type = 'button'; flag.className = 'gold';
    flag.textContent = flags[q.id] ? 'Unflag' : 'Flag';
    flag.style.background = '#F2B705'; flag.style.color = '#1B1A42';
    flag.onclick = function () { flags[q.id] = flags[q.id] ? 0 : 1; render(); save(q.id); };
    var next = document.createElement('button'); next.type = 'button'; next.textContent = 'Next >'; next.disabled = cur === qs.length - 1;
    next.onclick = function () { if (cur < qs.length - 1) { cur++; render(); } };
    saveStateEl = document.createElement('span'); saveStateEl.className = 'savestate'; saveStateEl.textContent = Object.keys(pending).length ? 'Saving...' : '';
    nav.appendChild(prev); nav.appendChild(flag); nav.appendChild(next); nav.appendChild(saveStateEl);
    panel.appendChild(nav);
    renderNav();
  }

  function doSubmit(auto) {
    if (submitting) { return; }
    submitting = true;
    modal.className = 'modal';
    panel.innerHTML = '<p>' + (auto ? 'Time is up. ' : '') + 'Submitting your test...</p>';
    var tries = 0;
    function attempt() {
      post(E.submitUrl, { attempt_id: E.attemptId }).then(function (res) {
        if (res && res.ok) { window.location.href = res.redirect || E.resultUrl; }
        else { retry(); }
      }).catch(retry);
    }
    function retry() {
      tries++;
      panel.innerHTML = '<p class="savestate err">Could not reach the server. Retrying (' + tries + ')... Do not close this page.</p>';
      setTimeout(attempt, 3000);
    }
    // send any unsaved answers first, then submit
    var ids = Object.keys(pending);
    if (!ids.length) { attempt(); return; }
    Promise.all(ids.map(function (id) { return post(E.saveUrl, pending[id]).catch(function () {}); })).then(attempt, attempt);
  }

  document.getElementById('submitBtn').onclick = function () {
    var left = qs.length - answeredCount();
    var flagged = Object.keys(flags).filter(function (k) { return flags[k]; }).length;
    var txt = 'You have answered ' + answeredCount() + ' of ' + qs.length + ' questions.';
    if (left > 0) { txt += ' ' + left + ' unanswered.'; }
    if (flagged > 0) { txt += ' ' + flagged + ' flagged for review.'; }
    document.getElementById('modalText').textContent = txt + ' You cannot change answers after submitting.';
    modal.className = 'modal show';
  };
  document.getElementById('confirmSubmit').onclick = function () { doSubmit(false); };
  document.getElementById('cancelSubmit').onclick = function () { modal.className = 'modal'; };

  document.addEventListener('keydown', function (e) {
    if (modal.className.indexOf('show') !== -1) { return; }
    if (e.key === 'ArrowRight' && cur < qs.length - 1) { cur++; render(); }
    if (e.key === 'ArrowLeft' && cur > 0) { cur--; render(); }
  });
  window.addEventListener('beforeunload', function (e) {
    if (!submitting && Object.keys(pending).length) { e.preventDefault(); e.returnValue = ''; }
  });

  render();
  tick();
})();
