# PHP OpenAI Chatbot

A small PHP chatbot that calls the OpenAI Responses API from a `chat.php` endpoint and renders a browser chat UI in `index.php`.

## Setup

1. Copy the example config:

   ```powershell
   Copy-Item config.example.php config.php
   ```

2. Add your OpenAI API key to `config.php`, or set it as an environment variable:

   ```powershell
   $env:OPENAI_API_KEY="sk-your-api-key-here"
   ```

   The default model is `gpt-5.4-mini`. You can change `openai_model` in `config.php` or set `$env:OPENAI_MODEL`.

3. Start the PHP server from this folder:

   ```powershell
   php -S localhost:8080
   ```

4. Open `http://localhost:8080` in your browser.

## Files

- `index.php` contains the chat interface and browser-side JavaScript.
- `chat.php` validates requests, stores short session history, and calls `https://api.openai.com/v1/responses`.
- `config.example.php` shows the optional local config format.

Keep `config.php` private. It contains your API key.

For more updates [https://phpspiderblog.com]
