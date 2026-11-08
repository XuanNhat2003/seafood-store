<!-- Floating Chat Button -->
<div id="ai-chat-toggle" class="ai-chat-toggle" title="Chat với trợ lý tư vấn">
    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
    </svg>
    <span class="chat-badge-dot"></span>
</div>

<!-- Chatbox Container -->
<div id="ai-chat-box" class="ai-chat-box d-none">
    <div class="ai-chat-header">
        <div class="d-flex align-items-center gap-2">
            <div class="ai-chat-avatar">🦞</div>
            <div>
                <h6 class="mb-0 fw-bold text-white">Tư Vấn Hải Sản (AI)</h6>
                <small class="text-white-50"><span class="online-indicator"></span> Trực tuyến 24/7</small>
            </div>
        </div>
        <button type="button" id="ai-chat-close" class="btn-close-chat" aria-label="Đóng">&times;</button>
    </div>

    <div class="ai-chat-messages" id="ai-chat-messages">
        <div class="chat-msg bot">
            <div class="chat-bubble">
                Xin chào anh/chị! 👋 Em là trợ lý AI của Hải Sản Tươi Ngon. Em có thể giúp gì cho anh/chị về chọn hải sản, báo giá hoặc cách làm món ngon hôm nay ạ?
            </div>
        </div>
    </div>

    <!-- Quick questions suggestions -->
    <div class="ai-chat-suggestions" id="ai-chat-suggestions">
        <button class="suggestion-chip">Hôm nay có hải sản gì tươi?</button>
        <button class="suggestion-chip">Lẩu 4 người ăn gì ngon?</button>
        <button class="suggestion-chip">Phí ship tính thế nào?</button>
    </div>

    <form id="ai-chat-form" class="ai-chat-footer">
        <input type="text" id="ai-chat-input" placeholder="Nhập câu hỏi (ví dụ: cua hoàng đế giá sao)..." autocomplete="off" maxlength="500">
        <button type="submit" id="ai-chat-send" title="Gửi">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <line x1="22" y1="2" x2="11" y2="13"></line>
                <polygon points="22 2 15 22 11 13 2 9 22 2"></polygon>
            </svg>
        </button>
    </form>
</div>

