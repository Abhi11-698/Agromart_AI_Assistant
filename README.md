# AgroMart AI Shopping Assistant

**AgroMart: Empowering Agriculture, Connecting Farmers.**

An agricultural e-commerce platform with a built-in shopping assistant, built together by
**Seema Targhale** and **Abhijeet Ghanwat**.

## Credits
Built together by **Seema Targhale** (https://github.com/SeemaTarghale) and **Abhijeet Ghanwat** (https://github.com/Abhi11-698/Agromart_AI_Assistant).

Stack: PHP, JavaScript and MySQL for the store; Python and FastAPI for the assistant.
The assistant was added to a separate copy of the website; the original site and database were not modified.

## Features
- Find products by name, brand or category, with price, pack size and listed stock
- Answer delivery, payment and "how do I order" questions using only verified website facts
- Give page links (products, seeds, cart, orders, profile, login)
- Show a logged-in customer's **own** cart, orders and saved address
- Say order tracking is coming soon, and show the current order status
- Politely refuse anything not about AgroMart

## How it works
A **rule-based** assistant (no AI language model):

```
Chat widget -> chatbot_api.php (reads PHP session) -> FastAPI (shared secret) -> MySQL (read-only)
```

Each message is matched to a fixed intent, which runs an approved query. Replies are built only
from that data, so nothing is invented.

## Privacy and safety
- Customer identity comes only from the server-side session, never from the browser
- Read-only MySQL user that cannot read passwords or emails
- Replies shown as plain text; the bot never adds to cart, places or cancels orders
- Secrets (`.env`, real `chatbot_config.php`) are not in this repo

## Repository layout
website/                      AgroMart site (clone) with the chatbot added
  chatbot_api.php             Bridge: reads the PHP session, forwards messages to FastAPI
  chatbot_widget.php          Floating chat button and window
chatbot-backend/              Python chatbot server (app/, docs/database_setup.sql, .env.example)
```

## Quick setup (XAMPP, macOS)
1. Put `website` in `htdocs`, create a database with the tables `products`, `users`, `cart`,
   `orders`, `order_items`, and set its name in `config/database.php`.
2. Run `chatbot-backend/docs/database_setup.sql` in phpMyAdmin (change the password first).
3. In `chatbot-backend`: `python3 -m venv venv`, `source venv/bin/activate`,
   `pip install fastapi "uvicorn[standard]" pymysql python-dotenv`
4. Copy `.env.example` to `.env`, and `config/chatbot_config.example.php` to
   `config/chatbot_config.php`, using the **same secret** (`openssl rand -hex 24`).
5. Add `<?php include __DIR__ . "/chatbot_widget.php"; ?>` before `</body>` on each page.
6. Start Apache and MySQL in XAMPP, then run `uvicorn app.main:app --reload --port 8000`.
7. Open `http://localhost/agromart_chatbot/` (use `localhost`, not `127.0.0.1`).

## Known limits
- Listed stock is not reduced at checkout
- Some products have no description
- Order tracking is not built yet; no payment methods are shown on the site
- Local development only; review security before any real deployment
