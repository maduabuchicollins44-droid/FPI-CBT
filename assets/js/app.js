/* Adds a Show / Hide button to every password box. */
(function () {
  'use strict';
  var boxes = document.querySelectorAll('input[type="password"]');
  Array.prototype.forEach.call(boxes, function (input) {
    var wrap = document.createElement('div');
    wrap.className = 'pwwrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);
    var btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pwtoggle';
    btn.textContent = 'Show';
    btn.setAttribute('aria-label', 'Show or hide the password');
    btn.onclick = function () {
      var hidden = input.type === 'password';
      input.type = hidden ? 'text' : 'password';
      btn.textContent = hidden ? 'Hide' : 'Show';
      input.focus();
    };
    wrap.appendChild(btn);
  });
})();
