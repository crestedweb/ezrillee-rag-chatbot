<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Modern RAG Chatbot</title>
<style>
body {
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    background: #e6f2ff; 
    margin: 0;
    padding: 0;
}

/* Floating Chat Widget Button */
#chat-widget-btn {
    position: fixed;
    bottom: 30px;
    right: 30px;
    background: #00bfa5; 
    color: white;
    border: none;
    border-radius: 50%;
    width: 60px;
    height: 60px;
    cursor: pointer;
    font-size: 28px;
    display: flex;
    align-items: center;
    justify-content: center;
    animation: bounceWidget 3s infinite;
    box-shadow: 0 4px 15px rgba(0,0,0,0.2);
    z-index: 1000;
}
@keyframes bounceWidget {
    0%, 100% { transform: translateY(0); }
    50% { transform: translateY(-8px); }
}

/* Tooltip */
#chat-tooltip {
    position: fixed;
    bottom: 100px;
    right: -250px;
    background: #00bfa5;
    color: white;
    padding: 12px 18px;
    border-radius: 10px;
    font-size: 14px;
    white-space: nowrap;
    z-index: 999;
    transition: right 1.2s cubic-bezier(0.65, 0, 0.35, 1);
}
#chat-tooltip.show { right: 100px; }

/* Chat Panel */
#chat-panel {
    position: fixed;
    bottom: 100px;
    right: 30px;
    width: 320px;
    max-width: 90%;
    background: rgba(255, 255, 255, 0.25);
    backdrop-filter: blur(15px);
    border-radius: 15px;
    box-shadow: 0 8px 25px rgba(0,0,0,0.3);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    transform: translateY(50px) scale(0);
    opacity: 0;
    transition: transform 0.5s ease, opacity 0.5s ease;
    z-index: 9999;
    max-height: 450px;
}
#chat-panel.open { transform: translateY(0) scale(1); opacity:1; }

/* Header */
#chat-header {
    background: rgba(0,191,165,0.6);
    padding: 12px;
    font-weight: bold;
    color: white;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
}
#close-chat { font-size: 20px; cursor: pointer; }

/* Chat Body */
#chat-container {
    padding: 10px;
    overflow-y: auto;
    flex: 1;
}

/* Chat Input */
#chat-input {
    display: flex;
    border-top: 1px solid rgba(0,191,165,0.4);
    padding: 6px;
    background: rgba(255,255,255,0.15);
    gap: 5px;
}
#question {
    flex: 1;
    padding: 8px;
    border-radius: 10px;
    border: none;
    outline: none;
    font-size: 14px;
    background: rgba(255,255,255,0.25);
    color: #333;
}
#send-btn, #voice-btn, #file-btn {
    background: #00bfa5;
    border: none;
    color: white;
    padding: 8px;
    border-radius: 10px;
    cursor: pointer;
}
#send-btn:hover, #voice-btn:hover, #file-btn:hover { background:#00a88c; }

