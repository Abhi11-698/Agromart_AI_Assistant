from app.services import facts, product_service, user_service
from app.services.product_service import CATEGORIES, SEED_CATEGORIES


def money(value):
    value = float(value)
    return f"₹{value:,.0f}" if value == int(value) else f"₹{value:,.2f}"


def _category_link(rows):
    cats = {r["category"] for r in rows}
    if len(cats) == 1:
        return f"products.php?category={cats.pop()}"
    return "products.php?category=all"


def _product_line(p):
    return f"• {p['name']} ({p['brand']}, {p['quantity_unit']}) – {money(p['price'])}"


def _find_products(search_text):
    rows = product_service.get_product_by_name(search_text)
    if not rows:
        rows = product_service.search_products(search_text, limit=5)
    return rows


def _not_found():
    return ("I couldn't find that on AgroMart. Our product categories are: "
            + ", ".join(CATEGORIES) + ". You can browse everything at products.php?category=all.")


def reply_product_search(search_text, order=None):
    if "seed" in search_text.split():
        return ("AgroMart's Seeds section covers: " + ", ".join(SEED_CATEGORIES)
                + ". See it at seeds.php, or tell me which type you'd like.")
    if not search_text:
        return ("AgroMart sells products in these categories: " + ", ".join(CATEGORIES)
                + ". Seeds (seeds.php) group grains, millets, vegetables, fruits, flowers, herbs and spices. "
                "Browse everything at products.php?category=all, or tell me what you're looking for.")
    rows = product_service.search_products(search_text, limit=30)
    if not rows:
        return _not_found()
    if order:
        rows = sorted(rows, key=lambda r: r["price"], reverse=(order == "desc"))
    shown = rows[:8]
    text = f"I found {len(rows)} matching product(s):\n" + "\n".join(_product_line(p) for p in shown)
    if order:
        text = text.replace("matching product(s):", "matching product(s), " + ("most expensive" if order == "desc" else "cheapest") + " first:", 1)
    if len(rows) > len(shown):
        text += f"\n…and {len(rows) - len(shown)} more."
    text += f"\nSee them on the website: {_category_link(rows)}"
    return text


def reply_product_info(search_text):
    if not search_text:
        return "Which product would you like to know about? Tell me its name."
    rows = _find_products(search_text)
    if not rows:
        return _not_found()
    parts = []
    for p in rows[:3]:
        desc = p["description"] if p["description"] else "No description is listed for this product on AgroMart."
        parts.append(
            f"{p['name']} by {p['brand']}\n"
            f"• Pack size: {p['quantity_unit']}\n"
            f"• Price: {money(p['price'])}\n"
            f"• Category: {p['category']}\n"
            f"• About: {desc}"
        )
    text = "\n\n".join(parts)
    text += f"\n\nSee it on the website: {_category_link(rows[:3])}"
    return text


def reply_stock(search_text):
    if not search_text:
        return "Which product would you like me to check? Tell me its name."
    rows = _find_products(search_text)
    if not rows:
        return _not_found()
    lines = []
    for p in rows[:5]:
        qty = p["stock_quantity"]
        if qty is None:
            status = "stock isn't listed"
        elif qty <= 0:
            status = "listed as out of stock"
        else:
            status = f"listed stock: {qty} units"
        lines.append(f"• {p['name']} ({p['brand']}, {p['quantity_unit']}): {status}")
    return ("\n".join(lines)
            + "\nThese are the stock numbers AgroMart lists; I can't guarantee live availability.")


def reply_navigation(message):
    text = (message.lower().replace("log in", "login").replace("sign in", "login")
            .replace("sign up", "signup").replace("log out", "logout"))
    import re
    words = set(re.findall(r"[a-z0-9]+", text))
    for keys, label, url in facts.PAGES:
        if words & keys:
            return f"{label}: {url}"
    return "Main pages on AgroMart: " + facts.MAIN_PAGES


