<style>
#agro-chat-btn{position:fixed;right:20px;bottom:20px;width:60px;height:60px;border-radius:50%;border:none;cursor:pointer;background:linear-gradient(135deg,#28a745 0%,#20c997 100%);color:#fff;font-size:28px;box-shadow:0 4px 12px rgba(0,0,0,.25);z-index:9999}
#agro-chat-win{position:fixed;right:20px;bottom:90px;width:350px;max-width:calc(100vw - 40px);height:480px;max-height:calc(100vh - 120px);background:#fff;border-radius:12px;box-shadow:0 6px 24px rgba(0,0,0,.3);display:none;flex-direction:column;overflow:hidden;z-index:9999;font-family:Arial,sans-serif}
#agro-chat-head{background:linear-gradient(135deg,#28a745 0%,#20c997 100%);color:#fff;padding:12px 14px;display:flex;justify-content:space-between;align-items:center;font-weight:bold}
#agro-chat-head button{background:none;border:none;color:#fff;cursor:pointer;font-size:13px;margin-left:8px}
#agro-chat-msgs{flex:1;overflow-y:auto;padding:12px;background:#f4f7f4}
.agro-msg{max-width:85%;margin:6px 0;padding:8px 12px;border-radius:12px;font-size:14px;line-height:1.4;white-space:pre-wrap;word-wrap:break-word}
.agro-bot{background:#fff;color:#222;border:1px solid #e0e6e0;margin-right:auto}
.agro-me{background:#28a745;color:#fff;margin-left:auto}
.agro-msg a{color:#1a7f37;font-weight:bold}
.agro-me a{color:#fff}
#agro-chat-form{display:flex;border-top:1px solid #ddd}
#agro-chat-input{flex:1;border:none;padding:12px;font-size:14px;outline:none}
#agro-chat-send{border:none;background:#28a745;color:#fff;padding:0 16px;cursor:pointer;font-size:14px}
#agro-chat-send:disabled{background:#9bc9a6;cursor:default}
</style>

<button id="agro-chat-btn" type="button" aria-label="Open AgroMart assistant">💬</button>
<div id="agro-chat-win">
  <div id="agro-chat-head">
    <span>🌱 AgroMart Assistant</span>
    <span><button id="agro-chat-clear" type="button">Clear</button><button id="agro-chat-close" type="button">✕</button></span>
  </div>
  <div id="agro-chat-msgs"></div>
  <div id="agro-chat-form">
    <input id="agro-chat-input" type="text" maxlength="500" placeholder="Ask about products, delivery, orders..." autocomplete="off">
    <button id="agro-chat-send" type="button">Send</button>
  </div>
</div>

<script>
(function () {
  var WELCOME = "Hello! I'm the AgroMart shopping assistant. I can help you find products, check prices and stock, and answer questions about delivery, your cart and your orders.";
  var win = document.getElementById('agro-chat-win');
  var msgs = document.getElementById('agro-chat-msgs');
  var input = document.getElementById('agro-chat-input');
  var sendBtn = document.getElementById('agro-chat-send');
  var busy = false;

  // Safe rendering: text goes in as text nodes; only known page names become links.
  function fill(el, text) {
    var re = /\b([a-z_]+\.php(?:\?category=[a-z]+)?)/g, last = 0, m;
    while ((m = re.exec(text)) !== null) {
      el.appendChild(document.createTextNode(text.slice(last, m.index)));
      var a = document.createElement('a');
      a.href = m[1];
      a.textContent = m[1].replace(/\.php.*$/, '');
      el.appendChild(a);
      last = m.index + m[1].length;
    }
    el.appendChild(document.createTextNode(text.slice(last)));
  }

  function add(text, who) {
    var d = document.createElement('div');
    d.className = 'agro-msg ' + (who === 'me' ? 'agro-me' : 'agro-bot');
    fill(d, text);
    msgs.appendChild(d);
    msgs.scrollTop = msgs.scrollHeight;
    return d;
  }

  function reset() { msgs.innerHTML = ''; add(WELCOME, 'bot'); }

  function send() {
    var text = input.value.trim();
    if (!text || busy) return;
    busy = true; sendBtn.disabled = true; input.value = '';
    add(text, 'me');
    var wait = add('Typing...', 'bot');
    fetch('chatbot_api.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/json'},
      body: JSON.stringify({message: text})
    })
    .then(function (r) { return r.json(); })
    .then(function (d) { wait.textContent = ''; fill(wait, d.reply || d.error || 'Sorry, something went wrong.'); })
    .catch(function () { wait.textContent = 'Sorry, I could not reach the assistant. Please try again.'; })
    .then(function () { busy = false; sendBtn.disabled = false; msgs.scrollTop = msgs.scrollHeight; input.focus(); });
  }

  document.getElementById('agro-chat-btn').onclick = function () {
    win.style.display = win.style.display === 'flex' ? 'none' : 'flex';
    if (win.style.display === 'flex') input.focus();
  };
  document.getElementById('agro-chat-close').onclick = function () { win.style.display = 'none'; };
  document.getElementById('agro-chat-clear').onclick = reset;
  sendBtn.onclick = send;
  input.addEventListener('keydown', function (e) { if (e.key === 'Enter') send(); });
  reset();
})();
</script>
