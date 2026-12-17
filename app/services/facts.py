# Facts verified from the AgroMart website code. Do not add anything unverified.

SHIPPING_REPLY = (
    "Shipping is shown as Free on AgroMart's cart and checkout pages. "
    "The Seeds page describes delivery as fast and secure, but the website doesn't "
    "list delivery times or delivery areas, so I can't promise a date."
)

PAYMENT_REPLY = (
    "AgroMart's checkout doesn't currently show any payment options. "
    "You place an order by entering your shipping address and phone number "
    "on the checkout page (checkout.php). I don't have any other payment details."
)

TRACKING_REPLY = (
    "Order tracking is coming soon. For now, the Orders page (orders.php) "
    "shows the current status of each of your orders."
)

OFF_TOPIC_REPLY = (
    "Sorry, I can only help with AgroMart: finding products, prices and stock, "
    "delivery and payment information, your cart and orders, and finding your way "
    "around the website. Is there something like that I can help with?"
)

GREETING_REPLY = (
    "Hello! I'm the AgroMart shopping assistant. I can help you find products, "
    "check prices and stock, and answer questions about delivery, your cart and your orders. "
    "What are you looking for?"
)

LOGIN_REQUIRED_REPLY = "Please log in first so I can show your own details (agrologin.php)."

PAGES = [
    ({"cart", "basket"}, "Your cart", "cart.php"),
    ({"order", "orders"}, "Your orders", "orders.php"),
    ({"profile"}, "Your profile", "profile.php"),
    ({"login"}, "Login", "agrologin.php"),
    ({"register", "signup"}, "Register", "register.php"),
    ({"checkout"}, "Checkout", "checkout.php"),
    ({"logout"}, "Logout", "logout.php"),
    ({"home", "homepage"}, "Home page", "index.php"),
]

MAIN_PAGES = (
    "Home (index.php), Seeds (seeds.php), All products (products.php?category=all), "
    "Cart (cart.php), Orders (orders.php), Profile (profile.php)"
)

HOW_TO_ORDER_REPLY = (
    "To place an order on AgroMart:\n"
    "1. Log in (agrologin.php), or create an account (register.php).\n"
    "2. Browse products (products.php?category=all or seeds.php) and add the ones you want to your cart.\n"
    "3. Open your cart (cart.php) and go to checkout (checkout.php).\n"
    "4. Enter your phone number and shipping address, then click Place Order.\n"
    "Shipping is shown as Free. The checkout doesn't show any payment options."
)

PAGES.append(({"products", "product", "shop", "catalog", "catalogue"},
              "All products", "products.php?category=all"))
