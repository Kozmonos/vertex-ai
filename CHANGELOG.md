# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.3.0] - 2026-07-24

### Changed

- **Breaking:** `VertexVideoProvider` now requires a `ReferenceImageLoader` (same DX as image generation).
- Non-`gs://` `source_image_url` values are loaded and sent as `bytesBase64Encoded` + `mimeType` instead of being treated as `gcsUri`.
- `gs://` source images require a resolvable mime type (path extension or `source_image_mime_type`).

### Added

- Explicit `source_image_base64` option for image-to-video.
- PHPDoc / README coverage for Veo source-image options.
- Unit coverage for HTTP vs `gs://` source image payloads.

## [1.2.1] - 2026-07-21

### Added

- CHANGELOG and Packagist install documentation.

## [1.2.0] - 2026-07-21

### Added

- `AiCostCalculator` and `config/ai_pricing.php` for usage cost estimation.
- Enum `label()` helpers across AI capability enums.
- `AiProviderException` for provider-level errors.

### Fixed

- PSR-4 autoload for `AiUsageFrame` (split from `AiUsageContext.php`).

## [1.1.0] - 2026-07-21

### Added

- Usage recording contracts (`UsageRecorder`, `AiUsageFrame`, `AiUsageContext`).
- Batch pricing and dispatch mode enums.

## [1.0.1] - 2026-07-21

### Fixed

- Initial stability fixes after v1.0.0 release.

## [1.0.0] - 2026-07-21

### Added

- Framework-agnostic Vertex AI client: text, image, video, TTS, STT, and batch prediction.

[1.3.0]: https://github.com/Kozmonos/vertex-ai/compare/v1.2.1...v1.3.0
[1.2.1]: https://github.com/Kozmonos/vertex-ai/compare/v1.2.0...v1.2.1
[1.2.0]: https://github.com/Kozmonos/vertex-ai/compare/v1.1.0...v1.2.0
[1.1.0]: https://github.com/Kozmonos/vertex-ai/compare/v1.0.1...v1.1.0
[1.0.1]: https://github.com/Kozmonos/vertex-ai/compare/v1.0.0...v1.0.1
[1.0.0]: https://github.com/Kozmonos/vertex-ai/releases/tag/v1.0.0
