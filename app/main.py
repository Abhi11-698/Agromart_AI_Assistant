from fastapi import FastAPI

from app.routes import chat

# Docs pages are disabled: only /health and the secured /chat are exposed.
app = FastAPI(
    title="AgroMart AI Chatbot",
    docs_url=None,
    redoc_url=None,
    openapi_url=None,
)
app.include_router(chat.router)


@app.get("/health")
def health():
    return {"status": "ok", "service": "agromart-ai-chatbot"}
