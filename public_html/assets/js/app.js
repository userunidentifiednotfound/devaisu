/* AISU4India front-end behaviour: quiz autosave/timer, small UI helpers. */
(function () {
  'use strict';

  function csrf() {
    var meta = document.querySelector('meta[name="csrf-token"]');
    if (meta) { return meta.getAttribute('content'); }
    var input = document.querySelector('input[name="_token"]');
    return input ? input.value : '';
  }

  function toast(message, type) {
    var wrap = document.getElementById('aisu-toast');
    if (!wrap) {
      wrap = document.createElement('div');
      wrap.id = 'aisu-toast';
      wrap.style.cssText = 'position:fixed;right:18px;bottom:18px;z-index:2000;max-width:320px';
      document.body.appendChild(wrap);
    }
    var el = document.createElement('div');
    el.className = 'alert alert-' + (type || 'success') + ' shadow-sm mb-2';
    el.textContent = message;
    wrap.appendChild(el);
    setTimeout(function () { el.remove(); }, 4000);
  }

  // Confirm destructive forms.
  document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (event) {
      if (!window.confirm(form.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });

  // Prevent duplicate submissions for regular forms.
  document.querySelectorAll('form[data-once]').forEach(function (form) {
    form.addEventListener('submit', function () {
      var button = form.querySelector('button[type="submit"]');
      if (button) {
        button.disabled = true;
        button.dataset.label = button.innerHTML;
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Saving…';
      }
    });
  });

  document.querySelectorAll('.option input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      var group = radio.closest('.question-card');
      if (!group) { return; }
      group.querySelectorAll('.option').forEach(function (option) { option.classList.remove('selected'); });
      radio.closest('.option').classList.add('selected');
    });
  });

  // ---------------------------------------------------------------- Quiz
  var quiz = document.getElementById('quiz-app');
  if (!quiz) { return; }

  var attemptId = parseInt(quiz.getAttribute('data-attempt'), 10);
  var expiresAt = parseInt(quiz.getAttribute('data-expires'), 10) * 1000;
  var form = document.getElementById('quiz-form');
  var timerEl = document.getElementById('quiz-clock');
  var progressEl = document.getElementById('quiz-progress');
  var answeredEl = document.getElementById('quiz-answered');
  var totalQuestions = parseInt(quiz.getAttribute('data-total'), 10) || 0;
  var answered = parseInt(quiz.getAttribute('data-answered'), 10) || 0;
  var submitted = false;
  var tabSwitches = 0;
  var MAX_TAB_SWITCHES = 3;

  function postAnswer(questionId, option) {
    return fetch(quiz.getAttribute('data-answer-url'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf(), 'Accept': 'application/json' },
      body: JSON.stringify({ attempt_id: attemptId, question_id: questionId, option: option, _token: csrf() })
    }).then(function (response) { return response.json().catch(function () { return {}; }); });
  }

  quiz.querySelectorAll('input[type="radio"]').forEach(function (radio) {
    radio.addEventListener('change', function () {
      postAnswer(radio.name.replace('q_', ''), radio.value).then(function (data) {
        if (data && data.ok) {
          answered = data.answered;
          updateProgress();
        } else if (data && data.error === 'expired') {
          window.location.reload();
        }
      }).catch(function () {
        toast('Answer could not be saved. Check your connection.', 'danger');
      });
    });
  });

  function updateProgress() {
    if (answeredEl) { answeredEl.textContent = answered + ' / ' + totalQuestions; }
    if (progressEl) {
      progressEl.style.width = Math.min(100, Math.round((answered / Math.max(1, totalQuestions)) * 100)) + '%';
    }
  }
  updateProgress();

  function tick() {
    if (submitted) { return; }
    var left = Math.max(0, Math.floor((expiresAt - Date.now()) / 1000));
    var minutes = Math.floor(left / 60);
    var seconds = left % 60;
    if (timerEl) {
      timerEl.textContent = minutes + ':' + (seconds < 10 ? '0' : '') + seconds;
      var box = document.getElementById('quiz-timer');
      if (box && left < 120) { box.classList.add('warning'); }
    }
    if (left <= 0) {
      submitted = true;
      if (form) { form.submit(); }
      return;
    }
    setTimeout(tick, 1000);
  }
  tick();

  window.addEventListener('beforeunload', function (event) {
    if (!submitted) {
      event.preventDefault();
      event.returnValue = '';
    }
  });

  if (form) {
    form.addEventListener('submit', function () { submitted = true; });
  }

  // Log focus/visibility changes for the attempt audit trail. These are
  // deterrents and evidence only; they cannot prove a candidate did not cheat.
  function logEvent(type) {
    if (submitted) { return; }
    var payload = JSON.stringify({ attempt_id: attemptId, type: type, details: 'client', _token: csrf() });
    if (navigator.sendBeacon) {
      var blob = new Blob([payload], { type: 'application/json' });
      navigator.sendBeacon(quiz.getAttribute('data-event-url'), blob);
    }
  }
  window.addEventListener('blur', function () { logEvent('focus_lost'); });
  var tabCounterEl = document.getElementById('quiz-tab-count');
  function updateTabCounter() {
    if (tabCounterEl) { tabCounterEl.textContent = tabSwitches + ' / ' + MAX_TAB_SWITCHES; }
    var box = document.getElementById('quiz-tab-box');
    if (box) {
      if (tabSwitches >= MAX_TAB_SWITCHES) { box.classList.add('warning'); }
      else if (tabSwitches > 0) { box.classList.remove('warning'); }
    }
  }
  updateTabCounter();

  // Fullscreen enforcement: try to enter fullscreen on load.
  function requestFullscreen() {
    var el = document.documentElement;
    if (el.requestFullscreen) { el.requestFullscreen().catch(function () {}); }
    else if (el.webkitRequestFullscreen) { el.webkitRequestFullscreen(); }
  }
  requestFullscreen();

  document.addEventListener('visibilitychange', function () {
    if (document.hidden) {
      logEvent('visibility_hidden');
      tabSwitches++;
      updateTabCounter();
      if (tabSwitches >= MAX_TAB_SWITCHES) {
        toast('You switched tabs ' + tabSwitches + ' times. The quiz will be submitted now.', 'danger');
        submitted = true;
        if (form) { form.submit(); }
      } else {
        toast('Tab switch detected (' + tabSwitches + '/' + MAX_TAB_SWITCHES + '). Stay on this tab.', 'warning');
      }
    }
  });
  window.addEventListener('blur', function () { logEvent('focus_lost'); });
})();
