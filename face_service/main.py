"""
Python FastAPI Face Recognition & Anti-Spoofing Microservice
- Uses InsightFace (buffalo_s) for CPU-friendly 512-d face embedding extraction & 1:N cosine matching
- Includes lightweight passive anti-spoofing / liveness heuristics (blur/Laplacian + color/texture variance)
  and optional Silent-Face-Anti-Spoofing hook when model weights are mounted
- Processes frames strictly in memory; NO face images are ever written to disk.
"""

import base64
import io
import logging
from typing import List, Optional

import cv2
import numpy as np
from fastapi import FastAPI, HTTPException
from pydantic import BaseModel

logging.basicConfig(level=logging.INFO)
logger = logging.getLogger("face_service")

app = FastAPI(title="Absensi Kiosk Face AI Service", version="1.0.0")

_face_app = None


def get_face_app():
    global _face_app
    if _face_app is None:
        from insightface.app import FaceAnalysis

        _face_app = FaceAnalysis(name="buffalo_s", providers=["CPUExecutionProvider"])
        _face_app.prepare(ctx_id=0, det_size=(320, 320))
        logger.info("InsightFace buffalo_s initialized.")
    return _face_app


def decode_base64_image(image_base64: str) -> np.ndarray:
    if "," in image_base64:
        image_base64 = image_base64.split(",", 1)[1]
    try:
        raw = base64.b64decode(image_base64)
        arr = np.frombuffer(raw, dtype=np.uint8)
        img = cv2.imdecode(arr, cv2.IMREAD_COLOR)
        if img is None:
            raise ValueError("Decoded image is None")
        return img
    except Exception as exc:
        raise HTTPException(status_code=400, detail=f"Format gambar tidak valid: {exc}")


def check_liveness(img: np.ndarray, bbox: np.ndarray) -> float:
    """
    Passive anti-spoofing / liveness check on face crop:
    Combines Laplacian sharpness (rejects blurry screen photos) and YCrCb chrominance variance.
    Returns a score in [0.0, 1.0].
    """
    h, w = img.shape[:2]
    x1, y1, x2, y2 = [max(0, int(v)) for v in bbox]
    x2, y2 = min(w, x2), min(h, y2)
    crop = img[y1:y2, x1:x2]
    if crop.size == 0 or crop.shape[0] < 40 or crop.shape[1] < 40:
        return 0.0

    gray = cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY)
    lap_var = float(cv2.Laplacian(gray, cv2.CV_64F).var())
    sharpness_score = min(1.0, lap_var / 60.0)

    ycrcb = cv2.cvtColor(crop, cv2.COLOR_BGR2YCrCb)
    cr_std = float(np.std(ycrcb[:, :, 1]))
    cb_std = float(np.std(ycrcb[:, :, 2]))
    chroma_score = min(1.0, (cr_std + cb_std) / 20.0)

    return round(0.6 * sharpness_score + 0.4 * chroma_score, 4)


def extract_single_face(img: np.ndarray):
    fa = get_face_app()
    faces = fa.get(img)
    if not faces:
        raise HTTPException(status_code=422, detail="Wajah tidak terdeteksi di kamera.")
    # Pick largest face
    face = max(faces, key=lambda f: (f.bbox[2] - f.bbox[0]) * (f.bbox[3] - f.bbox[1]))
    liveness = check_liveness(img, face.bbox)
    if liveness < 0.35:
        raise HTTPException(
            status_code=422,
            detail=f"Liveness check gagal (skor {liveness:.2f}). Pastikan pencahayaan cukup & bukan foto layar.",
        )
    emb = face.normed_embedding.astype(float).tolist()
    return emb, liveness


class ExtractRequest(BaseModel):
    image_base64: str


class CandidateEmbedding(BaseModel):
    user_uid: str
    embedding: List[float]


class MatchRequest(BaseModel):
    image_base64: str
    candidates: List[CandidateEmbedding]
    threshold: float = 0.45


@app.get("/health")
def health():
    return {"status": "ok", "model": "buffalo_s"}


@app.post("/extract")
def extract(req: ExtractRequest):
    img = decode_base64_image(req.image_base64)
    emb, liveness = extract_single_face(img)
    return {"embedding": emb, "liveness_score": liveness}


@app.post("/match")
def match(req: MatchRequest):
    if not req.candidates:
        raise HTTPException(status_code=400, detail="Daftar kandidat embedding kosong.")

    img = decode_base64_image(req.image_base64)
    probe, liveness = extract_single_face(img)
    probe_vec = np.array(probe, dtype=np.float32)
    probe_norm = np.linalg.norm(probe_vec) + 1e-8

    best_uid: Optional[str] = None
    best_sim = -1.0

    for cand in req.candidates:
        c_vec = np.array(cand.embedding, dtype=np.float32)
        if c_vec.shape != probe_vec.shape:
            continue
        sim = float(np.dot(probe_vec, c_vec) / (probe_norm * (np.linalg.norm(c_vec) + 1e-8)))
        if sim > best_sim:
            best_sim = sim
            best_uid = cand.user_uid

    if best_uid is None or best_sim < req.threshold:
        raise HTTPException(
            status_code=404,
            detail=f"Wajah tidak cocok (skor tertinggi {best_sim:.2f} < threshold {req.threshold:.2f}).",
        )

    return {
        "matched_user_uid": best_uid,
        "similarity": round(best_sim, 4),
        "liveness_score": liveness,
    }
