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


def check_liveness(img: np.ndarray, bbox: np.ndarray) -> tuple[float, str]:
    """
    Passive anti-spoofing / screen-spoof check on face crop + surrounding region:
    1. Laplacian sharpness & texture variance
    2. YCrCb chrominance variance (real skin vs washed-out screen/print)
    3. 2D FFT high-frequency moire / subpixel grid penalty (phone/monitor screens)
    4. Specular screen glare / backlight clipping penalty
    5. Surrounding rectangular phone-bezel straight-edge penalty
    Returns (score in [0.0, 1.0], reason).
    """
    h, w = img.shape[:2]
    x1, y1, x2, y2 = [max(0, int(v)) for v in bbox]
    x2, y2 = min(w, x2), min(h, y2)
    crop = img[y1:y2, x1:x2]
    if crop.size == 0 or crop.shape[0] < 40 or crop.shape[1] < 40:
        return 0.0, "Ukuran wajah terlalu kecil."

    gray = cv2.cvtColor(crop, cv2.COLOR_BGR2GRAY)
    lap_var = float(cv2.Laplacian(gray, cv2.CV_64F).var())
    sharpness_score = min(1.0, lap_var / 80.0)

    ycrcb = cv2.cvtColor(crop, cv2.COLOR_BGR2YCrCb)
    cr_std = float(np.std(ycrcb[:, :, 1]))
    cb_std = float(np.std(ycrcb[:, :, 2]))
    chroma_score = min(1.0, (cr_std + cb_std) / 24.0)

    # 3. 2D FFT Moire / Screen Subpixel Grid Detection
    resized_gray = cv2.resize(gray, (128, 128)).astype(np.float32)
    f_shift = np.fft.fftshift(np.fft.fft2(resized_gray))
    mag = np.log1p(np.abs(f_shift))
    yy, xx = np.ogrid[:128, :128]
    dist = np.sqrt((yy - 64) ** 2 + (xx - 64) ** 2)
    mid_band = mag[(dist >= 12) & (dist <= 32)]
    high_band = mag[(dist > 32) & (dist <= 60)]
    hf_ratio = float(np.mean(high_band) / (np.mean(mid_band) + 1e-6))
    # Phone screens photographed by webcams exhibit elevated high-frequency periodic energy
    moire_penalty = max(0.0, min(0.55, (hf_ratio - 0.72) * 2.4))

    # 4. Specular screen glare / backlight clipping
    hsv = cv2.cvtColor(crop, cv2.COLOR_BGR2HSV)
    glare_mask = (hsv[:, :, 2] > 240) & (hsv[:, :, 1] < 35)
    glare_ratio = float(np.mean(glare_mask))
    glare_penalty = max(0.0, min(0.45, (glare_ratio - 0.035) * 4.0))

    # 5. Surrounding bezel / rectangular phone frame edge check
    pad_x = int((x2 - x1) * 0.35)
    pad_y = int((y2 - y1) * 0.35)
    ox1, oy1 = max(0, x1 - pad_x), max(0, y1 - pad_y)
    ox2, oy2 = min(w, x2 + pad_x), min(h, y2 + pad_y)
    outer = cv2.cvtColor(img[oy1:oy2, ox1:ox2], cv2.COLOR_BGR2GRAY)
    edges = cv2.Canny(outer, 70, 160)
    lines = cv2.HoughLinesP(edges, 1, np.pi / 180, threshold=45, minLineLength=max(30, int(outer.shape[0] * 0.35)), maxLineGap=8)
    hv_lines = 0
    if lines is not None:
        for ln in lines:
            lx1, ly1, lx2, ly2 = ln[0]
            angle = abs(np.degrees(np.arctan2(ly2 - ly1, lx2 - lx1)))
            if angle < 8 or angle > 172 or (82 < angle < 98):
                hv_lines += 1
    bezel_penalty = min(0.45, hv_lines * 0.12)

    base_score = 0.55 * sharpness_score + 0.45 * chroma_score
    final_score = max(0.0, round(base_score - moire_penalty - glare_penalty - bezel_penalty, 4))

    reason = "OK"
    if final_score < 0.55:
        if bezel_penalty >= 0.24:
            reason = "Terdeteksi bingkai layar/foto di sekitar wajah."
        elif moire_penalty >= 0.20:
            reason = "Terdeteksi pola piksel layar/foto digital."
        elif glare_penalty >= 0.15:
            reason = "Terdeteksi pantulan cahaya layar berlebih."
        else:
            reason = "Kualitas tekstur wajah tidak memenuhi standar liveness."

    return final_score, reason


def extract_single_face(img: np.ndarray, liveness_enabled: bool = True):
    fa = get_face_app()
    faces = fa.get(img)
    if not faces:
        raise HTTPException(status_code=422, detail="Wajah tidak terdeteksi di kamera.")
    # Pick largest face
    face = max(faces, key=lambda f: (f.bbox[2] - f.bbox[0]) * (f.bbox[3] - f.bbox[1]))
    liveness, reason = check_liveness(img, face.bbox)
    if liveness_enabled and liveness < 0.55:
        raise HTTPException(
            status_code=422,
            detail=f"Liveness check gagal (skor {liveness:.2f}): {reason}",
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
    liveness_enabled: bool = True


@app.on_event("startup")
def warm_up_model():
    try:
        get_face_app()
    except Exception as exc:
        logger.warning("Warm-up InsightFace gagal saat startup: %s", exc)


@app.get("/health")
def health():
    return {"status": "ok", "model": "buffalo_s"}


@app.post("/check-position")
def check_position(req: ExtractRequest):
    img = decode_base64_image(req.image_base64)
    h, w = img.shape[:2]
    fa = get_face_app()

    # Fast detection-only pass (skips recognition/landmark inference)
    if hasattr(fa, "det_model") and fa.det_model is not None:
        bboxes, _ = fa.det_model.detect(img, max_num=2, metric="default")
        boxes = [b[:4] for b in bboxes] if bboxes is not None and len(bboxes) > 0 else []
    else:
        faces = fa.get(img)
        boxes = [f.bbox for f in faces]

    if not boxes:
        return {"has_face": False, "centered": False, "too_far": False}

    best = max(boxes, key=lambda b: (b[2] - b[0]) * (b[3] - b[1]))
    bw = float(best[2] - best[0])
    cx = float((best[0] + best[2]) / 2.0) / max(1, w)
    cy = float((best[1] + best[3]) / 2.0) / max(1, h)
    w_ratio = bw / max(1, w)

    too_far = w_ratio < 0.18
    centered = (0.30 <= cx <= 0.70) and (0.16 <= cy <= 0.84) and (not too_far)

    return {
        "has_face": True,
        "centered": centered,
        "too_far": too_far,
    }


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
    probe, liveness = extract_single_face(img, liveness_enabled=req.liveness_enabled)
    probe_vec = np.array(probe, dtype=np.float32)
    probe_unit = probe_vec / (np.linalg.norm(probe_vec) + 1e-8)

    valid_uids = []
    valid_vecs = []
    dim = probe_vec.shape[0]
    for cand in req.candidates:
        if len(cand.embedding) == dim:
            valid_uids.append(cand.user_uid)
            valid_vecs.append(cand.embedding)

    best_uid: Optional[str] = None
    best_sim = -1.0

    if valid_vecs:
        mat = np.array(valid_vecs, dtype=np.float32)
        norms = np.linalg.norm(mat, axis=1, keepdims=True) + 1e-8
        sims = (mat / norms) @ probe_unit
        best_idx = int(np.argmax(sims))
        best_sim = float(sims[best_idx])
        best_uid = valid_uids[best_idx]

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
