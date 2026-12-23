"""Serviço de fala do English Trainer.

- POST /transcribe  (multipart: audio webm/wav) -> {text, segments, duration}
- POST /tts         ({text}) -> WAV (cache por sha1 do texto)
- GET  /health

Modelo Whisper carregado uma vez no startup; voz Piper carregada no startup.
"""

import hashlib
import os
import tempfile
import wave
from contextlib import asynccontextmanager
from pathlib import Path

import av
import numpy as np
from fastapi import FastAPI, File, Form, HTTPException, UploadFile
from fastapi.middleware.cors import CORSMiddleware
from fastapi.responses import Response
from pydantic import BaseModel

try:  # piper-tts >= 1.3 renomeou o pacote
    from piper_tts import PiperVoice
except ImportError:  # pragma: no cover - versões antigas
    from piper import PiperVoice

from faster_whisper import WhisperModel

BASE = Path(__file__).resolve().parent
VOICE_NAME = os.environ.get("PIPER_VOICE", "en_US-mike-medium")
VOICE_PATH = BASE / "voices" / f"{VOICE_NAME}.onnx"
CACHE_DIR = BASE / "cache"
WHISPER_MODEL = os.environ.get("WHISPER_MODEL", "base")

# Termos que o Whisper costuma errar em inglês técnico (nomes próprios etc.)
INITIAL_PROMPT = (
    "Tech interview vocabulary: PHP, Laravel, Protheus, TOTVS, Java, Python, "
    "Streamlit, PostgreSQL, Kafka, React, TypeScript, C#, MongoDB, "
    "Elasticsearch, AWS, Linux, webhook, queue."
)

model: WhisperModel | None = None
voice: PiperVoice | None = None


def decode_audio(path: str, sample_rate: int = 16000) -> np.ndarray:
    """Decodifica qualquer formato suportado pelo PyAV (webm/opus, wav, ...)
    para mono float32 16 kHz, formato esperado pelo Whisper."""
    with av.open(path) as container:
        stream = next(s for s in container.streams if s.type == "audio")
        resampler = av.AudioResampler(format="flt", layout="mono", rate=sample_rate)
        chunks = []
        for frame in container.decode(stream):
            chunks.extend(f.to_ndarray() for f in resampler.resample(frame))
        chunks.extend(f.to_ndarray() for f in resampler.resample(None))
    return np.concatenate(chunks, axis=1).flatten().astype(np.float32)


@asynccontextmanager
async def lifespan(app: FastAPI):
    global model, voice
    CACHE_DIR.mkdir(parents=True, exist_ok=True)
    model = WhisperModel(WHISPER_MODEL, device="cpu", compute_type="int8")
    voice = PiperVoice.load(str(VOICE_PATH))
    yield


app = FastAPI(title="English Trainer Speech Service", lifespan=lifespan)

app.add_middleware(
    CORSMiddleware,
    allow_origins=["http://localhost:4200", "http://127.0.0.1:4200"],
    allow_methods=["*"],
    allow_headers=["*"],
)


@app.get("/health")
def health():
    return {"status": "ok", "whisper": WHISPER_MODEL, "voice": VOICE_PATH.name}


@app.post("/transcribe")
async def transcribe(audio: UploadFile = File(...), hint: str | None = Form(None)):
    if model is None:
        raise HTTPException(503, "Modelo ainda carregando")

    suffix = Path(audio.filename or "audio.webm").suffix or ".webm"
    with tempfile.NamedTemporaryFile(suffix=suffix, delete=False) as tmp:
        tmp.write(await audio.read())
        tmp_path = tmp.name

    try:
        segments, info = model.transcribe(
            decode_audio(tmp_path),
            language="en",
            initial_prompt=INITIAL_PROMPT,
            # texto esperado (ex.: a frase-alvo): enviesa a transcrição para
            # nomes próprios e termos que o Whisper em inglês costuma errar
            hotwords=hint.strip()[:1000] if hint and hint.strip() else None,
            vad_filter=True,
            beam_size=5,
        )
        segments = list(segments)
    finally:
        os.unlink(tmp_path)

    return {
        "text": " ".join(s.text.strip() for s in segments).strip(),
        "segments": [
            {
                "start": round(s.start, 2),
                "end": round(s.end, 2),
                "text": s.text.strip(),
                "avg_logprob": round(s.avg_logprob, 3),
            }
            for s in segments
        ],
        "duration": round(info.duration, 2),
        "language": info.language,
        "language_probability": round(info.language_probability, 3),
    }


class TTSRequest(BaseModel):
    text: str


@app.post("/tts")
def tts(req: TTSRequest):
    if voice is None:
        raise HTTPException(503, "Voz ainda carregando")
    text = req.text.strip()
    if not text:
        raise HTTPException(400, "Texto vazio")

    key = hashlib.sha1(f"{VOICE_NAME}:{text}".encode("utf-8")).hexdigest()
    wav_path = CACHE_DIR / f"{key}.wav"
    if not wav_path.exists():
        with wave.open(str(wav_path), "wb") as wav_file:
            voice.synthesize_wav(text, wav_file)
    return Response(content=wav_path.read_bytes(), media_type="audio/wav")
