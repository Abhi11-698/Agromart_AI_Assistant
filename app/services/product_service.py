import re

from app.database import get_connection

# Real categories in the AgroMart database (verified)
CATEGORIES = [
    "fertilizers", "flowers", "fruits", "grains", "herbs",
    "irrigation", "millets", "pesticides", "spices", "vegetables",
]

# "Seeds" is a website grouping, not a database category
SEED_CATEGORIES = ["grains", "millets", "vegetables", "fruits", "flowers", "herbs", "spices"]

PRODUCT_COLUMNS = "id, name, brand, price, quantity_unit, category, stock_quantity, description"

STOPWORDS = {
    "a", "an", "the", "for", "of", "to", "and", "or", "in", "on", "with", "my",
    "me", "you", "your", "do", "does", "have", "has", "any", "some", "show",
    "find", "suggest", "get", "need", "want", "looking", "products", "product",
    "item", "items", "please", "can", "i", "is", "are", "there", "what", "which",
    "buy", "sell", "available", "price", "stock",
}


def _run(sql, params=()):
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute(sql, params)
            rows = cur.fetchall()
    finally:
        conn.close()
    for row in rows:
        if "price" in row:
            row["price"] = float(row["price"])
    return rows


def keywords(text):
    """Lowercase words, minus filler words, with a simple plural trim."""
    result = []
    for word in re.findall(r"[a-z0-9]+", text.lower()):
        if word in STOPWORDS:
            continue
        if len(word) > 3 and word.endswith("s") and not word.endswith("ss"):
            word = word[:-1]
        result.append(word)
    return result


def list_by_category(category, limit=20):
    return _run(
        f"SELECT {PRODUCT_COLUMNS} FROM products WHERE category = %s ORDER BY name LIMIT %s",
        (category, limit),
    )


def list_by_categories(categories, limit=30):
    placeholders = ", ".join(["%s"] * len(categories))
    return _run(
        f"SELECT {PRODUCT_COLUMNS} FROM products WHERE category IN ({placeholders}) "
        f"ORDER BY category, name LIMIT %s",
        (*categories, limit),
    )


def _search(words, joiner, limit):
    one = "(name LIKE %s OR brand LIKE %s OR description LIKE %s OR category LIKE %s)"
    where = f" {joiner} ".join([one] * len(words))
    params = []
    for w in words:
        params.extend([f"%{w}%"] * 4)
    params.append(limit)
    return _run(
        f"SELECT {PRODUCT_COLUMNS} FROM products WHERE {where} ORDER BY name LIMIT %s",
        tuple(params),
    )


def search_products(text, limit=10):
    words = keywords(text)
    if not words:
        return []
    rows = _search(words, "AND", limit)   # every word must match
    if not rows and len(words) > 1:
        rows = _search(words, "OR", limit)  # otherwise, any word
    return rows


def get_product_by_name(name):
    words = keywords(name)
    if not words:
        return []
    return _search(words, "AND", 5)
