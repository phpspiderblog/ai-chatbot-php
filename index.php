<?php
session_start();

if (empty($_SESSION['chatbot_csrf'])) {
    $_SESSION['chatbot_csrf'] = bin2hex(random_bytes(32));
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>AI Chatbot</title>
    <style>
        :root {
            color-scheme: light;
            --bg: #f5f7fb;
            --panel: #ffffff;
            --text: #1f2937;
            --muted: #64748b;
            --line: #d9e0ea;
            --accent: #0f766e;
            --accent-strong: #115e59;
            --user: #e0f2fe;
            --assistant: #f8fafc;
            --danger: #b91c1c;
            --shadow: 0 18px 45px rgba(15, 23, 42, 0.11);
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, Helvetica, sans-serif;
            background: var(--bg);
            color: var(--text);
        }

        .app {
            width: min(980px, calc(100% - 28px));
            min-height: 100vh;
            margin: 0 auto;
            display: grid;
            grid-template-rows: auto 1fr auto;
            gap: 16px;
            padding: 22px 0;
        }

        .topbar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 16px 18px;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        .brand {
            min-width: 0;
        }

        h1 {
            margin: 0;
            font-size: 22px;
            line-height: 1.2;
            font-weight: 700;
            letter-spacing: 0;
        }

        .subtitle {
            margin: 5px 0 0;
            color: var(--muted);
            font-size: 14px;
            line-height: 1.4;
        }

        .status {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            color: var(--muted);
            font-size: 13px;
            white-space: nowrap;
        }

        .status-dot {
            width: 9px;
            height: 9px;
            border-radius: 50%;
            background: #22c55e;
            box-shadow: 0 0 0 4px rgba(34, 197, 94, 0.14);
        }

        .chat-shell {
            min-height: 0;
            display: grid;
            grid-template-rows: 1fr;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
            overflow: hidden;
        }

        .messages {
            min-height: 420px;
            max-height: calc(100vh - 220px);
            overflow-y: auto;
            padding: 22px;
        }

        .message {
            display: grid;
            gap: 7px;
            width: min(760px, 100%);
            margin-bottom: 18px;
        }

        .message.user {
            margin-left: auto;
        }

        .message.assistant {
            margin-right: auto;
        }

        .role {
            color: var(--muted);
            font-size: 12px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .user .role {
            text-align: right;
        }

        .bubble {
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 13px 14px;
            line-height: 1.55;
            white-space: pre-wrap;
            overflow-wrap: anywhere;
        }

        .user .bubble {
            background: var(--user);
            border-color: #bae6fd;
        }

        .assistant .bubble {
            background: var(--assistant);
        }

        .composer {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 12px;
            padding: 16px;
            background: var(--panel);
            border: 1px solid var(--line);
            border-radius: 8px;
            box-shadow: var(--shadow);
        }

        textarea {
            width: 100%;
            min-height: 52px;
            max-height: 180px;
            resize: vertical;
            border: 1px solid var(--line);
            border-radius: 8px;
            padding: 13px 14px;
            color: var(--text);
            font: inherit;
            line-height: 1.45;
            outline: none;
        }

        textarea:focus {
            border-color: var(--accent);
            box-shadow: 0 0 0 3px rgba(15, 118, 110, 0.14);
        }

        button {
            min-width: 112px;
            height: 52px;
            border: 0;
            border-radius: 8px;
            background: var(--accent);
            color: #ffffff;
            font: inherit;
            font-weight: 700;
            cursor: pointer;
        }

        button:hover {
            background: var(--accent-strong);
        }

        button:disabled {
            cursor: wait;
            opacity: 0.68;
        }

        .error {
            color: var(--danger);
        }

        @media (max-width: 640px) {
            .app {
                width: min(100% - 18px, 980px);
                gap: 10px;
                padding: 10px 0;
            }

            .topbar {
                align-items: flex-start;
                flex-direction: column;
            }

            .messages {
                min-height: 360px;
                max-height: calc(100vh - 245px);
                padding: 14px;
            }

            .composer {
                grid-template-columns: 1fr;
            }

            button {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main class="app">
        <header class="topbar">
            <div class="brand">
                <h1>AI Chatbot</h1>
                <p class="subtitle">PHP frontend and backend using the OpenAI Responses API.</p>
            </div>
            <div class="status" aria-live="polite">
                <span class="status-dot" aria-hidden="true"></span>
                <span id="statusText">Ready</span>
            </div>
        </header>

        <section class="chat-shell" aria-label="Chat conversation">
            <div id="messages" class="messages">
                <article class="message assistant">
                    <div class="role">Assistant</div>
                    <div class="bubble">Hi. Ask me anything and I will answer using your OpenAI API key.</div>
                </article>
            </div>
        </section>

        <form id="chatForm" class="composer">
            <input type="hidden" id="csrf" value="<?php echo htmlspecialchars($_SESSION['chatbot_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <textarea id="messageInput" name="message" placeholder="Type your message..." autocomplete="off" required></textarea>
            <button id="sendButton" type="submit">Send</button>
        </form>
    </main>

    <script>
        const form = document.getElementById('chatForm');
        const input = document.getElementById('messageInput');
        const messages = document.getElementById('messages');
        const sendButton = document.getElementById('sendButton');
        const statusText = document.getElementById('statusText');
        const csrf = document.getElementById('csrf').value;

        function appendMessage(role, text, isError = false) {
            const article = document.createElement('article');
            article.className = `message ${role}`;

            const label = document.createElement('div');
            label.className = 'role';
            label.textContent = role === 'user' ? 'You' : 'Assistant';

            const bubble = document.createElement('div');
            bubble.className = isError ? 'bubble error' : 'bubble';
            bubble.textContent = text;

            article.append(label, bubble);
            messages.appendChild(article);
            messages.scrollTop = messages.scrollHeight;
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();

            const message = input.value.trim();
            if (!message) {
                return;
            }

            appendMessage('user', message);
            input.value = '';
            input.focus();
            sendButton.disabled = true;
            statusText.textContent = 'Thinking';

            try {
                const response = await fetch('chat.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrf
                    },
                    body: JSON.stringify({ message })
                });

                const data = await response.json();
                if (!response.ok || data.error) {
                    throw new Error(data.error || 'The chatbot could not respond.');
                }

                appendMessage('assistant', data.reply);
                statusText.textContent = 'Ready';
            } catch (error) {
                appendMessage('assistant', error.message, true);
                statusText.textContent = 'Needs attention';
            } finally {
                sendButton.disabled = false;
            }
        });

        input.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                form.requestSubmit();
            }
        });
    </script>
</body>
</html>
