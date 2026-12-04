# =============================================================================
# Neumo-LAV Radiology AI Microservice — Docker image
# =============================================================================
# Build:
#   docker build -t neumo-radiology:latest .
#
# Run (binds only to 127.0.0.1 on the host):
#   docker run --rm --network=host \
#     -e RADIOLOGY_SERVICE_SECRET=changeme \
#     -v /opt/neumo-lav/ml-service/models:/app/models:ro \
#     neumo-radiology:latest
#
# Note: --network=host is required so that Laravel (on the same machine) can
# reach 127.0.0.1:8500.  Alternatively, map the port and adjust
# RADIOLOGY_AI_SERVICE_URL in Laravel's .env to the container's IP.
# =============================================================================

FROM python:3.12-slim AS base

# Install OS-level dependencies for onnxruntime and Pillow
RUN apt-get update \
    && apt-get install -y --no-install-recommends \
        libgomp1 \
        libjpeg62-turbo \
        zlib1g \
    && rm -rf /var/lib/apt/lists/*

WORKDIR /app

# ---------------------------------------------------------------------------
# Dependency layer (cached unless requirements.txt changes)
# ---------------------------------------------------------------------------
COPY requirements.txt .
RUN pip install --no-cache-dir -r requirements.txt

# ---------------------------------------------------------------------------
# Application layer
# ---------------------------------------------------------------------------
COPY app/ ./app/

# models/ directory is mounted at runtime — only copy the registry template
# so the image has a valid skeleton without baking in model weights.
COPY models/registry.json ./models/registry.json

# ---------------------------------------------------------------------------
# Security hardening
# ---------------------------------------------------------------------------
RUN groupadd -r neumoai && useradd -r -g neumoai -s /sbin/nologin neumoai
RUN chown -R neumoai:neumoai /app
USER neumoai

# ---------------------------------------------------------------------------
# Health check (matches the /health endpoint)
# ---------------------------------------------------------------------------
HEALTHCHECK --interval=30s --timeout=5s --start-period=10s --retries=3 \
    CMD python -c "import urllib.request; urllib.request.urlopen('http://127.0.0.1:8500/health')" || exit 1

EXPOSE 8500

# Entrypoint validates settings (loopback host, strong secret) before starting uvicorn.
# Run read-only with an in-memory /tmp:
#   docker run --rm --network=host --read-only --tmpfs /tmp:rw,noexec,size=64m \
#     --env-file /etc/neumo-lav/radiology.env \
#     -v /opt/neumo-lav/ml-service/models:/app/models:ro neumo-radiology:latest
ENV PYTHONDONTWRITEBYTECODE=1 PYTHONUNBUFFERED=1
CMD ["python", "-m", "app"]
