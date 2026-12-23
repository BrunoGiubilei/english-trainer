# Third-party notices

English Trainer is licensed under **GPL-3.0-or-later** (see [LICENSE](LICENSE)).
It depends on and interoperates with third-party software and models that keep
their own licenses. The main ones:

## Runtime

| Component | License |
|---|---|
| Laravel / Illuminate | MIT |
| Angular | MIT |
| faster-whisper | MIT |
| OpenAI Whisper model weights (downloaded at first run) | MIT |
| Piper TTS (`piper-tts`, installed with pip) | GPL-3.0-or-later ([OHF-Voice/piper1-gpl](https://github.com/OHF-Voice/piper1-gpl)) |
| espeak-ng (used by Piper for phonemization) | GPL-3.0 |
| SQLite | Public domain |
| PHP | PHP License 3.01 |
| Node.js | MIT |

## Voice model

The default voice downloaded by `speech/scripts/download-voice.sh` is
`en_US-mike-medium`, from [rhasspy/piper-voices](https://huggingface.co/rhasspy/piper-voices).
The Piper project grants no license of its own over voice models; rights come
from the training data chain. `en_US-mike-medium` descends from
`nl_BE-rdh-medium` (CC0 recordings) and its own dataset is CC0. Each voice ships
a `MODEL_CARD` with the details. Voice files are never committed to this
repository.

## Development

| Component | License |
|---|---|
| PHPUnit | BSD-3-Clause |
| Playwright | Apache-2.0 |
| Laravel Boost | MIT |

## External services

Nothing external is used by default. If you configure an OpenAI-compatible LLM
(for example SubQ or OpenAI), the text you submit for content generation or
feedback is processed by that provider under its own terms. Your API key is
stored encrypted in the local database and is never returned by the API.
