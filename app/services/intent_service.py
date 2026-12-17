import re
import time

from app.database import get_connection
from app.services.product_service import keywords

# Words that appear in product names but say nothing about what a customer wants
GENERIC_WORDS = {"all", "natural", "pure", "best", "new", "dr"}

PAGE_WORDS = {"cart", "basket", "order", "orders", "profile", "login", "register",
              "signup", "checkout", "logout", "home", "homepage"}
PAGE_WORDS |= {"products", "product", "shop", "catalog", "catalogue"}
PAGE_PHRASES = ["log in", "sign in", "sign up", "log out"]
NAV_TRIGGERS = ["where", "how do i", "how can i", "how to", "link", "page",
                "open", "go to", "take me", "navigate"]

GREETING_WORDS = {"hi", "hello", "hey", "thanks", "thank", "bye", "goodbye", "namaste"}
PAYMENT_WORDS = {"pay", "payment", "payments", "upi", "cod", "card", "cards",
                 "netbanking", "emi", "wallet", "paypal"}
DELIVERY_WORDS = {"delivery", "deliver", "delivered", "shipping", "ship", "courier", "dispatch"}
STOCK_WORDS = {"stock", "available", "availability"}
INFO_TRIGGERS = ["what is", "what are", "tell me about", "price", "cost", "how much",
                 "brand", "size", "details", "describe", "information", "about"]
BROWSE_PHRASES = ["what do you sell", "what do you have", "what products", "all products",
                  "show products", "show me products", "list products", "categories",
                  "category", "catalog", "catalogue"]

# Everyday words mapped to real AgroMart categories (checked against the product list)
SYNONYMS = {
    "pest": "pesticide", "insect": "pesticide", "bug": "pesticide",
    "insecticide": "pesticide", "fungicide": "pesticide",
    "manure": "fertilizer", "compost": "fertilizer", "nutrient": "fertilizer",
    "drip": "irrigation", "sprinkler": "irrigation",
}

_vocab_cache = {"time": 0.0, "words": set()}


def _has_phrase(text, phrases):
    return any(re.search(r"\b" + re.escape(p) + r"\b", text) for p in phrases)


def _vocabulary():
    """Words from real product names, brands and categories (cached for 5 minutes)."""
    now = time.time()
    if _vocab_cache["words"] and now - _vocab_cache["time"] < 300:
        return _vocab_cache["words"]
    try:
        conn = get_connection()
        try:
            with conn.cursor() as cur:
                cur.execute("SELECT name, brand, category FROM products")
                rows = cur.fetchall()
        finally:
            conn.close()
    except Exception as exc:
        print("vocabulary error:", type(exc).__name__)
        return _vocab_cache["words"]  # empty on first failure -> fails closed
    words = {"seed"}  # "seeds" is a website grouping, not a database category
    for row in rows:
        for field in (row["name"], row["brand"], row["category"]):
            words.update(keywords(field))
    words -= GENERIC_WORDS
    _vocab_cache["words"] = words
    _vocab_cache["time"] = now
    return words


def classify(message):
    text = message.lower().strip()
    words = set(re.findall(r"[a-z0-9]+", text))
    _kw = keywords(text)
    _kw = _kw + [SYNONYMS[w] for w in _kw if w in SYNONYMS]
    product_words = list(dict.fromkeys(w for w in _kw if w in _vocabulary()))
    search_text = " ".join(product_words)

    def result(intent, with_search=False):
        return {"intent": intent, "search_text": search_text if with_search else "", "matched_by": "rules"}

    if len(words) <= 4 and words & GREETING_WORDS and not product_words:
        return result("greeting")
    if "track" in words or "tracking" in words or _has_phrase(
            text, ["where is my order", "where s my order", "when will my order",
                   "when will it arrive"]):
        return result("track_order")
    if words & PAYMENT_WORDS or _has_phrase(text, ["cash on delivery"]):
        return result("payment")
    if _has_phrase(text, ["place an order", "place order", "place my order", "make an order",
                          "how to order", "how do i order", "how can i order", "how to buy",
                          "how do i buy", "how can i buy", "want to order", "want to buy"]):
        return result("how_to_order", True)
    if _has_phrase(text, ["my order", "my orders", "order history", "order status",
                          "past order", "previous order"]) or "cancel" in words:
        return result("my_orders")
    if _has_phrase(text, NAV_TRIGGERS) and (words & PAGE_WORDS or _has_phrase(text, PAGE_PHRASES)):
        return result("navigation")
    if words & {"cart", "basket"}:
        return result("my_cart")
    if _has_phrase(text, ["my address", "my phone", "my profile", "my details",
                          "my number", "my account"]):
        return result("my_profile")
    if words & {"tool", "tools"}:
        return result("no_tools")
    if words & DELIVERY_WORDS:
        return result("delivery")
    if product_words and (words & STOCK_WORDS or _has_phrase(text, ["in stock"])):
        return result("stock", True)
    if product_words and _has_phrase(text, INFO_TRIGGERS):
        return result("product_info", True)
    if product_words:
        return result("product_search", True)
    if _has_phrase(text, BROWSE_PHRASES):
        return result("product_search")
    return result("off_topic")