<style>
/* Chat Widget Styles */
.ai-chat-toggle {
    position: fixed;
    bottom: 25px;
    right: 25px;
    width: 56px;
    height: 56px;
    border-radius: 50%;
    background: linear-gradient(135deg, #1577c4, #0b497b);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 16px rgba(21, 119, 196, 0.4);
    z-index: 9999;
    transition: transform 0.2s, box-shadow 0.2s;
}
.ai-chat-toggle:hover {
    transform: scale(1.08);
    box-shadow: 0 6px 20px rgba(21, 119, 196, 0.6);
}
.chat-badge-dot {
    position: absolute;
    top: 2px;
    right: 2px;
    width: 12px;
    height: 12px;
    background: #22c55e;
    border: 2px solid #fff;
    border-radius: 50%;
}
.ai-chat-box {
    position: fixed;
    bottom: 90px;
    right: 25px;
    width: 360px;
    height: 500px;
    max-width: calc(100vw - 40px);
    max-height: calc(100vh - 120px);
    background: #fff;
    border-radius: 16px;
    box-shadow: 0 10px 30px rgba(0,0,0,0.18);
    display: flex;
    flex-direction: column;
    overflow: hidden;
    z-index: 9999;
    border: 1px solid #e2e8f0;
}
.ai-chat-header {
    background: linear-gradient(135deg, #1577c4, #0b497b);
    padding: 12px 16px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.ai-chat-avatar {
    width: 36px;
    height: 36px;
    background: rgba(255,255,255,0.2);
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 20px;
}
.online-indicator {
    display: inline-block;
    width: 8px;
    height: 8px;
    background: #22c55e;
    border-radius: 50%;
    margin-right: 4px;
}
.btn-close-chat {
    background: none;
    border: none;
    color: #fff;
    font-size: 24px;
    cursor: pointer;
    line-height: 1;
}
.ai-chat-messages {
    flex: 1;
    padding: 14px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 10px;
    background: #f8fafc;
}
.chat-msg {
    display: flex;
    max-width: 85%;
}
.chat-msg.bot {
    align-self: flex-start;
}
.chat-msg.user {
    align-self: flex-end;
}
.chat-bubble {
    padding: 10px 14px;
    border-radius: 14px;
    font-size: 14px;
    line-height: 1.45;
    word-break: break-word;
    white-space: pre-wrap;
}
.chat-msg.bot .chat-bubble {
    background: #fff;
    color: #1e293b;
    border-bottom-left-radius: 2px;
    border: 1px solid #e2e8f0;
}
.chat-msg.user .chat-bubble {
    background: #1577c4;
    color: #fff;
    border-bottom-right-radius: 2px;
}
.ai-chat-suggestions {
    padding: 6px 12px;
    display: flex;
    gap: 6px;
    overflow-x: auto;
    background: #fff;
    border-top: 1px solid #f1f5f9;
}
.suggestion-chip {
    white-space: nowrap;
    font-size: 12px;
    padding: 4px 10px;
    border-radius: 12px;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    cursor: pointer;
}
.suggestion-chip:hover {
    background: #e2e8f0;
}
.ai-chat-footer {
    display: flex;
    padding: 10px;
    background: #fff;
    border-top: 1px solid #e2e8f0;
    gap: 8px;
}
.ai-chat-footer input {
    flex: 1;
    border: 1px solid #cbd5e1;
    border-radius: 20px;
    padding: 8px 14px;
    font-size: 13.5px;
    outline: none;
}
.ai-chat-footer input:focus {
    border-color: #1577c4;
}
.ai-chat-footer button {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #1577c4;
    color: #fff;
    border: none;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
}
.ai-chat-footer button:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}
.typing-dots span {
    animation: blink 1.4s infinite both;
    font-weight: bold;
}
.typing-dots span:nth-child(2) { animation-delay: .2s; }
.typing-dots span:nth-child(3) { animation-delay: .4s; }
@keyframes blink { 0% { opacity: .2; } 20% { opacity: 1; } 100% { opacity: .2; } }
</style>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const chatToggle = document.getElementById('ai-chat-toggle');
    const chatBox = document.getElementById('ai-chat-box');
    const chatClose = document.getElementById('ai-chat-close');
    const chatForm = document.getElementById('ai-chat-form');
    const chatInput = document.getElementById('ai-chat-input');
    const chatMessages = document.getElementById('ai-chat-messages');
    const sendBtn = document.getElementById('ai-chat-send');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

    // Mở / Đóng khung chat
    chatToggle.addEventListener('click', () => {
        chatBox.classList.toggle('d-none');
        if (!chatBox.classList.contains('d-none')) {
            chatInput.focus();
            scrollToBottom();
        }
    });

    chatClose.addEventListener('click', () => {
        chatBox.classList.add('d-none');
    });

    // Bấm câu hỏi mẫu
    document.querySelectorAll('.suggestion-chip').forEach(btn => {
        btn.addEventListener('click', function() {
            chatInput.value = this.innerText;
            chatForm.dispatchEvent(new Event('submit'));
        });
    });

    // Xử lý gửi tin nhắn
    chatForm.addEventListener('submit', async function (e) {
        e.preventDefault();
        const text = chatInput.value.trim();
        if (!text) return;

        // 1. Thêm tin nhắn của User
        appendMessage('user', text);
        chatInput.value = '';
        chatInput.disabled = true;
        sendBtn.disabled = true;

        // 2. Thêm indicator đang gõ
        const typingId = appendTypingIndicator();
        scrollToBottom();

        try {
            const res = await fetch("{{ route('chat.send') }}", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ message: text })
            });

            const data = await res.json();
            removeTypingIndicator(typingId);

            if (data.reply) {
                appendMessage('bot', data.reply);
            } else {
                appendMessage('bot', 'Dạ hiện tại em đang gặp sự cố kết nối, anh/chị vui lòng thử lại sau ạ!');
            }
        } catch (error) {
            removeTypingIndicator(typingId);
            appendMessage('bot', 'Lỗi kết nối tới máy chủ. Vui lòng kiểm tra lại mạng!');
        } finally {
            chatInput.disabled = false;
            sendBtn.disabled = false;
            chatInput.focus();
            scrollToBottom();
        }
    });

    function appendMessage(sender, text) {
        const msgDiv = document.createElement('div');
        msgDiv.className = `chat-msg ${sender}`;
        const bubble = document.createElement('div');
        bubble.className = 'chat-bubble';
        bubble.textContent = text;
        msgDiv.appendChild(bubble);
        chatMessages.appendChild(msgDiv);
        scrollToBottom();
    }

    function appendTypingIndicator() {
        const id = 'typing-' + Date.now();
        const msgDiv = document.createElement('div');
        msgDiv.className = 'chat-msg bot';
        msgDiv.id = id;
        msgDiv.innerHTML = `<div class="chat-bubble typing-dots">Đang suy nghĩ<span>.</span><span>.</span><span>.</span></div>`;
        chatMessages.appendChild(msgDiv);
        return id;
    }

    function removeTypingIndicator(id) {
        const el = document.getElementById(id);
        if (el) el.remove();
    }

    function scrollToBottom() {
        chatMessages.scrollTop = chatMessages.scrollHeight;
    }
});
</script>