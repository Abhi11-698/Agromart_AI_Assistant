# AgroMart AI Chatbot

An AgroMart-only shopping assistant for the cloned site at
http://localhost/agromart_chatbot/ (database: agromart_chatbot).
The original agromart site and database are untouched.

## How it works
Browser widget (chatbot_widget.php) -> chatbot_api.php (reads the PHP session)
-> FastAPI on 127.0.0.1:8000 (/chat, secret-protected) -> MySQL (read-only user).
No AI model is used: a rule-based intent matcher picks one fixed intent, and
fixed SQL queries and verified facts produce the reply. Anything unrecognised
gets the polite "I can only help with AgroMart" reply.

## Starting it after a restart
1. Open XAMPP and start Apache and MySQL.
2. In Terminal:
       cd ~/agromart-ai-chatbot
       source venv/bin/activate
       uvicorn app.main:app --reload --port 8000
3. Open http://localhost/agromart_chatbot/ (use localhost, not 127.0.0.1).

## Files
- app/main.py            FastAPI app (only /health and /chat)
- app/routes/chat.py     /chat route, checks the shared secret
- app/services/intent_service.py   rule-based intents and synonyms
- app/services/reply_service.py    builds replies from data
- app/services/product_service.py  product queries
- app/services/user_service.py     cart, orders, profile (by session user id)
- app/services/facts.py            verified website facts
- .env                   database login and BRIDGE_SECRET (never share)

Site side (in /Applications/XAMPP/htdocs/agromart_chatbot/):
chatbot_api.php, chatbot_widget.php, config/chatbot_config.php

## Safety rules
- Customer identity comes only from the PHP session, never from the browser.
- chatbot_ro MySQL user is SELECT-only and cannot read users.password or email.
- Replies are shown as plain text; only known page names become links.
- Not claimed: order tracking (coming soon), payment methods, delivery times.

## Known limits
- Stock numbers are what the site lists; checkout does not reduce them.
- Many products have no description; the bot says so.
- Local development only; not deployed.
