<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>AI Voice Call</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <style>
        body {
            font-family: system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            background: #f4f4f4;
            padding: 40px;
            color: #1f2937;
        }

        h2 {
            margin-bottom: 0.5rem;
        }

        #chat {
            height: 320px;
            overflow: auto;
            background: white;
            padding: 20px;
            border-radius: 12px;
            border: 1px solid rgba(0, 0, 0, .08);
        }

        .message {
            margin-bottom: 12px;
            line-height: 1.5;
        }

        .message.user {
            text-align: right;
        }

        #controls {
            margin-top: 18px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        button {
            padding: 12px 18px;
            font-size: 16px;
            border-radius: 10px;
            border: 1px solid rgba(0, 0, 0, .12);
            cursor: pointer;
            background: white;
        }

        button:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        #status {
            font-size: 14px;
            color: #555;
        }
    </style>
</head>

<body>
    <h2>AI Voice Assistant</h2>

    <div id="chat"></div>

    <div id="controls">
        <button id="toggleCall">🎤 Start Call</button>
        <span id="status">Idle</span>
    </div>

    <script>
        const chat = document.getElementById('chat');
        const toggleButton = document.getElementById('toggleCall');
        const statusEl = document.getElementById('status');

        const initialMessages = @json($messages ?? []);

        const recognition = new (window.SpeechRecognition || window.webkitSpeechRecognition)();
        recognition.lang = 'en-US';
        recognition.interimResults = true;
        recognition.continuous = true;

        let listening = false;
        let speaking = false;

        // Render previous conversation messages (if any)
        initialMessages.forEach((m) => {
            addMessage(m.role === 'user' ? 'You' : 'AI', m.content);
        });

        toggleButton.addEventListener('click', () => {
            if (listening) {
                stopCall();
            } else {
                startCall();
            }
        });

        function setStatus(text) {
            statusEl.textContent = text;
        }

        function startCall() {
            listening = true;
            toggleButton.textContent = '🛑 End Call';
            setStatus('Listening...');
            recognition.start();
        }

        function stopCall() {
            listening = false;
            toggleButton.textContent = '🎤 Start Call';
            setStatus('Idle');
            recognition.stop();
        }

        recognition.onresult = (event) => {
            for (let i = event.resultIndex; i < event.results.length; i++) {
                const result = event.results[i];

                if (!result.isFinal) {
                    setStatus('Listening... (processing)');
                    continue;
                }

                const transcript = result[0].transcript.trim();

                if (!transcript) {
                    continue;
                }

                addMessage('You', transcript);
                sendToAI(transcript);
            }
        };

        recognition.onend = () => {
            if (listening && !speaking) {
                // Keep listening when the user is still in call mode.
                recognition.start();
            }

            if (!listening) {
                setStatus('Idle');
            }
        };

        recognition.onerror = (event) => {
            console.error('Speech recognition error', event);
            setStatus('Error: ' + (event.error || 'unknown'));
        };

        function sendToAI(message) {
            setStatus('Thinking...');

            fetch('/ai-call', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ message }),
            })
                .then((res) => res.json())
                .then((data) => {
                    addMessage('AI', data.reply);
                    speak(data.reply);
                })
                .catch((error) => {
                    console.error(error);
                    setStatus('Something went wrong.');
                });
        }

        function addMessage(author, text) {
            const message = document.createElement('div');
            message.className = 'message ' + (author === 'You' ? 'user' : 'ai');
            message.innerHTML = `<strong>${author}:</strong> ${text}`;
            chat.appendChild(message);
            chat.scrollTop = chat.scrollHeight;
        }

        function speak(text) {
            if (!window.speechSynthesis) {
                return;
            }

            speaking = true;
            recognition.stop();

            const utterance = new SpeechSynthesisUtterance(text);
            utterance.lang = 'en-US';

            utterance.onend = () => {
                speaking = false;
                setStatus(listening ? 'Listening...' : 'Idle');

                if (listening) {
                    recognition.start();
                }
            };

            utterance.onerror = () => {
                speaking = false;
                setStatus('Speech error');

                if (listening) {
                    recognition.start();
                }
            };

            speechSynthesis.speak(utterance);
        }

        // Ensure recognition stops when leaving the page.
        window.addEventListener('beforeunload', () => {
            recognition.stop();
        });
    </script>
</body>
</html>