def reply_cart(user_id):
    if user_id is None:
        return facts.LOGIN_REQUIRED_REPLY
    rows = user_service.get_cart(user_id)
    if not rows:
        return "Your cart is empty. Browse products at products.php?category=all."
    total = sum(r["price"] * r["quantity"] for r in rows)
    lines = [f"• {r['name']} ({r['brand']}, {r['quantity_unit']}) × {r['quantity']} = {money(r['price'] * r['quantity'])}"
             for r in rows]
    return ("Your cart:\n" + "\n".join(lines)
            + f"\nSubtotal: {money(total)} (shipping: Free)\nOpen your cart: cart.php")


def _orders_text(orders):
    blocks = []
    for o in orders:
        date = o["order_date"].strftime("%d %b %Y") if o["order_date"] else ""
        head = f"Order #{o['id']} · {date} · {o['status']} · {money(o['total_amount'])}"
        items = "\n".join(f"   – {i['name']} × {i['quantity']} at {money(i['price'])}" for i in o["items"])
        blocks.append(head + ("\n" + items if items else ""))
    return "\n\n".join(blocks)


def reply_orders(user_id):
    if user_id is None:
        return facts.LOGIN_REQUIRED_REPLY
    orders = user_service.get_orders(user_id)
    if not orders:
        return "You haven't placed any orders yet. Browse products at products.php?category=all."
    text = "Your recent orders:\n\n" + _orders_text(orders)
    if any(o["status"] == "pending" for o in orders):
        text += "\n\nPending orders can be cancelled on the Orders page (orders.php)."
    return text


def reply_track(user_id):
    text = facts.TRACKING_REPLY
    if user_id is None:
        return text + " Log in to see your orders (agrologin.php)."
    orders = user_service.get_orders(user_id, limit=3)
    if not orders:
        return text + " You haven't placed any orders yet."
    return text + "\n\nStatus of your latest orders:\n\n" + _orders_text(orders)


def reply_profile(user_id):
    if user_id is None:
        return facts.LOGIN_REQUIRED_REPLY
    profile = user_service.get_profile(user_id)
    if not profile:
        return "I couldn't find your profile details."
    phone = profile["phone"] or "not saved"
    address = profile["address"] or "not saved"
    return (f"Your saved details:\n• Phone: {phone}\n• Address: {address}\n"
            "You can update them on your profile page: profile.php")


def build_reply(intent, message, search_text, user_id):
    if intent == "greeting":
        return facts.GREETING_REPLY
    if intent == "product_search":
        return reply_product_search(search_text, _price_order(message)) + _season_note(message)
    if intent == "product_info":
        return reply_product_info(search_text)
    if intent == "stock":
        return reply_stock(search_text)
    if intent == "how_to_order":
        return reply_how_to_order(search_text)
    if intent == "no_tools":
        return reply_no_tools()
    if intent == "delivery":
        return facts.SHIPPING_REPLY
    if intent == "payment":
        return facts.PAYMENT_REPLY
    if intent == "navigation":
        return reply_navigation(message)
    if intent == "my_cart":
        return reply_cart(user_id)
    if intent == "my_orders":
        return reply_orders(user_id)
    if intent == "track_order":
        return reply_track(user_id)
    if intent == "my_profile":
        return reply_profile(user_id)
    return facts.OFF_TOPIC_REPLY


def reply_how_to_order(search_text):
    text = facts.HOW_TO_ORDER_REPLY
    if not search_text:
        return text
    rows = _find_products(search_text)
    if not rows:
        return text
    lines = "\n".join(_product_line(p) for p in rows[:3])
    return "Here's what I found on AgroMart:\n" + lines + "\n\n" + text


def _price_order(message):
    import re
    words = set(re.findall(r"[a-z]+", message.lower()))
    if words & {"cheap", "cheapest", "cheaper", "lowest", "affordable", "budget"}:
        return "asc"
    if words & {"expensive", "costliest", "highest", "premium"}:
        return "desc"
    return None


def _season_note(message):
    import re
    words = set(re.findall(r"[a-z]+", message.lower()))
    if words & {"winter", "summer", "monsoon", "rabi", "kharif", "season", "seasonal"}:
        return ("\n\nNote: AgroMart's website doesn't list growing seasons, "
                "so I can't say which products suit a particular season.")
    return ""


def reply_no_tools():
    return ("AgroMart doesn't list any tools right now. "
            "Our product categories are: " + ", ".join(CATEGORIES)
            + ". You can browse everything at products.php?category=all.")
