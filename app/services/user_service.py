import html

from app.database import get_connection


def _run(sql, params=()):
    conn = get_connection()
    try:
        with conn.cursor() as cur:
            cur.execute(sql, params)
            rows = cur.fetchall()
    finally:
        conn.close()
    for row in rows:
        for key in ("price", "total_amount"):
            if key in row and row[key] is not None:
                row[key] = float(row[key])
    return rows


def get_cart(user_id):
    return _run(
        "SELECT p.name, p.brand, p.quantity_unit, p.price, c.quantity "
        "FROM cart c JOIN products p ON p.id = c.product_id "
        "WHERE c.user_id = %s ORDER BY c.added_at",
        (user_id,),
    )


def get_orders(user_id, limit=5):
    orders = _run(
        "SELECT id, total_amount, status, order_date FROM orders "
        "WHERE user_id = %s ORDER BY order_date DESC LIMIT %s",
        (user_id, limit),
    )
    if not orders:
        return []
    ids = [o["id"] for o in orders]
    placeholders = ", ".join(["%s"] * len(ids))
    items = _run(
        "SELECT oi.order_id, p.name, oi.quantity, oi.price "
        "FROM order_items oi "
        "JOIN orders o ON o.id = oi.order_id "
        "JOIN products p ON p.id = oi.product_id "
        f"WHERE o.user_id = %s AND oi.order_id IN ({placeholders})",
        (user_id, *ids),
    )
    for order in orders:
        order["items"] = [i for i in items if i["order_id"] == order["id"]]
    return orders


def get_profile(user_id):
    rows = _run("SELECT username, phone, address FROM users WHERE id = %s", (user_id,))
    if not rows:
        return None
    row = rows[0]
    # The website stores text HTML-escaped, so decode it for plain-text display
    row["address"] = html.unescape(row["address"]) if row["address"] else None
    return row
