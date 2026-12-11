# danfify

Stateless, offline Brazilian fiscal XML → PDF converter packaged as a **single FrankenPHP Docker image** that works as both an **HTTP service** and a **CLI tool**.

Powered by [`nfephp-org/sped-da`](https://github.com/nfephp-org/sped-da).

## Supported Documents

| Type | Endpoint | XML Format |
| :--- | :--- | :--- |
| **Auto-detect** | `POST /pdf` | Any supported format below |
| **DANFSe** | `POST /danfse` | NFS-e Padrão Nacional (`http://www.sped.fazenda.gov.br/nfse`) |
| **DANFE** | `POST /danfe` | NF-e modelo 55 (`nfeProc` / `NFe`) |
| **DANFCe** | `POST /danfce` | NFC-e modelo 65 (`nfeProc` / `NFe`) |
| **DACTE** | `POST /dacte` | CT-e / CT-e OS (`cteProc` / `CTe`) |
| **DAMDFE** | `POST /damdfe` | MDF-e (`mdfeProc` / `MDFe`) |

> **Note:** Legacy municipal NFS-e layouts (ABRASF / prefeitura-specific XMLs) are intentionally rejected with HTTP `422 Unprocessable Entity` (or CLI exit code `3`) so automated callers can cleanly distinguish unsupported legacy files from transient errors.

---

## Quick Start

### 1. Pull or Build the Image

```bash
# Pull latest stable release from Docker Hub or GHCR
docker pull gficher/danfify:latest
# or: docker pull ghcr.io/gficher/danfify:latest

# Or pull the bleeding-edge build from main
docker pull gficher/danfify:edge

# Or build locally
docker build -t danfify .
```

> **Image tags:** `:latest`, `:1`, `:1.0`, `:1.0.0` track stable `v*` releases. `:edge` tracks `main` (dev).

### 2. Run as an HTTP Service

```bash
docker run -d --name danfify -p 8080:80 ghcr.io/gficher/danfify:latest
```

Or with Docker Compose:

```bash
docker compose up -d
```

#### Convert via `curl`

```bash
# Auto-detect document type (raw XML body)
curl -fsS -X POST http://localhost:8080/pdf \
  -H "Content-Type: application/xml" \
  --data-binary @nota.xml \
  -o nota.pdf

# Enforce DANFSe specifically (or upload via multipart form)
curl -fsS -X POST http://localhost:8080/danfse \
  -F "xml=@nfse.xml" \
  -o nfse.pdf

# Health check
curl -fsS http://localhost:8080/health
```

#### Convert via PowerShell

```powershell
Invoke-WebRequest -Uri 'http://localhost:8080/danfse' `
  -Method Post `
  -InFile '.\nota.xml' `
  -ContentType 'application/xml' `
  -OutFile '.\nota.pdf'
```

### 3. Run as a One-Off CLI Tool (No Server Needed)

```bash
# STDIN -> STDOUT (no volume mount needed)
docker run --rm -i danfify convert < nota.xml > nota.pdf

# Enforce a specific document type
docker run --rm -i danfify convert --type=danfse < nota.xml > nota.pdf

# Convert a file via volume mount (writes nota.pdf next to nota.xml atomically)
docker run --rm -v "${PWD}:/work" danfify convert /work/nota.xml

# Detect XML type only
docker run --rm -i danfify detect < nota.xml
```

---

## HTTP Status Codes

| Status | Meaning |
| :--- | :--- |
| `200` | PDF generated (`Content-Type: application/pdf`, header `X-Danfify-Document-Type`) |
| `400` | Empty body or malformed XML (`error: "invalid_xml"`) |
| `404` | Unknown endpoint |
| `405` | Wrong HTTP method |
| `413` | Payload exceeds `DANFIFY_MAX_BODY_BYTES` (default `10485760` = 10 MiB) |
| `422` | Valid XML, but unsupported format or type mismatch (`error: "unsupported_xml"`) |
| `500` | Unexpected rendering failure (`error: "render_failed"`) |

## CLI Exit Codes

| Code | Meaning |
| :--- | :--- |
| `0` | Success |
| `1` | Usage / invalid CLI flag |
| `2` | Invalid or empty XML |
| `3` | Unsupported XML format or `--type` mismatch |
| `4` | PDF rendering error |
| `5` | File I/O error |

---

## Running Tests

No local PHP installation required — run the PHPUnit suite directly via the `test` build stage:

```bash
docker build --target test -t danfify:test .
docker run --rm danfify:test
```

---

## Author & Support

Created and maintained by **Gustavo Ficher** ([@gficher](https://github.com/gficher)) — [hello@gficher.com](mailto:hello@gficher.com).

Found a bug, need help, or want to request a feature? Open an issue at [github.com/gficher/danfify/issues](https://github.com/gficher/danfify/issues).

## License & Credits

`danfify` is licensed under the **[PolyForm Noncommercial License 1.0.0](LICENSE)** (`PolyForm-Noncommercial-1.0.0`).

* **Personal & Non-Commercial Use:** Free to use, modify, and share for non-commercial purposes, provided you preserve the license and the following required notice:
  ```text
  Required Notice: Copyright 2026 Gustavo Ficher (https://github.com/gficher/danfify)
  ```
* **Commercial Use:** Commercial use requires a separate commercial license from the author. Contact **Gustavo Ficher** at [hello@gficher.com](mailto:hello@gficher.com).
* **Third-Party Components:** PDF rendering is powered by [`nfephp-org/sped-da`](https://github.com/nfephp-org/sped-da) (licensed under **LGPL-3.0**, see [NOTICE](NOTICE)).
