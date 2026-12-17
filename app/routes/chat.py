import hmac
from typing import Optional

from fastapi import APIRouter, Header, HTTPException
from pydantic import BaseModel, Field

from app import config
from app.services import facts, intent_service, reply_service

router = APIRouter()


class ChatRequest(BaseModel):
    message: str = Field(..., min_length=1, max_length=500)
    user_id: Optional[int] = None


def verify_bridge_secret(secret):
    expected = config.BRIDGE_SECRET
    # Fail closed: refuse everything if no real secret is configured
    if not expected or expected == "change-me-later" or not secret:
        raise HTTPException(status_code=401, detail="Unauthorized")
    if not hmac.compare_digest(secret.encode(), expected.encode()):
        raise HTTPException(status_code=401, detail="Unauthorized")


@router.post("/chat")
def chat(req: ChatRequest, x_bridge_secret: Optional[str] = Header(None)):
    verify_bridge_secret(x_bridge_secret)
    try:
        result = intent_service.classify(req.message)
        reply = reply_service.build_reply(
            result["intent"], req.message, result["search_text"], req.user_id
        )
    except Exception as exc:
        print("chat error:", type(exc).__name__)
        return {"reply": "Sorry, something went wrong on my side. Please try again.",
                "intent": "error"}
    return {"reply": reply, "intent": result["intent"]}