/* MESSAGE ROW */
.msg-row { display: flex; margin-bottom: 8px; align-items: flex-start; gap: 8px; }
.assistant-avatar { width: 32px; height: 32px; border-radius: 50%; flex-shrink:0; }
.assistant-msg { background: rgba(0,191,165,0.3); color:#333; padding:8px 12px; border-radius:15px; max-width:70%; word-wrap:break-word; }
.user-row { justify-content:flex-end; }
.user-msg { background:#cce7ff; padding:8px 12px; border-radius:15px; max-width:70%; color:#333; word-wrap:break-word; }

/* Thinking Animation */
.thinking-dot { width:8px; height:8px; background:#444; border-radius:50%; display:inline-block; margin-right:3px; animation:thinking 1.2s infinite alternate; }
@keyframes thinking { from{transform:translateY(0);} to{transform:translateY(-8px);} }
</style>
</head>
<body>

<div id="chat-tooltip">Hello! 👋<br>You can talk to Ezrillee here!</div>
<button id="chat-widget-btn">💬</button>

<div id="chat-panel">
    <div id="chat-header">
        <span>Chat with Us</span>
        <span id="close-chat">&times;</span>
    </div>

    <div id="chat-container"></div>

    <div id="chat-input">
        <input type="text" id="question" placeholder="Type your message...">
        <button id="send-btn">Send</button>
        <button id="voice-btn" title="Speak">🎤</button>
        <input type="file" id="file-input" style="display:none;">
        <button id="file-btn" title="Attach file">📎</button>
    </div>
</div>

<script>
const chatBtn = document.getElementById('chat-widget-btn');
const chatPanel = document.getElementById('chat-panel');
const closeBtn = document.getElementById('close-chat');
const sendBtn = document.getElementById('send-btn');
const voiceBtn = document.getElementById('voice-btn');
const fileBtn = document.getElementById('file-btn');
const fileInput = document.getElementById('file-input');
const chatContainer = document.getElementById('chat-container');
const questionInput = document.getElementById('question');
const tooltip = document.getElementById('chat-tooltip');
let thinkingRow = null;

setTimeout(() => tooltip.classList.add('show'), 1000);

chatBtn.onclick = () => {
    tooltip.classList.remove('show');
    chatPanel.classList.add('open');
    chatBtn.style.display = 'none';
};

closeBtn.onclick = () => {
    chatPanel.classList.remove('open');
    chatBtn.style.display = 'flex';
};

sendBtn.onclick = sendQuestion;
questionInput.addEventListener('keypress', e => { if(e.key==='Enter') sendQuestion(); });

// File attachment
fileBtn.onclick = () => fileInput.click();
fileInput.onchange = () => {
    if(fileInput.files.length > 0) {
        const file = fileInput.files[0];
        appendMessage('user', `📎 ${file.name}`);
        // TODO: handle file upload to server here
        fileInput.value = '';
    }
};

// Voice input using Web Speech API
let recognition = null;
if('webkitSpeechRecognition' in window || 'SpeechRecognition' in window) {
    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
    recognition = new SpeechRecognition();
    recognition.continuous = false;
    recognition.lang = 'en-US';
    recognition.interimResults = false;
    recognition.maxAlternatives = 1;

    recognition.onresult = (event) => {
        const speech = event.results[0][0].transcript;
        questionInput.value = speech;
        sendQuestion();
    };
    recognition.onerror = (e) => console.log('Voice error:', e);
}
voiceBtn.onclick = () => { if(recognition) recognition.start(); };

// Append message function
function appendMessage(role, text) {
    const row = document.createElement('div');
    row.className = 'msg-row';
    if(role==='user') {
        row.classList.add('user-row');
        row.innerHTML = `<div class="user-msg">${text}</div>`;
    } else {
        row.innerHTML = `
            <img src="/IMG_Ezra.jpeg" class="assistant-avatar" alt="Bot">
            <div class="assistant-msg">${text}</div>
        `;
    }
    chatContainer.appendChild(row);
    chatContainer.scrollTop = chatContainer.scrollHeight;
}

// Typing effect for bot messages
function typeMessage(text) {
    const row = document.createElement('div');
    row.className = 'msg-row';
    row.innerHTML = `
        <img src="/IMG_Ezra.jpeg" class="assistant-avatar" alt="Bot">
        <div class="assistant-msg"></div>
    `;
    const msgDiv = row.querySelector('.assistant-msg');
    chatContainer.appendChild(row);
    let i=0;
    function type() {
        if(i<text.length){
            msgDiv.textContent += text.charAt(i);
            i++;
            chatContainer.scrollTop = chatContainer.scrollHeight;
            setTimeout(type, 25);
        }
    }
    type();
}

// Send question
async function sendQuestion() {
    const question = questionInput.value.trim();
    if(!question) return;
    appendMessage('user', question);
    questionInput.value = '';

    // Show thinking animation
    thinkingRow = document.createElement('div');
    thinkingRow.className = 'msg-row';
    thinkingRow.innerHTML = `
        <img src="/IMG_Ezra.jpeg" class="assistant-avatar" alt="Bot">
        <div class="assistant-msg">
            <span class="thinking-dot"></span>
            <span class="thinking-dot"></span>
            <span class="thinking-dot"></span>
        </div>
    `;
    chatContainer.appendChild(thinkingRow);

    const response = await fetch('/ask', {
        method:'POST',
        headers:{ 'Content-Type':'application/json','X-CSRF-TOKEN':'{{ csrf_token() }}' },
        body: JSON.stringify({ question })
    });

    const data = await response.json();
    thinkingRow.remove();

    data.forEach(ans => typeMessage(ans.text));
}
</script>
</body>
</html>
