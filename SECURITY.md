# Security Policy

## Supported Versions

Security fixes are provided for the latest stable release of `kozmonos/vertex-ai` and `kozmonos/laravel-vertex-ai`.

## Reporting a Vulnerability

Please report security issues privately to the maintainers through your preferred secure channel (GitHub private security advisory or maintainer contact). Do not open public issues for exploitable vulnerabilities.

## Hardening Checklist

### Outbound reference image downloads (SSRF)

`HttpReferenceImageLoader` denies HTTP/HTTPS downloads unless `vertex-ai.outbound.allowed_hosts` is configured with an explicit host allowlist.

- Never pass user-controlled URLs to reference image loaders without an allowlist.
- In Laravel, set `AI_OUTBOUND_ALLOWED_HOSTS` to the storage/CDN hosts you trust.

### Forced access tokens

`VERTEX_FORCED_ACCESS_TOKEN` bypasses Google service-account authentication. The Laravel bridge only honors this value in `local` and `testing` environments.

Never set this variable in staging or production.

### Credentials

- Store service-account JSON outside the web root.
- Restrict file permissions on credential files.
- Rotate credentials if a path or token is exposed.

### Gemini batch image safety filters

Gemini image batch requests keep Vertex safety filters enabled by default. Pass `disableSafetyFilters: true` to `VertexBatchRequestBuilder::geminiImage()` only when you accept the content-policy trade-off.

### SSML input

`GoogleCloudTtsProvider` escapes SSML when an instruction is provided. Treat all TTS text and instructions as untrusted unless they come from your own trusted pipeline.

## Dependency Audits

Run `composer audit` in each package directory as part of your release process.
