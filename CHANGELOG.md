# Changelog

## [5.40.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.39.1...v5.40.0) (2026-12-28)


### Added

* **integrations:** add bulk validation for native SmartLink references ([3beb35b](https://github.com/LindemannRock/craft-smartlink-manager/commit/3beb35b1d0ef416b362ca44fe7f900e6c7600a55))


### Fixed

* **analytics:** label GraphQL visits in reports and exports ([4f6805b](https://github.com/LindemannRock/craft-smartlink-manager/commit/4f6805bfd281b3c129f2dd120fec796eb4069304))
* **analytics:** preserve interaction history when trashing smart links ([32751b5](https://github.com/LindemannRock/craft-smartlink-manager/commit/32751b57c79156f18b5739be21e69ddd53ca4cce))
* **analytics:** preserve link names and versions in Excel exports ([b70a27d](https://github.com/LindemannRock/craft-smartlink-manager/commit/b70a27d94bc2d19df11969eda68413721f6ae061))
* **cp:** display Norwegian Bokmål for Craft accounts ([4fa4745](https://github.com/LindemannRock/craft-smartlink-manager/commit/4fa4745577b0a139fbfca02b667a21502adffcdf))
* **cp:** keep new SmartLinks disabled on sites the creator cannot edit ([b647bad](https://github.com/LindemannRock/craft-smartlink-manager/commit/b647badc55167439b33b139b55cb497277e649b0))
* **cp:** preserve header action order on narrow screens ([061130b](https://github.com/LindemannRock/craft-smartlink-manager/commit/061130b12d00c037635135be19444f9ed5ed472d))
* **cp:** prevent overlapping footers in SmartLink editor and QR pickers ([23fe753](https://github.com/LindemannRock/craft-smartlink-manager/commit/23fe753b901fc79a19c9ce1567cb78b1cab8421d))
* **cp:** prevent overlapping footers in SmartLink field pickers ([ac908c7](https://github.com/LindemannRock/craft-smartlink-manager/commit/ac908c792a5d637bf4ba2d148c9bd06f8538f619))
* **cp:** submit the rendered site when saving SmartLinks ([1819a49](https://github.com/LindemannRock/craft-smartlink-manager/commit/1819a4961b3acf3d2a75005e0c859347881bf559))
* **deps:** require Base 5.44.0 and Logging Library 5.21.4 ([5dc91f5](https://github.com/LindemannRock/craft-smartlink-manager/commit/5dc91f5ad36e0e87d014dec4842f82990eb4fb12))
* **deps:** require Craft 5.12.7, Base 5.43.0 and Logging Library 5.21.3 ([7a68a3c](https://github.com/LindemannRock/craft-smartlink-manager/commit/7a68a3cf4ea39faa4d8d967563669139e588a436))
* **elements:** coordinate SmartLink status changes and preserve localized destinations ([a63941f](https://github.com/LindemannRock/craft-smartlink-manager/commit/a63941f79a7fa8254354b800a24f3c6d105d7bb5))
* **elements:** include undated SmartLinks in enabled queries ([474d844](https://github.com/LindemannRock/craft-smartlink-manager/commit/474d84465106b32af77b9176593c058e4966a70c))
* **elements:** index localized image changes on SmartLinks ([ef19259](https://github.com/LindemannRock/craft-smartlink-manager/commit/ef1925992000878b536a298c272c4072cd8a5570))
* **elements:** index localized title changes ([a338422](https://github.com/LindemannRock/craft-smartlink-manager/commit/a33842267b61eba6ec718ef5fad7ea9a0b84904a))
* **elements:** invalidate cached authors and images when IDs change ([5449823](https://github.com/LindemannRock/craft-smartlink-manager/commit/54498230646a27f039ac3468e6484ac8c8d957b3))
* **elements:** keep paused SmartLinks disabled on other sites after site expansion ([8cfc724](https://github.com/LindemannRock/craft-smartlink-manager/commit/8cfc72416b890469428e4c8ddb917582e88137f0))
* **elements:** load current interaction counts for cached index rows ([720a4d2](https://github.com/LindemannRock/craft-smartlink-manager/commit/720a4d2e2695f36fb22e2b226ea548abbb2b5c36))
* **elements:** preserve disabled SmartLinks on single-site bulk actions and resaves ([8144afe](https://github.com/LindemannRock/craft-smartlink-manager/commit/8144afefb8c3badab702b4757b538dbe4f5fc340))
* **elements:** preserve SmartLink author and post date across duplicate sites ([c912c8e](https://github.com/LindemannRock/craft-smartlink-manager/commit/c912c8ecee9d0c5a8d650485e2a133e110ea26d7))
* **elements:** respect global and site enablement for SmartLinks ([1dfe4d8](https://github.com/LindemannRock/craft-smartlink-manager/commit/1dfe4d87275d569b2edeb5262659ce2abe01ec4d))
* **elements:** share a unique SmartLink slug when duplicating from any site ([b31cf3a](https://github.com/LindemannRock/craft-smartlink-manager/commit/b31cf3a28989187fec2d55891184fc44daee78ca))
* **elements:** stabilize SmartLink pagination for tied post dates ([c958f13](https://github.com/LindemannRock/craft-smartlink-manager/commit/c958f13a06700cf2a8402917d1795aa6c9748336))
* **elements:** use localized titles in default SmartLink queries ([c2ba861](https://github.com/LindemannRock/craft-smartlink-manager/commit/c2ba8610383f572ef4022c760225f60d5ff91eb2))
* **fields:** invalidate cached SmartLink references after element changes ([f1ab12d](https://github.com/LindemannRock/craft-smartlink-manager/commit/f1ab12deff6b18fb9ffc05a19ee7a864b6494243))
* **fields:** preserve editor-defined SmartLink selection order ([37d2d48](https://github.com/LindemannRock/craft-smartlink-manager/commit/37d2d481dab50eb33926695d8657d6180cef623a))
* **gql:** respect schema site access for queries and field selections ([d5707c2](https://github.com/LindemannRock/craft-smartlink-manager/commit/d5707c2297a4a0ace7ce790c50180b02251f814e))
* **import-export:** count CSV rows once and warn on interrupted saves ([c6c8ef2](https://github.com/LindemannRock/craft-smartlink-manager/commit/c6c8ef296b74f955015754a75507fd172e64337e))
* **import-export:** keep omitted sites disabled during CSV import ([8c36136](https://github.com/LindemannRock/craft-smartlink-manager/commit/8c3613624c889c5607bdfef3363f910e392b54b9))
* **import-export:** preserve disabled SmartLinks in CSV exports ([400e3e2](https://github.com/LindemannRock/craft-smartlink-manager/commit/400e3e2be4b9a97b62a655e5c21869b33123d30e))
* **import-export:** validate CSV site identifiers and prioritize handles ([fd11b76](https://github.com/LindemannRock/craft-smartlink-manager/commit/fd11b763874329ac216fe1cb3d67de78faa12ddf))
* **integrations:** limit SmartLink picker to enabled links on the editing site ([6fd0794](https://github.com/LindemannRock/craft-smartlink-manager/commit/6fd07947321ba64c74241063ceee84e4bce893c7))
* **qr-code:** replace stale artwork when logo assets change ([1424d03](https://github.com/LindemannRock/craft-smartlink-manager/commit/1424d03e6c95c125befcd30be79376aae8bc9031))


### Changed

* **elements:** batch explicitly requested SmartLink images and authors ([856d5b2](https://github.com/LindemannRock/craft-smartlink-manager/commit/856d5b2105574b496e038124fea8ead0f9ee85c4))
* **smartlinks:** avoid redundant validation on ordinary saves ([b4938dc](https://github.com/LindemannRock/craft-smartlink-manager/commit/b4938dc93e5473548cc44d287650e423b1dabfec))
* **smartlinks:** batch localized content loading and streamline link validation ([eb7daff](https://github.com/LindemannRock/craft-smartlink-manager/commit/eb7daffddf7abe0823064dac3fbdce31f6f1c872))

## [5.39.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.39.0...v5.39.1) - 2026-12-11


### Fixed

* **deps:** require Craft 5.12.6, Base 5.41.1, Logging Library 5.21.2 and Redirect 5.43.0 (dev) ([3355317](https://github.com/LindemannRock/craft-smartlink-manager/commit/3355317c9b75243c9d9fba02e504139f91544e73))

## [5.39.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.38.0...v5.39.0) - 2026-11-27


### Fixed

* **deps:** require Base 5.40 and Logging Library 5.21 ([cd99caa](https://github.com/LindemannRock/craft-smartlink-manager/commit/cd99caa3178f8f2e469c54500c9be1c15ec3fb55))

## [5.38.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.37.5...v5.38.0) - 2026-10-12


### Added

* **geo:** use shared default locations ([0810e2e](https://github.com/LindemannRock/craft-smartlink-manager/commit/0810e2e672c5241db9e8a7583f87542182fbc22b))

## [5.37.5](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.37.4...v5.37.5) - 2026-10-01


### Fixed

* **integrations:** allow automatic tracking time before navigation ([3afb45b](https://github.com/LindemannRock/craft-smartlink-manager/commit/3afb45b74d2d84fd408f0150e20866b29eb7d507))
* **integrations:** clarify event tracking settings and translations ([0350fcf](https://github.com/LindemannRock/craft-smartlink-manager/commit/0350fcf882c391f02f27dcf608fa73d56b88d76f))
* **integrations:** honor SEOmatic data-layer names ([9d639b6](https://github.com/LindemannRock/craft-smartlink-manager/commit/9d639b649e7612d69752ba116d53c8e0fe35d6a2))
* **integrations:** track SEOmatic events at their actual actions ([739dbd5](https://github.com/LindemannRock/craft-smartlink-manager/commit/739dbd519d9cf02ed0a10fb3c0c321ea586189ae))

## [5.37.4](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.37.3...v5.37.4) - 2026-08-31


### Fixed

* **analytics:** preserve metadata JSON objects ([2711564](https://github.com/LindemannRock/craft-smartlink-manager/commit/2711564036786df96131a031b47c6e69273d3be3))
* **cache:** support portable application caching ([1ad42f3](https://github.com/LindemannRock/craft-smartlink-manager/commit/1ad42f3db22eded56c8c4794d1d510a09a29deab))
* **cli:** preserve env during salt generation ([20e7dc0](https://github.com/LindemannRock/craft-smartlink-manager/commit/20e7dc065507163e91b20b0835baa85d4f6250d3))
* **cp:** support Craft Cloud asset delivery ([bd89166](https://github.com/LindemannRock/craft-smartlink-manager/commit/bd89166cb8513a4a8d39932aa936d6b74e535938))
* **qr-code:** apply configured error correction ([48728f2](https://github.com/LindemannRock/craft-smartlink-manager/commit/48728f254cb1eec8d00bbdd2ce2500a09f7d0855))
* **qr-code:** honor configured creation defaults ([b59aacd](https://github.com/LindemannRock/craft-smartlink-manager/commit/b59aacd02c7f71d4a14542e56322280840913ae9))
* **qr-code:** make public output canonical ([8649ef9](https://github.com/LindemannRock/craft-smartlink-manager/commit/8649ef9368e25c74c8b3c8933212c7a6b96adb22))
* **qr-code:** support GD PNG rendering ([53b2973](https://github.com/LindemannRock/craft-smartlink-manager/commit/53b2973980a916a4442920077cc5942a7fe36c24))
* **queue:** support portable analytics cleanup ([2dcc406](https://github.com/LindemannRock/craft-smartlink-manager/commit/2dcc4062f0c464f15e52a5b3cc4b124c124ffd0e))
* remove unused linkMode parameter from error summary ([5939550](https://github.com/LindemannRock/craft-smartlink-manager/commit/5939550ef09a20d48394e8831adc9d53085f4f74))
* **smartlinks:** preserve multisite identity ([3df363d](https://github.com/LindemannRock/craft-smartlink-manager/commit/3df363dd2293db9bfe2499bea48c84482b8096f5))
* **templates:** align setup and runtime resolution ([132f3a2](https://github.com/LindemannRock/craft-smartlink-manager/commit/132f3a266337a3c829225238bd9c27ac625d7e7b))
* **templates:** correct title rendering in setup template ([07f1ed3](https://github.com/LindemannRock/craft-smartlink-manager/commit/07f1ed370137bfa326f72f047ea1f4f9525f307f))
* **templates:** resolve bundled templates from plugin path ([7436527](https://github.com/LindemannRock/craft-smartlink-manager/commit/7436527803fd77dad45752fe8521186c90ceb9f7))

## [5.37.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.37.2...v5.37.3) - 2026-07-18


### Fixed

* **analytics:** normalize clickType selection for case-insensitive queries ([0113377](https://github.com/LindemannRock/craft-smartlink-manager/commit/01133770ed8003d21ebfc2d32bed2c591ee51dd9))
* **analytics:** normalize SQL queries for consistent behavior ([b1b293d](https://github.com/LindemannRock/craft-smartlink-manager/commit/b1b293db0cc81c2000347398652017520e53a129))
* **qr-code:** normalize slug for case-insensitive lookup ([d845b5f](https://github.com/LindemannRock/craft-smartlink-manager/commit/d845b5f11edb606313ee606942ad243f949e8501))
* **redirects:** normalize slug to lowercase for case-insensitive lookup ([66d83d8](https://github.com/LindemannRock/craft-smartlink-manager/commit/66d83d89a7b0fcc52953013085d8514fca91eb2e))
* require PostgreSQL-compatible shared dependencies ([a6c53d1](https://github.com/LindemannRock/craft-smartlink-manager/commit/a6c53d167e135fcc4ec6a271e5ff3f203f119508))

## [5.37.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.37.1...v5.37.2) - 2026-07-17


### Fixed

* remove translationCategory from error summary includes ([a4a9339](https://github.com/LindemannRock/craft-smartlink-manager/commit/a4a9339167d930ec6e20362252e93f640af16431))

## [5.37.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.37.0...v5.37.1) - 2026-07-13


### Fixed

* **redirects:** remove unused redirect manager events and clarify descriptions ([b06c1a2](https://github.com/LindemannRock/craft-smartlink-manager/commit/b06c1a2a2c32d40ca93bdcef2ac47a514d8f4033))

## [5.37.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.36.0...v5.37.0) - 2026-07-06


### Added

* add smartlink full name to setup completion message ([58ad4bc](https://github.com/LindemannRock/craft-smartlink-manager/commit/58ad4bc8b1d8ea3d7b1f3ab894e78ba6598b8fe0))
* **settings:** add default QR logo ID normalization and selection ([a12f9bd](https://github.com/LindemannRock/craft-smartlink-manager/commit/a12f9bd42e12f4b1dc8593d93ade025d33a0ea34))

## [5.36.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.35.0...v5.36.0) - 2026-07-05


### Added

* **help:** add setup commands for copying starter templates ([aba5f2b](https://github.com/LindemannRock/craft-smartlink-manager/commit/aba5f2b8027ffddf36ba81b774bd509b93240805))
* **i18n:** add new translation keys and correct existing strings across multiple locales ([cd53ce3](https://github.com/LindemannRock/craft-smartlink-manager/commit/cd53ce3257e3076c28cc1dd3a216ad7fc3be2132))
* **settings:** add template status checks and update messages for setup guidance ([e0094de](https://github.com/LindemannRock/craft-smartlink-manager/commit/e0094de8e699a60269ee7a184dae98261ee28686))
* **settings:** add template status checks for redirect and QR code templates ([bd5c2bf](https://github.com/LindemannRock/craft-smartlink-manager/commit/bd5c2bf1a827aac94c0af3fa47faac4ff71c0dbb))
* **setup:** add setup checklist and service for readiness verification ([9a9f9da](https://github.com/LindemannRock/craft-smartlink-manager/commit/9a9f9da057f3cb2274fc7f9884e8beb15298c70d))


### Fixed

* **analytics:** analytics settings instructions for clarity ([57e728d](https://github.com/LindemannRock/craft-smartlink-manager/commit/57e728d83705ab41b7b6130f5451596ce23486d9))

## [5.35.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.34.0...v5.35.0) - 2026-07-03


### Added

* cache fetched SmartLink elements for improved performance ([aa5438b](https://github.com/LindemannRock/craft-smartlink-manager/commit/aa5438b29e8e2523f0240767ea7b839311bb27e9))
* **i18n:** escape smartlink names in settings templates ([f47a2ab](https://github.com/LindemannRock/craft-smartlink-manager/commit/f47a2ab22be47dc159f6df30b8b847c727007753))
* **qrcode:** normalize color options and add fallback handling ([4c53662](https://github.com/LindemannRock/craft-smartlink-manager/commit/4c53662564b7f8e659ee4c7bd90657d348167910))


### Fixed

* **analytics:** handle total links count for empty site ID ([757f23d](https://github.com/LindemannRock/craft-smartlink-manager/commit/757f23d14e22f2520f5632a4cb6a1abd8b8b76f1))
* **controllers:** enforce site edit permission checks in SmartlinksController ([2ce546a](https://github.com/LindemannRock/craft-smartlink-manager/commit/2ce546ab89c2cd8adb634c548d0e4d5dd4d4a249))
* enforce required runtime environment for Servd static cache ([2a43bda](https://github.com/LindemannRock/craft-smartlink-manager/commit/2a43bdac5afb2ec242905ed019baae95ca9667c6))
* escape plugin name placeholders in cache, utilities and integrations settings ([80fb95a](https://github.com/LindemannRock/craft-smartlink-manager/commit/80fb95a275819367e4611ef66c46a384c80331f1))
* **i18n:** correct translations across multiple locales ([7f89fd3](https://github.com/LindemannRock/craft-smartlink-manager/commit/7f89fd39db5e3410f64a536241be5d23db9b8e7c))
* **i18n:** escape smartlink names in settings templates ([d13425e](https://github.com/LindemannRock/craft-smartlink-manager/commit/d13425ea00bc2e6e4cabd281a35f6bd59c1f7fe2))
* **import-export:** enforce site-specific import permissions for SmartLink ([0b0fb05](https://github.com/LindemannRock/craft-smartlink-manager/commit/0b0fb054bc056758fd94be090842dffe69924a8c))
* **import-export:** ensure export only includes enabled sites ([466d1f3](https://github.com/LindemannRock/craft-smartlink-manager/commit/466d1f3513a64056caf611227950550b105e8013))
* **import-export:** handle CSV parse errors with user-friendly messages ([9d1c225](https://github.com/LindemannRock/craft-smartlink-manager/commit/9d1c225427c488f26bcf7467112001deae0bf4af))
* **permissions:** enforce site-specific editing permissions for SmartLink ([71803e6](https://github.com/LindemannRock/craft-smartlink-manager/commit/71803e66da057386d6d2e2dab334ca9349d295f8))
* **settings:** update slug and QR prefix migration tips for clarity ([49a3a56](https://github.com/LindemannRock/craft-smartlink-manager/commit/49a3a5630715b01745f01f258023d6c2235baa5e))
* **widget:** return empty array for top links when no site ID is set ([9ecad0b](https://github.com/LindemannRock/craft-smartlink-manager/commit/9ecad0bdc9709a501c5c56067ab6eef3605d65b8))


### Security

* **analytics:** add attribute escaping for destination titles to prevent XSS ([5a09c48](https://github.com/LindemannRock/craft-smartlink-manager/commit/5a09c48d5155f3c548f2376a349e8f26818c7446))

## [5.34.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.33.0...v5.34.0) - 2026-07-01


### Added

* add event listeners for SmartLink element changes ([a2f5c45](https://github.com/LindemannRock/craft-smartlink-manager/commit/a2f5c45496a2358702309890c86e5ae0d91bc196))
* add site selection dropdown and link status analytics ([e52ab07](https://github.com/LindemannRock/craft-smartlink-manager/commit/e52ab07780064262b07aaea44c16e4e928287295))
* **cache:** implement local cache service for QR and device detection ([e7a6f80](https://github.com/LindemannRock/craft-smartlink-manager/commit/e7a6f80f76957708e2abba4ef8bb600f8736fbc1))
* **i18n:** add Servd static cache purge messages in multiple languages ([83d3862](https://github.com/LindemannRock/craft-smartlink-manager/commit/83d3862034243f88036eee04f6cd07432f75ae3b))
* **servdstaticcache:** add runtime config validation for Servd cache ([50acdd1](https://github.com/LindemannRock/craft-smartlink-manager/commit/50acdd10040be361b617407586f00e7a0398fc22))
* **settings:** add action to purge Servd static cache for SmartLinks ([8ce5f14](https://github.com/LindemannRock/craft-smartlink-manager/commit/8ce5f14d0ad1baccabe0b63aef71b93f5097182f))


### Fixed

* fail closed for empty analytics site scopes ([7791968](https://github.com/LindemannRock/craft-smartlink-manager/commit/779196866c284c67588e7851deb7beb17fd0de41))

## [5.33.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.32.1...v5.33.0) - 2026-06-30


### Added

* **redirects:** add auto-redirect script URL handling for smart links ([1449633](https://github.com/LindemannRock/craft-smartlink-manager/commit/1449633ddacba9730c6b3ea61a8af6e6fe4120a5))


### Fixed

* add debug logging for auto redirect script ([ab7d667](https://github.com/LindemannRock/craft-smartlink-manager/commit/ab7d667e1894e819b552e8745f31d36b32e73988))
* correct [@since](https://github.com/since) version for auto redirect and rendering methods ([ad9f34a](https://github.com/LindemannRock/craft-smartlink-manager/commit/ad9f34a85b4d1327d5b9a58e72c68316dac417a9))

## [5.32.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.32.0...v5.32.1) - 2026-06-29


### Fixed

* **redirects:** use action URLs for smart link tracking hops ([9a61617](https://github.com/LindemannRock/craft-smartlink-manager/commit/9a616171a3db95d0e9471b2d2e1ce8d7813ca7ba))

## [5.32.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.31.1...v5.32.0) - 2026-06-29


### Added

* **redirects:** add buildPublicActionUrl method for action routing ([7b0294a](https://github.com/LindemannRock/craft-smartlink-manager/commit/7b0294a4e798b62b9f525b2fa2c45065652285ee))

## [5.31.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.31.0...v5.31.1) - 2026-06-29


### Fixed

* **redirects:** make smart link auto redirect cache-safe ([97e8e7c](https://github.com/LindemannRock/craft-smartlink-manager/commit/97e8e7c894402d6ce32b92a8e5bb3fcfbf83ddff))

## [5.31.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.30.0...v5.31.0) - 2026-06-29


### Added

* **analytics:** enhance insights query with site filtering and limits ([5369e13](https://github.com/LindemannRock/craft-smartlink-manager/commit/5369e13ff56158fa57e266e6d3e18a4bc9eb7756))
* **cli:** add smoke test and compatibility check scripts ([bcd6b92](https://github.com/LindemannRock/craft-smartlink-manager/commit/bcd6b923cc6955086b31cbab1d0bd5f37a93e2ca))
* **integrations:** update seomatic event prefix and smart link properties ([df97cb1](https://github.com/LindemannRock/craft-smartlink-manager/commit/df97cb1da9506aca9b5e627640107010976d4730))
* **redirects:** add source parameter handling and auto-redirect logic ([649ca63](https://github.com/LindemannRock/craft-smartlink-manager/commit/649ca63ee891765ecee428c79dc7abf618aa8e2a))
* **redirects:** include site parameter in tracked URLs conditionally ([5b862c2](https://github.com/LindemannRock/craft-smartlink-manager/commit/5b862c2f340b1b3902455bd6a5f27a162c2631b2))
* **redirects:** replace action URLs with goUrls for app store links ([1501ff9](https://github.com/LindemannRock/craft-smartlink-manager/commit/1501ff95d805f5000011bace5e9db6f607f5d8e6))
* **seomatic:** add platform detection from tracked URLs ([4b157ca](https://github.com/LindemannRock/craft-smartlink-manager/commit/4b157cac66132ffe198403b635114ba1e683fb30))
* **seomatic:** prepare SEOmatic metadata for SmartLink elements ([28d6d81](https://github.com/LindemannRock/craft-smartlink-manager/commit/28d6d818e0beb885ae5824fbc7bcb710faaa7fbd))
* **tests:** add SeomaticTrackingTemplateTest for template validation ([3ac8f2f](https://github.com/LindemannRock/craft-smartlink-manager/commit/3ac8f2fb40a6dc5b8b361e65176dc0a590a12112))


### Fixed

* **analytics:** encode CSRF token for AJAX request in analytics settings ([2ec5338](https://github.com/LindemannRock/craft-smartlink-manager/commit/2ec5338e353d5738b0de6207f633a6d7453e3abb))
* **analytics:** encode date range for export redirects ([4621a9f](https://github.com/LindemannRock/craft-smartlink-manager/commit/4621a9f89c502144ae8da02da153cb64d660d04a))
* **analytics:** group button clicks by platform in analytics summary ([f42f45b](https://github.com/LindemannRock/craft-smartlink-manager/commit/f42f45b47fec1d1b4e29b614c14da5fc9598d090))
* **analytics:** return empty labels and values for no data scenarios ([74233a9](https://github.com/LindemannRock/craft-smartlink-manager/commit/74233a985bc911143afb25893d01c274de457769))
* clean up QR logo overlay resources ([c789d65](https://github.com/LindemannRock/craft-smartlink-manager/commit/c789d6501a1572ece30d553df67c6a8d8132cf10))
* correct tab label from 'Content' to 'Details' in edit template ([ae7b140](https://github.com/LindemannRock/craft-smartlink-manager/commit/ae7b140bfd39cf4c73e652fb7c85fdec0a23a3ed))
* encode QR format and margin settings for JSON safety ([70c9f59](https://github.com/LindemannRock/craft-smartlink-manager/commit/70c9f59e16e64bb8291b74cfc0d7c3112356a3b9))
* **gql:** clarify default limit behavior for smart links query ([b543065](https://github.com/LindemannRock/craft-smartlink-manager/commit/b54306585bcae7e2f1af36f3d3431e6736d84737))
* **qr-code:** escape URLs for QR code generation and download links ([b21a905](https://github.com/LindemannRock/craft-smartlink-manager/commit/b21a905a574d3fffc9b7253bef3d7f1ac0e54217))
* **qr:** handle null return from file_get_contents in cache retrieval ([89ee6fb](https://github.com/LindemannRock/craft-smartlink-manager/commit/89ee6fbef9609b8922132b91ef01e1d30fb1ba74))
* **redirects:** fallback to 'direct' for unknown QR source parameters ([4631131](https://github.com/LindemannRock/craft-smartlink-manager/commit/4631131be40f34ac82ee607b92fa4df5f67e486d))
* **redirects:** handle fallback URL for smart link redirects ([4a8e51f](https://github.com/LindemannRock/craft-smartlink-manager/commit/4a8e51f5ce6f27b2c20b664b0f16b52d2afc488b))
* replace ModuleEye with PointyEye for leaf-like QR code appearance ([51c635d](https://github.com/LindemannRock/craft-smartlink-manager/commit/51c635db52bf9717b9963d48d7f82916dff2aa88))
* require explicit local geo defaults ([79fb31d](https://github.com/LindemannRock/craft-smartlink-manager/commit/79fb31d7824a447952b67ba017bb92ee571bb2e3))
* **seomatic:** ensure site-specific SEOmatic meta containers load correctly ([0035459](https://github.com/LindemannRock/craft-smartlink-manager/commit/0035459995147bd3d782ddc5af4b60424323fdad))
* **settings:** rename QR code eye style from 'leaf' to 'pointed' ([3ec8a62](https://github.com/LindemannRock/craft-smartlink-manager/commit/3ec8a6205ebb6967418a755505fdd28679da2f12))
* **settings:** rename QR code settings input IDs for consistency ([ee26c74](https://github.com/LindemannRock/craft-smartlink-manager/commit/ee26c74e5b640634a2dae7d02953b6d57f905450))
* switch to displayName for new smart link creation ([5cb6eae](https://github.com/LindemannRock/craft-smartlink-manager/commit/5cb6eae7a881460841944431f85d433a59f16cba))

## [5.30.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.29.2...v5.30.0) - 2026-06-18


### Added

* enrich smartlink analytics traffic exports ([5656471](https://github.com/LindemannRock/craft-smartlink-manager/commit/5656471dbccb772c3c9836bab06a38a38c26a494))
* **gql:** add graphql support ([a63fb21](https://github.com/LindemannRock/craft-smartlink-manager/commit/a63fb21eb94dd6ed767ad5a6261aac033b6ec304))
* **i18n:** add "View all analytics" translation across multiple locales ([efc9459](https://github.com/LindemannRock/craft-smartlink-manager/commit/efc9459a9a384e46ff4ceadf1a4fee37f50c5bc0))
* **i18n:** add new translation keys for import validation ([6955323](https://github.com/LindemannRock/craft-smartlink-manager/commit/69553235758f986a50be1dd8280aae8e06b1b30f))
* **i18n:** update translations for QR code terminology ([cb4a5e3](https://github.com/LindemannRock/craft-smartlink-manager/commit/cb4a5e30e0d25313b26235837deafa5ccbcce4f8))
* **tests:** add manual CSV fixtures for testing import flow ([f1fde18](https://github.com/LindemannRock/craft-smartlink-manager/commit/f1fde1881e7189c21c7c70f616c13d8a48fb909e))


### Fixed

* **analytics:** rename total to totalClicks in analytics summary ([5a6312e](https://github.com/LindemannRock/craft-smartlink-manager/commit/5a6312ea5728405b575162d926707805a48012fa))
* clamp QR code size and margin to defined limits ([e3bbd33](https://github.com/LindemannRock/craft-smartlink-manager/commit/e3bbd3332f1ecfc3091fe69293f25d58fc2b0459))
* **i18n:** correct translations for 'Enabled' across multiple locales ([1a8e7d0](https://github.com/LindemannRock/craft-smartlink-manager/commit/1a8e7d0a0b0c0677dac1f7cd00aff8bf64c66abc))
* **i18n:** finalize smartlink-manager translations — DA du/analytics, DE cache+CSV terms, ES Activar, IT cache casing, remove 3 orphan keys ([7ffffa6](https://github.com/LindemannRock/craft-smartlink-manager/commit/7ffffa6011f34055cf67869ee10763ef35445544))
* **migrations:** change default qrCodeSize from 200 to 256 ([c41df37](https://github.com/LindemannRock/craft-smartlink-manager/commit/c41df37029f41cd47bec1f3904b0be7002032653))


### Security

* block dangerous URL schemes in validation ([726d0df](https://github.com/LindemannRock/craft-smartlink-manager/commit/726d0dfb802f8438066f924b56196439cf5126a8))
* reject dangerous HTML/script markup in title and description fields ([d760409](https://github.com/LindemannRock/craft-smartlink-manager/commit/d7604090a2f16cdeb642d62e545c64df8e5f60ff))
* reject dangerous markup in title and description fields ([e86ba7c](https://github.com/LindemannRock/craft-smartlink-manager/commit/e86ba7c3594ffa1c4c4677d437fd079cd96beb5c))
* validate URL format to block dangerous schemes in imports ([db7905d](https://github.com/LindemannRock/craft-smartlink-manager/commit/db7905d4746478fc6b86bfcf387c3675f3e70c08))

## [5.29.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.29.1...v5.29.2) - 2026-06-07


### Fixed

* plugin credit in edit template ([dbfb2de](https://github.com/LindemannRock/craft-smartlink-manager/commit/dbfb2de2d128316b9d548837842520390fb93811))

## [5.29.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.29.0...v5.29.1) - 2026-06-07


### Fixed

* move plugin credit section to edit template ([c4b9393](https://github.com/LindemannRock/craft-smartlink-manager/commit/c4b9393c46b40c62f11c4dc624c79c16748578f8))

## [5.29.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.28.0...v5.29.0) - 2026-06-07


### Added

* add act-static-analysis script for CI integration ([984f18c](https://github.com/LindemannRock/craft-smartlink-manager/commit/984f18c9f7ebed640a1b201d8aff35eb99ad01e4))
* add date rendering helper for SmartLink attributes ([c836dd1](https://github.com/LindemannRock/craft-smartlink-manager/commit/c836dd1078c250cd584decc487b9d725d07644dc))
* add plugin credit component to edit template ([48fe859](https://github.com/LindemannRock/craft-smartlink-manager/commit/48fe859e75708618c1769d99567be0d74441b0f0))
* add settings management link to navigation ([f617ec1](https://github.com/LindemannRock/craft-smartlink-manager/commit/f617ec149b2de7dc50281f07011750d28247808e))
* **analytics:** add date formatting for chart labels and peak hour display ([8de9ba2](https://github.com/LindemannRock/craft-smartlink-manager/commit/8de9ba248a91fe78612c111d505f577ae3208d5e))
* **cli:** add HelpController for cli command assistance ([62dc932](https://github.com/LindemannRock/craft-smartlink-manager/commit/62dc9325f6a69739390c344ffcd8b920cfd14f87))
* **cli:** add option for smart link ID in demo QR click command ([7e86c2d](https://github.com/LindemannRock/craft-smartlink-manager/commit/7e86c2d9e291ba9c2889497a895bc104febcfdb0))
* **i18n:** add "Download our app for the best experience" translation ([dce40e7](https://github.com/LindemannRock/craft-smartlink-manager/commit/dce40e7a0fb0280ba81bfda5245ee080a9f906e9))
* **i18n:** add localized messages for required slug and duplicate mapping errors ([71f12e0](https://github.com/LindemannRock/craft-smartlink-manager/commit/71f12e0c9f222fcb5b43b5c0224e5916042714c1))
* **i18n:** add new settings for anonymizing IP addresses and QR code caching ([f75bfdd](https://github.com/LindemannRock/craft-smartlink-manager/commit/f75bfddaa5a980b2d222a8e39f1429b97a25cda8))
* **i18n:** add new translation keys ([2a5cf2e](https://github.com/LindemannRock/craft-smartlink-manager/commit/2a5cf2e0855e509c6d4fb87d45a4d2a86f405c0a))
* **i18n:** add new translation keys for user notifications, ([12049b7](https://github.com/LindemannRock/craft-smartlink-manager/commit/12049b7314c15edb213d508a0f335a4e21344288))
* **i18n:** update analytics terminology from "Analytik" to "Analytics" ([e1598b6](https://github.com/LindemannRock/craft-smartlink-manager/commit/e1598b6420be81d6521d0012647f4ce1f2c189e9))
* **import-export:** add slug field mapping and update error messages ([c1bebfe](https://github.com/LindemannRock/craft-smartlink-manager/commit/c1bebfee33a0ffa8f308cdf6368489923187462a))
* **redirects:** resolve environment variables for notFoundRedirectUrl ([87c8524](https://github.com/LindemannRock/craft-smartlink-manager/commit/87c852494bf038c2117f10e18fea704d538e7d6d))
* **templates:** replace app store and play store icons with new SVGs ([f0d67a9](https://github.com/LindemannRock/craft-smartlink-manager/commit/f0d67a960a8e7d550a1152b01062b12cea853e6e))
* **tests:** add integration tests for analytics display/export formatting ([f5d0c09](https://github.com/LindemannRock/craft-smartlink-manager/commit/f5d0c09a5f487b1f8d3a5a2b967e99934638431c))
* **tests:** add integration tests for public URL generation and redirects ([e0a5a6d](https://github.com/LindemannRock/craft-smartlink-manager/commit/e0a5a6d2e9228a197f9a67eb3ccc34626fc8b32f))
* **tests:** add integration tests for site route registration ([e979232](https://github.com/LindemannRock/craft-smartlink-manager/commit/e9792323a69a1e1db7d527157b67e185eee4788e))
* **tests:** add test for generating PNG QR code with logo overlay ([519e6ec](https://github.com/LindemannRock/craft-smartlink-manager/commit/519e6ec413489afc10f28462c6e45614ddd57c31))
* **tests:** add withSettings method to temporarily override plugin settings ([9886a3b](https://github.com/LindemannRock/craft-smartlink-manager/commit/9886a3bb80ce49a4a112e37f7a4440cc94ac9fd0))


### Fixed

* **analytics:** change date formatting for recent clicks to cascade style ([d03705c](https://github.com/LindemannRock/craft-smartlink-manager/commit/d03705c7f3f36a8aed51f805c90a8b4b97cffaa7))
* **analytics:** correct date formatting for last click and created timestamps ([88ddf05](https://github.com/LindemannRock/craft-smartlink-manager/commit/88ddf05c3b79facda9125a4b276b0f9b50294497))
* **analytics:** remove unused formatted date fields from analytics summary ([c17326b](https://github.com/LindemannRock/craft-smartlink-manager/commit/c17326b57158688b6d89d218e2c99273aff96107))
* correct copyright year in SmartLink.php and normalize slug handling ([a3dbd87](https://github.com/LindemannRock/craft-smartlink-manager/commit/a3dbd874bef2e34ad770f78917913c3a4625165c))
* correct delete action URL in smartlink edit template ([f3e3205](https://github.com/LindemannRock/craft-smartlink-manager/commit/f3e32056801dff2ed70ef4c0ff2e0ad87f022969))
* correct translation keys for various labels in SmartLink templates ([ebfe892](https://github.com/LindemannRock/craft-smartlink-manager/commit/ebfe89214ec125dbbbaa8fa676730e7d37f6ecee))
* **i18n:** correct browser terminology in Portuguese translations ([69691a2](https://github.com/LindemannRock/craft-smartlink-manager/commit/69691a222c06c27142e85b228fcce94aeec36528))
* **i18n:** correct cache terminology in Spanish translations ([867de88](https://github.com/LindemannRock/craft-smartlink-manager/commit/867de889531a6e99f189adff5b2dd21661c09f76))
* **i18n:** correct caching terminology in Dutch translations ([f2a7ab1](https://github.com/LindemannRock/craft-smartlink-manager/commit/f2a7ab1afd8888389c8d7ae100f78bfdf377e815))
* **i18n:** correct phrasing for device detection caching message ([02bbe11](https://github.com/LindemannRock/craft-smartlink-manager/commit/02bbe1158ce03b6e0d4a49778b07ede875a94a98))
* **i18n:** correct phrasing for entry deletion confirmation messages ([50d5a9d](https://github.com/LindemannRock/craft-smartlink-manager/commit/50d5a9d9bf32a0bd56236f080dae99b788eaee8e))
* **i18n:** correct pluralization for smart link messages in multiple locales ([b89739f](https://github.com/LindemannRock/craft-smartlink-manager/commit/b89739f7258f29f7f8c74571eebb3c62e2e25e8f))
* **i18n:** correct punctuation in Japanese translation strings ([9b7c1d0](https://github.com/LindemannRock/craft-smartlink-manager/commit/9b7c1d0cc8b01a59db86b4531df91ec8c82869c6))
* **i18n:** correct translation keys for SmartLink statuses and labels ([5203c5b](https://github.com/LindemannRock/craft-smartlink-manager/commit/5203c5be54ab3c71c9abb86efc835ec076b3ad8d))
* **i18n:** correct translations for cache and permissions phrases ([ecd7375](https://github.com/LindemannRock/craft-smartlink-manager/commit/ecd737503f77e477fe06f6f6fd2e8ef3c3cb9224))
* **i18n:** normalize error messages for permissions and settings ([170e011](https://github.com/LindemannRock/craft-smartlink-manager/commit/170e011015d679f3b1e5bcea870950d5db45521d))
* **i18n:** normalized translations ([4253c18](https://github.com/LindemannRock/craft-smartlink-manager/commit/4253c18a86ea92cb04af3fd282411b776a1e3683))
* **i18n:** remove 'Live' string from multiple translation files ([7b8cf94](https://github.com/LindemannRock/craft-smartlink-manager/commit/7b8cf94cb7fdf1998ad0949e296e3294feb3d11f))
* **i18n:** remove unused 'Save Settings' translation key ([07acf9a](https://github.com/LindemannRock/craft-smartlink-manager/commit/07acf9a0f2c8463c688efd185ed7cfe8545cb0d7))
* normalize smart link status display logic and labels ([a112e6b](https://github.com/LindemannRock/craft-smartlink-manager/commit/a112e6b2754c46018e1498cf9ec20137f2c60ddd))
* update default date range options for analytics ([c7dfd74](https://github.com/LindemannRock/craft-smartlink-manager/commit/c7dfd74dda7c1cef43a4800e449803d083fbcdee))

## [5.28.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.27.0...v5.28.0) - 2026-05-21


### Added

* add pre-commit hook for ECS and PHPStan code quality checks ([0f675ea](https://github.com/LindemannRock/craft-smartlink-manager/commit/0f675ea22644643f3295886834ca065b26b26d7c))
* **analytics:** add logCategory to geo lookup settings ([9202601](https://github.com/LindemannRock/craft-smartlink-manager/commit/9202601acda0ced05e450164f478bcf3fff53084))
* **i18n:** add translation issue template for reporting language problems ([5e6f9e1](https://github.com/LindemannRock/craft-smartlink-manager/commit/5e6f9e1f41fbbbd861762320eda3cb6a8850eeaf))
* **i18n:** remove unused translation keys from multiple locales ([f4ff4d1](https://github.com/LindemannRock/craft-smartlink-manager/commit/f4ff4d11f5557dd126d2993abbec35f516886532))
* **i18n:** update translations for multiple languages, removing unused keys ([1d5cfeb](https://github.com/LindemannRock/craft-smartlink-manager/commit/1d5cfebd2857377906c5dc5f7aa63f6c33a1a980))
* **migrations:** add nullable settings for plugin configuration overrides ([04a48bc](https://github.com/LindemannRock/craft-smartlink-manager/commit/04a48bc59ff4d7bc139f907d594db2c8f3ffcc7f))
* **settings:** handle nullable properties for multi-state selects ([9df5f7c](https://github.com/LindemannRock/craft-smartlink-manager/commit/9df5f7c111488770b8a8a0f3a9f271662913e6d7))
* **tests:** add integration tests for analytics tracking and hit counting ([3ef8ac9](https://github.com/LindemannRock/craft-smartlink-manager/commit/3ef8ac910150e9295499e188b3e2e2569a02cf30))
* **tests:** add QrCodeService integration tests for SVG and PNG generation ([d1a100b](https://github.com/LindemannRock/craft-smartlink-manager/commit/d1a100bb56c0f46c0787f9ca7cecaae547dab299))


### Fixed

* **integrations:** prevent fatal in Link type on console runs ([7019517](https://github.com/LindemannRock/craft-smartlink-manager/commit/7019517868589718a0f693c5e956b6a4de066c7b))
* replace vendor path with rootDir reference in phpstan configuration ([c009954](https://github.com/LindemannRock/craft-smartlink-manager/commit/c009954fe2d327399f212866ffe73d7464b6f240))

## [5.27.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.26.0...v5.27.0) - 2026-05-06


### Features

* Add 12-language translation support with 1,250 keys across EN, DE, FR, NL, ES, AR, IT, PT, JA, SV, DA, NO ([777885c](https://github.com/LindemannRock/craft-smartlink-manager/commit/777885ca5c7f91b338ccbcbad61d3365d479a144))


### Bug Fixes

* apply config overrides through shared settings helper ([b01b0be](https://github.com/LindemannRock/craft-smartlink-manager/commit/b01b0be46202054d66aa776867267e44214cffc1))
* drop PAT requirement for release-please — use built-in GITHUB_TOKEN ([32f5dff](https://github.com/LindemannRock/craft-smartlink-manager/commit/32f5dffae3ff05ab344d672c69dd4edc19c59fe4))
* **translations:** correct various translations in multiple languages ([04ebc14](https://github.com/LindemannRock/craft-smartlink-manager/commit/04ebc1492116d1aa3aa7dac73d5eb13fcd49c344))
* **translations:** update copyright year and remove geo provider strings ([aee4784](https://github.com/LindemannRock/craft-smartlink-manager/commit/aee4784f1dcdb7ef58bd291964084c187f786c36))


### Miscellaneous Chores

* update version annotations across multiple files ([7e52f4a](https://github.com/LindemannRock/craft-smartlink-manager/commit/7e52f4a736881a273f3c1885ca5c7b261562ba66))

## [5.26.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.25.3...v5.26.0) - 2026-04-05


### Features

* Add 9 new language translations (FR, NL, ES,, IT, PT, JA, SV, DA, NO) ([1c81d6b](https://github.com/LindemannRock/craft-smartlink-manager/commit/1c81d6bfb4e121af109d32ceff71917fcadc8856))


### Bug Fixes

* **icon:** update SVG paths for icon rendering ([b183d85](https://github.com/LindemannRock/craft-smartlink-manager/commit/b183d85f63800e92f2e47b19b6b85a1c46a2dc0b))
* **import-export:** streamline permissions and remove view history option ([2cf2936](https://github.com/LindemannRock/craft-smartlink-manager/commit/2cf293684f7fc6295ac90d6eb83af614720fe61c))
* **permissions:** restore view analytics permissions structure ([4efa43c](https://github.com/LindemannRock/craft-smartlink-manager/commit/4efa43c8b96793ccb07cacf6f7150647ed3c1bb1))
* **SmartLinkField:** update icon path for SmartLinkField class ([7cdfc7f](https://github.com/LindemannRock/craft-smartlink-manager/commit/7cdfc7f629005cbeca188cbafaa3f9d8da8ed9af))
* **SmartLinkField:** update sources type and improve error messaging ([a5e2063](https://github.com/LindemannRock/craft-smartlink-manager/commit/a5e206330b20b5657a6d6589bfaa5e56faaec672))
* **SmartLinkManager:** read-only settings accessibility flag ([c4ed0d3](https://github.com/LindemannRock/craft-smartlink-manager/commit/c4ed0d32211d268c4f3ba2447a21341751ace64b))
* update install experience text to use Craft translation ([f475946](https://github.com/LindemannRock/craft-smartlink-manager/commit/f475946c2cbb122327c6a389bd2b88979d8868a3))

## [5.25.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.25.2...v5.25.3) - 2026-03-26


### Bug Fixes

* **controllers:** enforce strict type checking in array checks ([bfd87b5](https://github.com/LindemannRock/craft-smartlink-manager/commit/bfd87b5e506945f24f2e979cc27cf167b2f415d6))


### Miscellaneous Chores

* **release-please:** remove issues permission and skip-labeling option ([3c5a9a3](https://github.com/LindemannRock/craft-smartlink-manager/commit/3c5a9a314cbdb1dd86cc9996287f468c7fc01b3f))

## [5.25.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.25.1...v5.25.2) - 2026-03-18


### Bug Fixes

* **redirect:** apply no-store headers for cached responses ([3fe36b6](https://github.com/LindemannRock/craft-smartlink-manager/commit/3fe36b6c8f48fbf4b611333006e0ee6d7a9628cc))

## [5.25.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.25.0...v5.25.1) - 2026-03-17


### Miscellaneous Chores

* **workflows:** update permissions in release-please workflow ([01e30a2](https://github.com/LindemannRock/craft-smartlink-manager/commit/01e30a2f48f7b07d1b555c938b3c4b33d14a0d3a))

## [5.25.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.24.0...v5.25.0) - 2026-03-17


### Features

* **analytics:** improve IP handling and remove anonymization method ([cd61e77](https://github.com/LindemannRock/craft-smartlink-manager/commit/cd61e77cd04c694a54894b79b7532f86d9f011b3))

## [5.24.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.23.0...v5.24.0) - 2026-03-17


### Features

* add installation experience details for SmartLink Manager ([2c1c70f](https://github.com/LindemannRock/craft-smartlink-manager/commit/2c1c70f4054ae312439934a7cad7eae747ef6b67))
* **analytics:** implement build process and update asset management ([70104cc](https://github.com/LindemannRock/craft-smartlink-manager/commit/70104cc9a7c5ea717bceeff8fc21d7cc2b187b57))
* **import-export:** add CSV import/export functionality with history tracking ([e9fdf27](https://github.com/LindemannRock/craft-smartlink-manager/commit/e9fdf27f27dbf3ad0cd213a5ea28acd24f019bfd))
* **settings:** add usePrefix setting for smart link URL generation ([a18c958](https://github.com/LindemannRock/craft-smartlink-manager/commit/a18c958bc4d718f2b55e91c687ea05039b02e579))


### Bug Fixes

* **icon:** update icon path to use new SVG mask file ([be86101](https://github.com/LindemannRock/craft-smartlink-manager/commit/be861017368c2b6bb6ba820200d5d6c278793776))
* **import-export:** update import completion messages to include plugin name ([a49a2e7](https://github.com/LindemannRock/craft-smartlink-manager/commit/a49a2e758ab43322ac5bdf35638cd14c90d6d7c8))
* **migrations:** update smartlinkmanager settings with new fields ([870dc2d](https://github.com/LindemannRock/craft-smartlink-manager/commit/870dc2d467fd9225423b056498b5b9f37090c79f))
* **QrCodeController, RedirectController:** enhance smart link retrieval logic ([febfba4](https://github.com/LindemannRock/craft-smartlink-manager/commit/febfba41ddfc5316add0841d48d720ac96ee491b))
* **settings:** remove redundant save buttons from settings templates ([265f8ca](https://github.com/LindemannRock/craft-smartlink-manager/commit/265f8ca8d93643ced46a930f008fe6bc321d166f))

## [5.23.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.22.1...v5.23.0) - 2026-03-04


### Features

* add complete EN/DE translation ([6e9314c](https://github.com/LindemannRock/craft-smartlink-manager/commit/6e9314cdec82583fdb4e4d5221653c986890dc57))


### Bug Fixes

* **jobs:** implement RetryableJobInterface in CleanupAnalyticsJob ([1b3da9b](https://github.com/LindemannRock/craft-smartlink-manager/commit/1b3da9bfcb7f704f5be672999c543524e7fd39ad))
* **settings:** improve error handling and translations in settings templates ([f02389a](https://github.com/LindemannRock/craft-smartlink-manager/commit/f02389a4102c1e024703deaf848a153e3c4e018a))
* **settings:** URL building logic in buildPublicUrl method ([ada47bf](https://github.com/LindemannRock/craft-smartlink-manager/commit/ada47bff8da67153cfef513253d6a49e0a70bfb1))

## [5.22.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.22.0...v5.22.1) - 2026-02-22


### Bug Fixes

* **config, migrations, models, templates:** rename shortlink to smartlink in settings ([be12d16](https://github.com/LindemannRock/craft-smartlink-manager/commit/be12d16d2abbd92025331cbcb77dbc78f381031e))

## [5.22.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.21.0...v5.22.0) - 2026-02-22


### Features

* **settings:** add shortlink base URL and pattern for smart links ([793fe64](https://github.com/LindemannRock/craft-smartlink-manager/commit/793fe64943591bb08f7affcb5cef1cc78a181d0b))


### Bug Fixes

* validate analytics type parameter and replace getenv() ([eca7ef9](https://github.com/LindemannRock/craft-smartlink-manager/commit/eca7ef91287475884662d8f965ff388aa76ef9a6))


### Miscellaneous Chores

* add .gitattributes with export-ignore for Packagist distribution ([c5dd3c3](https://github.com/LindemannRock/craft-smartlink-manager/commit/c5dd3c38664a4bed87a5900c021b0fff85001415))
* switch to Craft License for commercial release ([1d3c676](https://github.com/LindemannRock/craft-smartlink-manager/commit/1d3c6760ab764d828c0eb12ed7e5d180058bb4c6))

## [5.21.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.20.0...v5.21.0) - 2026-02-07


### Features

* enhance QR code generation and analytics features ([a905848](https://github.com/LindemannRock/craft-smartlink-manager/commit/a905848d1e809b53f2d56b518ec3ec108511e3a7))


### Bug Fixes

* **templates:** improve message display in analytics partials ([a29d2b6](https://github.com/LindemannRock/craft-smartlink-manager/commit/a29d2b6c528d04c09f01c1f35731d29e54cbe6b0))

## [5.20.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.19.0...v5.20.0) - 2026-02-05


### Features

* **analytics:** enhance analytics functionality and UI ([571b50e](https://github.com/LindemannRock/craft-smartlink-manager/commit/571b50e7fbe1e0b4d0a83fe91f26fa85f4b96b40))


### Bug Fixes

* **SmartLinkManager:** update [@since](https://github.com/since) version in getCpSections method to 5.20.0 ([9914e5f](https://github.com/LindemannRock/craft-smartlink-manager/commit/9914e5f0008cbaaaa6910e1bc874921fa74fe889))


### Miscellaneous Chores

* **dependencies:** Remove matomo/device-detector from composer.json ([6c1d244](https://github.com/LindemannRock/craft-smartlink-manager/commit/6c1d24465999c5c2c7b48203d3ea7f9680fa26fb))
* update package-lock.json and package.json for dependency management ([af7f66f](https://github.com/LindemannRock/craft-smartlink-manager/commit/af7f66f870ca8dcc0af628083cc36d78248121bf))

## [5.19.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.18.0...v5.19.0) - 2026-01-26


### Features

* replace direct Craft plugin calls with PluginHelper methods ([c9a6610](https://github.com/LindemannRock/craft-smartlink-manager/commit/c9a6610bdab6065ba8c1233767ef7035fcec116d))


### Bug Fixes

* **jobs:** prevent duplicate scheduling of CleanupAnalyticsJob ([afa64e1](https://github.com/LindemannRock/craft-smartlink-manager/commit/afa64e1973e045f04598b6826942c70c1a2afbfd))

## [5.18.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.17.0...v5.18.0) - 2026-01-21


### Features

* Add configurable geo IP provider settings with HTTPS support ([2b8718c](https://github.com/LindemannRock/craft-smartlink-manager/commit/2b8718cc2ed4b86d803f222ef772e9d68d79676c))


### Bug Fixes

* correct header title from "Plugin Settings" to "General Settings" ([450acff](https://github.com/LindemannRock/craft-smartlink-manager/commit/450acff76e4764eb1a090576e8016babd0078baa))

## [5.17.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.16.1...v5.17.0) - 2026-01-17


### Features

* enhance searchable attributes with image title and filename ([7a8e9fe](https://github.com/LindemannRock/craft-smartlink-manager/commit/7a8e9fea1b0c3f48b3ef5550486b2793b64bc369))

## [5.16.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.16.0...v5.16.1) - 2026-01-16


### Bug Fixes

* reorganize and standardize analytics templates ([82de60e](https://github.com/LindemannRock/craft-smartlink-manager/commit/82de60ee81e467f13687fb7533fc9ab6a42f84e7))
* update cache location message to use smartlinkHelper for dynamic path ([3be1ba9](https://github.com/LindemannRock/craft-smartlink-manager/commit/3be1ba9f1daddcef99800a2097d35991d57ba9c7))
* update cache location path to use plugin handle for dynamic storage ([58b9b1b](https://github.com/LindemannRock/craft-smartlink-manager/commit/58b9b1bb8fd7fe0e17ff7d84511cc6141e3bc4df))
* Update filename generation for analytics export to use lower display name ([8a30175](https://github.com/LindemannRock/craft-smartlink-manager/commit/8a30175e46ef15ee3a204138be6096ef703f77d7))
* update hardcoded cache paths with PluginHelper for consistency ([73352ab](https://github.com/LindemannRock/craft-smartlink-manager/commit/73352ab023f5cdaabc53350b2f2e5ed1dfc3359a))
* update PluginHelper bootstrap to include download permissions for logging ([a858d0a](https://github.com/LindemannRock/craft-smartlink-manager/commit/a858d0a382a2c49619be74fb9208c94171e6ee53))

## [5.16.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.15.1...v5.16.0) - 2026-01-12


### Features

* Auto-format slug on blur for improved user experience ([265d390](https://github.com/LindemannRock/craft-smartlink-manager/commit/265d3905f100c9a8d971501a73ad95705080555f))
* Update link display and interaction metrics in top links widget ([8f5615b](https://github.com/LindemannRock/craft-smartlink-manager/commit/8f5615bfbeb0e928cf88284ffa6d5320a1e31ac0))


### Bug Fixes

* Format cache file counts and total clicks in cache management buttons ([cc6e401](https://github.com/LindemannRock/craft-smartlink-manager/commit/cc6e4017e7f83888312c7cd30fa02dfac9ddebf1))

## [5.15.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.15.0...v5.15.1) - 2026-01-11


### Bug Fixes

* Update label retrieval to use getFullName() for consistency ([a86187c](https://github.com/LindemannRock/craft-smartlink-manager/commit/a86187c1a824df2b751037a106c2d57a866a5881))


### Miscellaneous Chores

* Update README with enhanced multi-site support and clarify smart link fields ([9d5ace9](https://github.com/LindemannRock/craft-smartlink-manager/commit/9d5ace9d778cf8e253e7e9950c21e4c010a4de79))

## [5.15.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.14.0...v5.15.0) - 2026-01-10


### Features

* Replace custom country name retrieval with GeoHelper utility ([31ea2f3](https://github.com/LindemannRock/craft-smartlink-manager/commit/31ea2f3e1fb4490ee08a95f4071376fb359e9a7b))

## [5.14.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.13.0...v5.14.0) - 2026-01-09


### Features

* update filename format for exports and add JSON export option in analytics ([b30637e](https://github.com/LindemannRock/craft-smartlink-manager/commit/b30637e953490a47e807754992f172869fcefdf1))

## [5.13.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.12.2...v5.13.0) - 2026-01-08


### Features

* refactor permissions to use grouped nested structure with granular access control ([f506873](https://github.com/LindemannRock/craft-smartlink-manager/commit/f5068737def897c8c5c08ff5ad2c9cc639998ef5))


### Bug Fixes

* CP nav visibility and index routing for non-primary enabled sites ([f8803a6](https://github.com/LindemannRock/craft-smartlink-manager/commit/f8803a64c9d77b08c5bcc188c908bd77d1ef834c))

## [5.12.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.12.1...v5.12.2) - 2026-01-07


### Bug Fixes

* rename SmartLinksController to SmartlinksController for Linux compatibility ([d3d03bd](https://github.com/LindemannRock/craft-smartlink-manager/commit/d3d03bd087132ed31d15bfe258cd2bc2f4f092d2))

## [5.12.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.12.0...v5.12.1) - 2026-01-07


### Bug Fixes

* remove unnecessary blank lines in SmartLinksController ([d6da71c](https://github.com/LindemannRock/craft-smartlink-manager/commit/d6da71c3ad729b09e2d5e269ad00cb31af04dfd3))

## [5.12.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.11.1...v5.12.0) - 2026-01-06


### Features

* rename plugin from Smart Links to SmartLink Manager ([e87e641](https://github.com/LindemannRock/craft-smartlink-manager/commit/e87e64115d6f485f4a986485ec772bd525224cc8))
* rename plugin from Smart Links to SmartLink Manager ([0b0633a](https://github.com/LindemannRock/craft-smartlink-manager/commit/0b0633aeda093828b6db4c5c28c3e203cfe32a2b))

## [5.11.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.11.0...v5.11.1) - 2026-01-06


### Bug Fixes

* add craftcms/ecs to require-dev for enhanced development tools ([24402e3](https://github.com/LindemannRock/craft-smartlink-manager/commit/24402e3d412dcf6e818b07a4210274af5dadf2e7))

## [5.11.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.10.2...v5.11.0) - 2026-01-06


### Features

* migrate to shared base plugin ([06fe2f9](https://github.com/LindemannRock/craft-smartlink-manager/commit/06fe2f9d7fc03765c64358a09c801d48970dbf88))


### Bug Fixes

* change URL fields to text type for better data handling ([96c8087](https://github.com/LindemannRock/craft-smartlink-manager/commit/96c80871af95f9a0d494d6f9975c0841857a20fa))

## [5.10.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.10.1...v5.10.2) - 2026-01-05


### Bug Fixes

* add tab-content class to analytics sections for improved styling ([76de310](https://github.com/LindemannRock/craft-smartlink-manager/commit/76de3103e3e2c0ca8b1f796cd010fcadd23f0fef))

## [5.10.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.10.0...v5.10.1) - 2025-12-19


### Bug Fixes

* filter sites for selector to respect enabledSites setting ([0407773](https://github.com/LindemannRock/craft-smartlink-manager/commit/0407773ea8b953f712ec65ea14f5339236abd7c7))

## [5.10.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.9.5...v5.10.0) - 2025-12-19


### Features

* Add geographic, overview, and traffic devices analytics tabs ([a7e4ed7](https://github.com/LindemannRock/craft-smartlink-manager/commit/a7e4ed78ad2019924bcd2c06d77012f6e52454ba))


### Bug Fixes

* enhance cache duration settings with human-readable format and validation ([0337cd2](https://github.com/LindemannRock/craft-smartlink-manager/commit/0337cd28fd5fdd917940701a39ed156ad9497db4))
* improve country name retrieval by adding missing ISO codes and handling empty input ([dcd9388](https://github.com/LindemannRock/craft-smartlink-manager/commit/dcd938803afe79de0faf19b0a8a2ed6f08a2cc50))
* reorder default table attributes to include 'status' for better clarity ([b472235](https://github.com/LindemannRock/craft-smartlink-manager/commit/b472235bb5236c878fe8a5ae93fd3263c5b89a9e))
* update display name handling to trim whitespace and improve clarity ([cb35971](https://github.com/LindemannRock/craft-smartlink-manager/commit/cb35971e3eba8162289662755980cb02c8cd6119))

## [5.9.5](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.9.4...v5.9.5) - 2025-12-16


### Bug Fixes

* update time formatting in analytics dashboard to use locale settings ([b2ce9ee](https://github.com/LindemannRock/craft-smartlink-manager/commit/b2ce9ee520e32176d14fa861ee1873fcbdacdc66))

## [5.9.4](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.9.3...v5.9.4) - 2025-12-16


### Bug Fixes

* update redirect manager events to only include slug-change ([2e7a31f](https://github.com/LindemannRock/craft-smartlink-manager/commit/2e7a31f26562e15c6c3f8209b4dfbec957bfd4f1))

## [5.9.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.9.2...v5.9.3) - 2025-12-16


### Bug Fixes

* update QR code handling to redirect when disabled and conditionally display options ([13b8cb8](https://github.com/LindemannRock/craft-smartlink-manager/commit/13b8cb892cbafc5f84ddc5573172f62ef5a28758))

## [5.9.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.9.1...v5.9.2) - 2025-12-16


### Bug Fixes

* correct anchor tag formatting in settings layout sidebar ([6e8a8c4](https://github.com/LindemannRock/craft-smartlink-manager/commit/6e8a8c4227e63a1eea86869eba87d85d00da884e))

## [5.9.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.9.0...v5.9.1) - 2025-12-16


### Bug Fixes

* correct variable name and improve sidebar markup in settings layout ([80bf6f0](https://github.com/LindemannRock/craft-smartlink-manager/commit/80bf6f02c500d2b5a748c02e5ad2bca9793a57cf))

## [5.9.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.8.0...v5.9.0) - 2025-12-16


### Features

* add cache storage method configuration for different environments ([e23f34b](https://github.com/LindemannRock/craft-smartlink-manager/commit/e23f34b05572d80dc0036ce82571187afac239af))
* add cache storage method configuration to settings ([5f517c1](https://github.com/LindemannRock/craft-smartlink-manager/commit/5f517c12a78e9b4d76cb6b3022bfa97e0e9391f6))
* enhance analytics by including detailed link status counts and conditional cache file counting ([0f4251e](https://github.com/LindemannRock/craft-smartlink-manager/commit/0f4251e0a6cbf6beab440bb6ca2de51ba75252cf))
* enhance analytics by preserving date range on redirect and converting date/time to user's timezone ([c7fd6f8](https://github.com/LindemannRock/craft-smartlink-manager/commit/c7fd6f8bf10afdbc9ef7cb065813bbfa7bf29d85))
* enhance analytics display with number formatting and improved cache status overview ([36b5598](https://github.com/LindemannRock/craft-smartlink-manager/commit/36b5598a49e8dc87366100433e273cb1c32a6d1a))
* implement cache storage method selection and handling for Redis and file systems ([1fc4b36](https://github.com/LindemannRock/craft-smartlink-manager/commit/1fc4b3696872927aa5ace3c25e5e238ab36cb16a))


### Bug Fixes

* update Redis cache display by removing redundant text and adjusting styles ([b9fbb45](https://github.com/LindemannRock/craft-smartlink-manager/commit/b9fbb459d34c41da3f02dd49cfdd132fc1813f67))

## [5.8.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.7.2...v5.8.0) - 2025-12-03


### Features

* add docTitle variable to enhance page titles in CP layouts ([6e5434b](https://github.com/LindemannRock/craft-smartlink-manager/commit/6e5434b57a7942c5c51186b345d79fd73310e59c))
* add Info Box component for displaying informational notices ([ea8f1be](https://github.com/LindemannRock/craft-smartlink-manager/commit/ea8f1be456a887992e78a98ce5c6478cf840f041))
* update analytics display to show top 20 links and recent interactions ([a5a9089](https://github.com/LindemannRock/craft-smartlink-manager/commit/a5a9089bdfc97be865bcc433151f9da84f4799d4))


### Bug Fixes

* improve site name retrieval in AnalyticsService for better accuracy ([b5640dc](https://github.com/LindemannRock/craft-smartlink-manager/commit/b5640dc398bcd2c57ad1b831f3c0b8fd2095606a))


### Miscellaneous Chores

* add [@since](https://github.com/since) 1.0.0 annotations to various files for version tracking ([4f0373c](https://github.com/LindemannRock/craft-smartlink-manager/commit/4f0373cc702ff2c5c7ef54d3776a9a5d6a98f8c0))

## [5.7.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.7.1...v5.7.2) - 2025-11-23


### Bug Fixes

* date range parameter for getRecentClicks method and update template usage ([aae76ad](https://github.com/LindemannRock/craft-smartlink-manager/commit/aae76ad478c187342b9371ccbb05b6cc87b5784a))

## [5.7.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.7.0...v5.7.1) - 2025-11-23


### Bug Fixes

* 404 handling through Redirect Manager integration ([9d9c233](https://github.com/LindemannRock/craft-smartlink-manager/commit/9d9c233748d436a210a719dfad4504870f632b56))

## [5.7.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.6.2...v5.7.0) - 2025-11-23


### Features

* **analytics:** add default location settings for local development ([f719cd1](https://github.com/LindemannRock/craft-smartlink-manager/commit/f719cd1984d98a25f649d55782d6e3016609134a))


### Bug Fixes

* **docs:** clarify cache duration and detection method descriptions ([e66285b](https://github.com/LindemannRock/craft-smartlink-manager/commit/e66285b0200774208042dd1bd7d967f7b8490625))

## [5.6.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.6.1...v5.6.2) - 2025-11-15


### Miscellaneous Chores

* **license:** add MIT License file ([e4962e1](https://github.com/LindemannRock/craft-smartlink-manager/commit/e4962e1c4deb48d9b0085d7e6699f4c00b8e0515))

## [5.6.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.6.0...v5.6.1) - 2025-11-14


### Bug Fixes

* **analytics:** improve site name display for clicks by checking site ID ([d27ce51](https://github.com/LindemannRock/craft-smartlink-manager/commit/d27ce511301939b2981f1511bcfa8d34428ce372))

## [5.6.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.5.3...v5.6.0) - 2025-11-14


### Features

* **integrations:** add option to handle expired smart links in redirect manager settings ([cf7aaf3](https://github.com/LindemannRock/craft-smartlink-manager/commit/cf7aaf388eada6ee86903af540cdec3291ed7c35))
* **smartlinks:** add copy URL functionality for smart link redirect ([f43f76e](https://github.com/LindemannRock/craft-smartlink-manager/commit/f43f76e437b75df0301a2faa9cb010149a3eae24))
* **smartlinks:** enhance site context handling for smart links and add validation for enabled sites ([30dd959](https://github.com/LindemannRock/craft-smartlink-manager/commit/30dd9590a5c9e33e96ede05ee0c18501883874b3))


### Bug Fixes

* **migrations:** add redirect manager events field to smartlinks settings ([86779fb](https://github.com/LindemannRock/craft-smartlink-manager/commit/86779fbb4b9063189b778e18ddef009349c82b16))

## [5.5.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.5.2...v5.5.3) - 2025-11-11


### Bug Fixes

* **ip-salt-error:** enhance error message with copyable commands for generating IP hash salt ([b19129c](https://github.com/LindemannRock/craft-smartlink-manager/commit/b19129c5b18b6110d68b7664caeba71e5ce9f243))

## [5.5.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.5.1...v5.5.2) - 2025-11-11


### Bug Fixes

* **qrPrefix:** Update QR code URL prefix to support nested patterns ([401a642](https://github.com/LindemannRock/craft-smartlink-manager/commit/401a642ed15a60f225221d9626b1d6fb45a0f2f3))

## [5.5.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.5.0...v5.5.1) - 2025-11-10


### Bug Fixes

* **analytics:** Update export link handling and streamline export functionality ([bcf960b](https://github.com/LindemannRock/craft-smartlink-manager/commit/bcf960bb209c49f95297ce9b2410844d8c423f8e))

## [5.5.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.4.1...v5.5.0) - 2025-11-10


### Features

* **SEOMaticIntegration:** Enhance QR Code and Redirect Templates with SEOmatic Integration ([2fb9fdf](https://github.com/LindemannRock/craft-smartlink-manager/commit/2fb9fdf9e4f832bac3ae4e131e06dcf2230750f4))

## [5.4.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.4.0...v5.4.1) - 2025-11-07


### Bug Fixes

* CleanupAnalyticsJob with next run time calculation and display ([ff1beb4](https://github.com/LindemannRock/craft-smartlink-manager/commit/ff1beb4d264d5ccc5283feee2af7e9eb9262ecf4))

## [5.4.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.3.3...v5.4.0) - 2025-11-06


### Features

* Add Redirect Manager integration with centralized redirect handling ([d345dcc](https://github.com/LindemannRock/craft-smartlink-manager/commit/d345dcc1a10cec478f8a72e0588798d2524afc60))
* enhance settings management with new integration handling and improved save logic ([98b9c3e](https://github.com/LindemannRock/craft-smartlink-manager/commit/98b9c3ec417721a16fe484c5580246481ce9bdc5))


### Bug Fixes

* add comprehensive documentation and configuration options for Smart Links plugin ([fc7b0ca](https://github.com/LindemannRock/craft-smartlink-manager/commit/fc7b0cad635fc05858e5873203ce70173ec7237c))
* integration status display and rename Redirect settings to Behavior ([3566537](https://github.com/LindemannRock/craft-smartlink-manager/commit/356653756cfc2aec0b916555f12bbccc4db7a403))
* SEOmatic integration display with dynamic plugin name and updated description ([c73c8b5](https://github.com/LindemannRock/craft-smartlink-manager/commit/c73c8b58a2e1907af0fb37f00c1d90d4c7714329))

## [5.3.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.3.2...v5.3.3) - 2025-10-26


### Bug Fixes

* reset session warning when devMode is enabled to allow re-display of warnings ([3c11269](https://github.com/LindemannRock/craft-smartlink-manager/commit/3c11269e321e298296b81b88c39287351b67e46c))

## [5.3.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.3.1...v5.3.2) - 2025-10-26


### Bug Fixes

* improve configuration file structure for better readability and organization ([d1deaa2](https://github.com/LindemannRock/craft-smartlink-manager/commit/d1deaa2c1555c8b556ea7a70f0ea23795661737c))
* reorganize configuration settings for clarity and maintainability ([f98f534](https://github.com/LindemannRock/craft-smartlink-manager/commit/f98f534a64f212630f0306fa0f3d8aa055382751))

## [5.3.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.3.0...v5.3.1) - 2025-10-26


### Bug Fixes

* update QR code preview width to max-width for better responsiveness ([56140ac](https://github.com/LindemannRock/craft-smartlink-manager/commit/56140ac846407e3638b36f9ea4c2aff6889fda4e))

## [5.3.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.2.0...v5.3.0) - 2025-10-26


### Features

* add dashboard widgets, per-link analytics toggle, and worldwide location support ([9447bb5](https://github.com/LindemannRock/craft-smartlink-manager/commit/9447bb5ad04e68aa764c5f97887835819d65cbc7))
* enhance analytics cleanup scheduling and UI integration ([08ac107](https://github.com/LindemannRock/craft-smartlink-manager/commit/08ac107a79b04e578108b350c59c9d4cd08526d7))
* enhance analytics templates and services with geo detection settings and improved data handling ([7d2485d](https://github.com/LindemannRock/craft-smartlink-manager/commit/7d2485d9723f41ddd418613e3f6c5d77e2025597))
* enhance QR code functionality with new methods and improved color handling ([51e25b4](https://github.com/LindemannRock/craft-smartlink-manager/commit/51e25b4a0a4ade16d26205bf89ab5bbd307893b9))
* enhance templates with dynamic plugin name usage for better localization ([e347d59](https://github.com/LindemannRock/craft-smartlink-manager/commit/e347d59e7ac4a19d11202e7f07b02ee44ca3bc4a))
* implement logging improvements across various components using LoggingTrait ([bde1785](https://github.com/LindemannRock/craft-smartlink-manager/commit/bde17852dab9bdb76262761d270b7cb980f3eaf9))
* update analytics templates to display site names and improve data presentation ([25e631d](https://github.com/LindemannRock/craft-smartlink-manager/commit/25e631d4117cf440727c3f6aec275bca5a51639e))
* update QR code settings to support inheritance and null values for colors ([137b5c1](https://github.com/LindemannRock/craft-smartlink-manager/commit/137b5c12c438fcedd1272e156573c699accb38fb))


### Bug Fixes

* Handle missing IP hash salt gracefully in analytics tracking ([7170942](https://github.com/LindemannRock/craft-smartlink-manager/commit/71709424411a3c5ca8d3c1aae91e62ba6b2f2969))
* simplify utility page and improve settings ([262d595](https://github.com/LindemannRock/craft-smartlink-manager/commit/262d5959de4d339d87365b1dbd05083fcb6dc757))
* update QR code preview dimensions and adjust padding for improved layout ([1e41165](https://github.com/LindemannRock/craft-smartlink-manager/commit/1e411652bca56c5fa5bf1ad60cde1db297aebf70))
* update subnav label to a static value for clarity ([7ee4682](https://github.com/LindemannRock/craft-smartlink-manager/commit/7ee468264c4f986e3427ca6222cb6efba81a4913))

## [5.2.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.1.0...v5.2.0) - 2025-10-22


### Features

* Add itemsPerPage setting to plugin configuration ([94f0549](https://github.com/LindemannRock/craft-smartlink-manager/commit/94f0549190da9f5664fb1196504fedb861c7944b))


### Miscellaneous Chores

* Remove backup template for smart links index ([68a5f57](https://github.com/LindemannRock/craft-smartlink-manager/commit/68a5f5757796c5d6e9a2c70f45971adb61e02f46))

## [5.1.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.0.1...v5.1.0) - 2025-10-22


### Features

* Add IP privacy protection with salted hashing and optional anonymization ([e81774c](https://github.com/LindemannRock/craft-smartlink-manager/commit/e81774cd42d27c642fee37866dd798dfe9ec8092))


### Bug Fixes

* Improve IP salt validation and update to App::env() pattern ([70d3858](https://github.com/LindemannRock/craft-smartlink-manager/commit/70d3858ef318dfc0edadf0cf57eea407bb55cbf9))

## [5.0.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v5.0.0...v5.0.1) - 2025-10-20


### Miscellaneous Chores

* update logging library dependency to version 5.0 and enhance README with additional badges ([ca3e21d](https://github.com/LindemannRock/craft-smartlink-manager/commit/ca3e21db208577b6789164b56eeb2c2b72b53368))

## [5.0.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.24.0...v5.0.0) - 2025-10-20


### Miscellaneous Chores

* bump version scheme to match Craft 5 ([447ef00](https://github.com/LindemannRock/craft-smartlink-manager/commit/447ef00dc7bdbeb1fdb757e7cdba1d4434600307))

## [1.24.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.23.0...v1.24.0) - 2025-10-17


### Features

* Use dynamic plugin name from settings for logging configuration ([081a9a0](https://github.com/LindemannRock/craft-smartlink-manager/commit/081a9a0185b90ffe967028a4e55499b461ea3bf2))

## [1.23.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.22.1...v1.23.0) - 2025-10-17


### Features

* Add dynamic plugin name support for complete rebranding ([fbbadd1](https://github.com/LindemannRock/craft-smartlink-manager/commit/fbbadd111d102613d72a37ac5e6063e93785bcd3))
* add SEOmatic integration for client-side analytics tracking ([56d9b17](https://github.com/LindemannRock/craft-smartlink-manager/commit/56d9b1709eb8e443bab1cefa2f69fdd73bc99922))

## [Unreleased]

### Features

* **integrations:** add SEOmatic integration for pushing events to Google Tag Manager data layer
  - New modular integration architecture at `/src/integrations/`
  - SEOmatic plugin detection and status checking
  - Push Smart Links click events to GTM/Google Analytics via SEOmatic
  - Configurable event types (redirect, button_click, qr_scan)
  - Customizable event prefix for GTM event names
  - Comprehensive event data including device, platform, geographic, and source tracking
  - Settings UI in Analytics page for easy configuration
  - Zero performance impact when disabled or SEOmatic not installed
  - Fully documented with README section and GTM trigger examples

## [1.22.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.22.0...v1.22.1) - 2025-10-16


### Bug Fixes

* update installation instructions for Composer and DDEV ([e544109](https://github.com/LindemannRock/craft-smartlink-manager/commit/e5441096ee51895df0d91dc19e2b194e73cac03f))

## [1.22.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.21.0...v1.22.0) - 2025-10-16


### Features

* **dependencies:** add lindemannrock/craft-logging-library as a requirement ([93338df](https://github.com/LindemannRock/craft-smartlink-manager/commit/93338df51294a2ddd23a11b81ff01728e49a0183))

## [1.21.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.20.0...v1.21.0) - 2025-10-16


### Features

* **logging:** add detailed logging configuration and documentation ([be6f11a](https://github.com/LindemannRock/craft-smartlink-manager/commit/be6f11a18ab8705578119abebef941158711a327))

## [1.20.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.19.4...v1.20.0) - 2025-10-16


### Features

* integrate LindemannRock Logging Library with structured PSR-3 logging across all controllers and services ([3cd09c5](https://github.com/LindemannRock/craft-smartlink-manager/commit/3cd09c59e752ddd052740c968c14a008d90117f5))

## [1.19.4](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.19.3...v1.19.4) - 2025-10-02


### Bug Fixes

* remove random salt from IP hashing to accurately count unique visitors ([02f1c8b](https://github.com/LindemannRock/craft-smartlink-manager/commit/02f1c8b80f8cf23eec3fe25200ee50b0d8a341ec))

## [1.19.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.19.2...v1.19.3) - 2025-10-02


### Bug Fixes

* remove clicks column references and resolve duplicate analytics entries ([78b933a](https://github.com/LindemannRock/craft-smartlink-manager/commit/78b933a2cae7c78bb30e1697e4e61d6823c09600))

## [1.19.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.19.1...v1.19.2) - 2025-10-02


### Bug Fixes

* handle NULL and incorrect platform values in analytics chart and cleanup ([4cf21be](https://github.com/LindemannRock/craft-smartlink-manager/commit/4cf21be8971d5ba7f010fc96cd708cbb97729ad3))

## [1.19.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.19.0...v1.19.1) - 2025-10-02


### Features

* add checkbox group for enabling Smart Links on specific sites ([a0d6f85](https://github.com/LindemannRock/craft-smartlink-manager/commit/a0d6f8586d7135625128b61857bc50d52abcd46d))
* add configurable URL prefixes for smart links and QR codes ([f7239b2](https://github.com/LindemannRock/craft-smartlink-manager/commit/f7239b2f47d3e3329c1d0bc4dc181e69eb033b4d))
* add CSRF token refresh for cached pages and fix metadata serialization ([c22c2b1](https://github.com/LindemannRock/craft-smartlink-manager/commit/c22c2b138e3c93382621cb7f1fcaaf9999a4c898))
* add custom QR code template settings and update related translations ([c362642](https://github.com/LindemannRock/craft-smartlink-manager/commit/c362642eb71a064e27da7cbc360225efe100ae3e))
* add customizable URL prefixes and templates for smart links and QR codes ([eff264d](https://github.com/LindemannRock/craft-smartlink-manager/commit/eff264d7cc39d6d81d622f1628978a6d261ef28f))
* add enabledSites property to Settings model for site-specific Smart Links configuration ([828b105](https://github.com/LindemannRock/craft-smartlink-manager/commit/828b105f4fc2335edec9227be4b0a81198233e31))
* Add Field Layout support to Smart Links element type ([7b77015](https://github.com/LindemannRock/craft-smartlink-manager/commit/7b77015311250dd08af76b7069c8bb3e0d8377eb))
* Add field layout support with project config sync ([21e0ba8](https://github.com/LindemannRock/craft-smartlink-manager/commit/21e0ba8551bd5a7c58e603e93db3651cadcac3cc))
* Add interaction type breakdown to Performance card ([9c47423](https://github.com/LindemannRock/craft-smartlink-manager/commit/9c47423dc73360e24710ff79fcf001badf0d5de9))
* add multi-site management and site selection configuration for Smart Links ([304ebc1](https://github.com/LindemannRock/craft-smartlink-manager/commit/304ebc1470760ad2e8e7f66d11996358bc81f279))
* add plugin credit component to settings and analytics templates ([c22cf96](https://github.com/LindemannRock/craft-smartlink-manager/commit/c22cf96fde791c79b1e650964985cf44f8beeba6))
* add QR code cache busting setting to fix tracking with CDN caching ([72eac94](https://github.com/LindemannRock/craft-smartlink-manager/commit/72eac947123e427262617346103543810347fb4d))
* Add read-only mode for Smart Links settings when allowAdminChanges is disabled ([a9ad703](https://github.com/LindemannRock/craft-smartlink-manager/commit/a9ad70344ceaf8b304b848de739600a2d0d00e90))
* add site settings and default settings row to smartlinks_settings table ([c143d41](https://github.com/LindemannRock/craft-smartlink-manager/commit/c143d41a1fb7d5b2cd0c2d8deb254284a5bff4e2))
* add Smart Links utility template with link statistics and recent analytics ([acf62c7](https://github.com/LindemannRock/craft-smartlink-manager/commit/acf62c7ad344275381fdce7cfbefa74b8f674591))
* enhance CSRF token response with device detection information ([5af440b](https://github.com/LindemannRock/craft-smartlink-manager/commit/5af440ba912c25b3e97df877cf8f60de1747af26))
* enhance README with additional features for image management and landing page customization ([8162b36](https://github.com/LindemannRock/craft-smartlink-manager/commit/8162b36ffec42db3b9701d2cf6dd96cf92f9617f))
* enhance settings handling with additional debug logging and auto-setting for qrLogoVolumeUid ([a3b7d71](https://github.com/LindemannRock/craft-smartlink-manager/commit/a3b7d7112493de5c0c56a27c29914bf02c87768a))
* enhance settings UI with URL and template configuration options for smart links and QR codes ([239219d](https://github.com/LindemannRock/craft-smartlink-manager/commit/239219d1c4449067f558148b5bab2d1ca0ae7d88))
* implement site-specific Smart Links functionality and enable site selection in templates ([6c87105](https://github.com/LindemannRock/craft-smartlink-manager/commit/6c871052fcfa89f39611b97ed62c4bd2d1a04d60))
* Improve analytics data management and platform display ([d60def7](https://github.com/LindemannRock/craft-smartlink-manager/commit/d60def7a5fa4014e6ed9a201e251bedc28879c4f))
* initial Smart Links plugin implementation ([6b5c0ed](https://github.com/LindemannRock/craft-smartlink-manager/commit/6b5c0ed5911f8ecdb803cb0c76395fdce7bb03ef))
* refactor analytics tracking to client-side JavaScript for CDN compatibility ([edfd7a9](https://github.com/LindemannRock/craft-smartlink-manager/commit/edfd7a91bccb7bacc0caeba9ea805e59c2b3cf42))
* Register project config event handlers and save field layout UID ([3490026](https://github.com/LindemannRock/craft-smartlink-manager/commit/34900265fa6609fd8fbc092d67fa53100dab01dc))
* remove redundant enabled and clicks columns from smartlinks table ([ec79d43](https://github.com/LindemannRock/craft-smartlink-manager/commit/ec79d43e4a0b28e4415150a3d6297cdbbe4c069e))
* update caching strategy in RedirectController to vary by device type ([9bb8e4b](https://github.com/LindemannRock/craft-smartlink-manager/commit/9bb8e4bd881509e72fb5f8f60f2c8d9726ddfbc1))
* update README and migration for site settings in Smart Links ([c309b1b](https://github.com/LindemannRock/craft-smartlink-manager/commit/c309b1b98e1a00b75f09c039b6054c736e0ed1b5))


### Bug Fixes

* enabled status requiring two saves to work ([19a7723](https://github.com/LindemannRock/craft-smartlink-manager/commit/19a77233e4ce6add702e903c453217b4d0392fd5))
* enabled status requiring two saves to work ([1106a02](https://github.com/LindemannRock/craft-smartlink-manager/commit/1106a028603c6c0886800ad78cc0822ba66f3b2f))
* force new release for enabled status fix ([202e1fd](https://github.com/LindemannRock/craft-smartlink-manager/commit/202e1fdb4e15ad96dd56ad261ec57c0b13ff9c17))
* handle empty QR logo and image IDs in SmartLinksController ([d9a7e65](https://github.com/LindemannRock/craft-smartlink-manager/commit/d9a7e65055ca27534f382ad29aec7a95eeaa10e7))
* improve description in CleanupAnalyticsJob and format .gitignore entries ([3a58cbc](https://github.com/LindemannRock/craft-smartlink-manager/commit/3a58cbc9cd5403b2413e9a644ec7b7026baab72f))
* improve tracking and analytics display ([d94701c](https://github.com/LindemannRock/craft-smartlink-manager/commit/d94701c5290c2323bc811a7b1acdf0fd5a8a6f48))
* make redirects truly cache-safe by moving URL selection to client-side ([bdbfa15](https://github.com/LindemannRock/craft-smartlink-manager/commit/bdbfa15bacdaf5484602b10e623f935420c509d9))
* multi-site analytics tracking ([493bbc4](https://github.com/LindemannRock/craft-smartlink-manager/commit/493bbc427bca5b0ba4e4575f88c4d98ef1405ac9))
* Preserve QR source parameter and display destination URLs in analytics ([a579481](https://github.com/LindemannRock/craft-smartlink-manager/commit/a579481cb2fc65772a47fc380405b8c106527f78))
* remove development backups and IDE files ([f078fdb](https://github.com/LindemannRock/craft-smartlink-manager/commit/f078fdb024b40398b2ad93c9d9499ffc9172a021))
* replace sendBeacon with fetch POST for CDN compatibility ([71a62dd](https://github.com/LindemannRock/craft-smartlink-manager/commit/71a62dd917f1a1d8ec8d4b9bf97b8ac11708af59))
* Show read-only notice only on Field Layout settings page ([049d7ca](https://github.com/LindemannRock/craft-smartlink-manager/commit/049d7ca021d451ccf7756a1e06af4c4b73949924))
* smart link tracking to work with static page caching ([1fb2774](https://github.com/LindemannRock/craft-smartlink-manager/commit/1fb2774df9761bd8b8c5c7aaad9cf925ed969add))
* Smart Links database schema to match working installation ([03fe1dd](https://github.com/LindemannRock/craft-smartlink-manager/commit/03fe1dd45e8985bafe8996f3b38dde2d01740057))
* trigger release for enabled status fix ([3daded7](https://github.com/LindemannRock/craft-smartlink-manager/commit/3daded757027584bfc2a855fddd6e88f239a650a))
* update copyright notice in LICENSE file ([3a2531c](https://github.com/LindemannRock/craft-smartlink-manager/commit/3a2531cd2086d5dddc2e7a16905ed3ae6fa35f05))
* update device detection method in RedirectController ([198fc1a](https://github.com/LindemannRock/craft-smartlink-manager/commit/198fc1acadd5a050052b2c1ca8db9343bfea914e))
* update device detection method in RedirectController ([3e7fb1a](https://github.com/LindemannRock/craft-smartlink-manager/commit/3e7fb1abcfd76bbbbecd9fb4bfca2706edbf47c9))
* update displayName method to return plugin name and rename iconPath to icon ([aca60a0](https://github.com/LindemannRock/craft-smartlink-manager/commit/aca60a06bc689820a2d407270541e1c4222d5853))
* update instruction for custom redirect template field ([de0a299](https://github.com/LindemannRock/craft-smartlink-manager/commit/de0a299fd959ff56f2f8a48357e0e3424455548f))
* update PHP requirement from ^8.0.2 to ^8.2 in composer.json ([29d375d](https://github.com/LindemannRock/craft-smartlink-manager/commit/29d375d857f2f3eb9277318c24150ac3034e1120))
* update repository links in README and composer.json to reflect new naming ([a239296](https://github.com/LindemannRock/craft-smartlink-manager/commit/a239296fbe4e9cc70bd86863bd89fbcec3031043))
* update requirements in README for clarity and consistency ([a17ca25](https://github.com/LindemannRock/craft-smartlink-manager/commit/a17ca2501f162c2c60df0f82449f142f5337d7e3))
* update site selection logic in multi-site configuration ([d2bd97b](https://github.com/LindemannRock/craft-smartlink-manager/commit/d2bd97baae4bd6f865f9da53621e581f12e36cca))
* Update URL assignment to check both redirectUrl and buttonUrl formats ([832f196](https://github.com/LindemannRock/craft-smartlink-manager/commit/832f1962242a6be8ac206f21e5d27ea8b1f212bd))
* use action URLs for tracking endpoints to bypass CDN caching ([67fb674](https://github.com/LindemannRock/craft-smartlink-manager/commit/67fb674273cd8649e817fb45a20ba7d4e765bac4))
* use action URLs for tracking endpoints to bypass CDN caching ([44ba917](https://github.com/LindemannRock/craft-smartlink-manager/commit/44ba917e05622ac04902e6ac4426bccbf675e207))
* use array_key_exists for attribute checks in settings configuration ([31e8b40](https://github.com/LindemannRock/craft-smartlink-manager/commit/31e8b40191b9c7f1d689e86e97a10f26f401a347))
* wait for tracking to complete before redirect ([4400b5e](https://github.com/LindemannRock/craft-smartlink-manager/commit/4400b5e7196541cb65ceaa86b40bbc570594be60))


### Miscellaneous Chores

* **main:** release 1.0.1 ([294ae46](https://github.com/LindemannRock/craft-smartlink-manager/commit/294ae468ee6b64da59a31f57a0e0f572c6ced2f3))
* **main:** release 1.0.1 ([9299d1f](https://github.com/LindemannRock/craft-smartlink-manager/commit/9299d1f2373367d9de5c484e1874c6f4d3a77076))
* **main:** release 1.0.2 ([7698cc1](https://github.com/LindemannRock/craft-smartlink-manager/commit/7698cc1f5db443f55e204739cf02145a04d5c56e))
* **main:** release 1.0.2 ([44a53cb](https://github.com/LindemannRock/craft-smartlink-manager/commit/44a53cbe9fc5e56b938294837e08ef425816faa4))
* **main:** release 1.0.3 ([84b001d](https://github.com/LindemannRock/craft-smartlink-manager/commit/84b001df4b9e3286e6e054a6a879cd7c9cd6c0b4))
* **main:** release 1.0.3 ([e9bb3d7](https://github.com/LindemannRock/craft-smartlink-manager/commit/e9bb3d7c7e255cacb98034bc13bdb4b5bf59df06))
* **main:** release 1.0.4 ([4f9d3d4](https://github.com/LindemannRock/craft-smartlink-manager/commit/4f9d3d4f8bb94c35e0977b2db867014887b974ed))
* **main:** release 1.0.4 ([4152201](https://github.com/LindemannRock/craft-smartlink-manager/commit/415220154477e18f4c3520099f56e2f1896fc0ff))
* **main:** release 1.1.0 ([36ec264](https://github.com/LindemannRock/craft-smartlink-manager/commit/36ec26487148541cdd81f3f7fbe5209ff8864200))
* **main:** release 1.1.0 ([907bfc8](https://github.com/LindemannRock/craft-smartlink-manager/commit/907bfc8df2257952af0871df00978895a8075f2e))
* **main:** release 1.10.0 ([48b4cb4](https://github.com/LindemannRock/craft-smartlink-manager/commit/48b4cb498e4ad66c568b4a0882f4c2ec997e8e82))
* **main:** release 1.10.0 ([7fd4dab](https://github.com/LindemannRock/craft-smartlink-manager/commit/7fd4dab5128b9b1eff869a483adc4a103ed7f718))
* **main:** release 1.11.0 ([4233d87](https://github.com/LindemannRock/craft-smartlink-manager/commit/4233d87e96e02cd4d37c64a7db0ee3dee8a4da28))
* **main:** release 1.11.0 ([3323a4c](https://github.com/LindemannRock/craft-smartlink-manager/commit/3323a4c57f77e038edae7b2bfd221931c3d99df7))
* **main:** release 1.12.0 ([0d75f44](https://github.com/LindemannRock/craft-smartlink-manager/commit/0d75f44e89b7a3948193d6aab9b178368624b1d2))
* **main:** release 1.12.0 ([49108e6](https://github.com/LindemannRock/craft-smartlink-manager/commit/49108e6c53cf9500c7d031fd0a5321634307517a))
* **main:** release 1.13.0 ([1f3fa72](https://github.com/LindemannRock/craft-smartlink-manager/commit/1f3fa72591d48d84f49490d3024aff0bf1f12036))
* **main:** release 1.13.0 ([4eeff48](https://github.com/LindemannRock/craft-smartlink-manager/commit/4eeff48d0aab2fa264c231833b49f4d8b2a4d503))
* **main:** release 1.13.1 ([0da4182](https://github.com/LindemannRock/craft-smartlink-manager/commit/0da4182d892a93c1160dd3f8d35eb6de9d9cb28c))
* **main:** release 1.13.1 ([2d41b6d](https://github.com/LindemannRock/craft-smartlink-manager/commit/2d41b6d24d404381ce6ab71fcb116127ac04a9d2))
* **main:** release 1.13.2 ([e124691](https://github.com/LindemannRock/craft-smartlink-manager/commit/e12469170ae5d01928ac00c1b075580a76889e66))
* **main:** release 1.13.2 ([edbeb22](https://github.com/LindemannRock/craft-smartlink-manager/commit/edbeb22eee9661710a7f02e173980dbce31c2261))
* **main:** release 1.13.3 ([aa3f90b](https://github.com/LindemannRock/craft-smartlink-manager/commit/aa3f90b235292f3173b516a0b3e7d06f21052df1))
* **main:** release 1.13.3 ([29974bd](https://github.com/LindemannRock/craft-smartlink-manager/commit/29974bd29bf2abff9d02be8e529ec433100f2222))
* **main:** release 1.13.4 ([bb5e398](https://github.com/LindemannRock/craft-smartlink-manager/commit/bb5e398ebb09b46952f8070b267604fd67c1a116))
* **main:** release 1.13.4 ([6e2dfb6](https://github.com/LindemannRock/craft-smartlink-manager/commit/6e2dfb69148f756065f1c6fbaaaeee3d7dc948c0))
* **main:** release 1.13.5 ([a966b73](https://github.com/LindemannRock/craft-smartlink-manager/commit/a966b7340446430f43b2b999afab67ab7f35c0a2))
* **main:** release 1.13.5 ([9efea73](https://github.com/LindemannRock/craft-smartlink-manager/commit/9efea733d4b0009e7f08983d8866465247bed9cd))
* **main:** release 1.13.6 ([d9b2dc1](https://github.com/LindemannRock/craft-smartlink-manager/commit/d9b2dc151d30ee7ba80cf61106247092913438a5))
* **main:** release 1.13.6 ([3fe3b4d](https://github.com/LindemannRock/craft-smartlink-manager/commit/3fe3b4daf4261aa89da31b944c1b15172320a915))
* **main:** release 1.13.7 ([b910c04](https://github.com/LindemannRock/craft-smartlink-manager/commit/b910c041379e49ac4766402e274686e5be48cd0e))
* **main:** release 1.13.7 ([a5b2056](https://github.com/LindemannRock/craft-smartlink-manager/commit/a5b2056e630d374209c259f2740819a013df2f6e))
* **main:** release 1.14.0 ([2991ea6](https://github.com/LindemannRock/craft-smartlink-manager/commit/2991ea65bfe523625c6f85b5068cf1a28c7a6bf8))
* **main:** release 1.14.0 ([589895a](https://github.com/LindemannRock/craft-smartlink-manager/commit/589895a107e355f716706c1c44d86a2eada6b8e9))
* **main:** release 1.15.0 ([74a6b32](https://github.com/LindemannRock/craft-smartlink-manager/commit/74a6b32dddb535f1f30e5d4ffe07471411154a2d))
* **main:** release 1.15.0 ([54507de](https://github.com/LindemannRock/craft-smartlink-manager/commit/54507de8b39d633624fb456451b2a3d381984cc6))
* **main:** release 1.16.0 ([1c924d1](https://github.com/LindemannRock/craft-smartlink-manager/commit/1c924d19e238129c0aed561a3d70fc7996cc3bd5))
* **main:** release 1.16.0 ([eac4aff](https://github.com/LindemannRock/craft-smartlink-manager/commit/eac4affe3c196b79afe57e439b4f9bfeaa2e49e3))
* **main:** release 1.17.0 ([324aa36](https://github.com/LindemannRock/craft-smartlink-manager/commit/324aa36d79f49664e7ea3d3a75d5508bd21ca2d9))
* **main:** release 1.17.0 ([ddde5ac](https://github.com/LindemannRock/craft-smartlink-manager/commit/ddde5ace8e7020aa85ae255c157941726b4a7153))
* **main:** release 1.17.1 ([67a60e3](https://github.com/LindemannRock/craft-smartlink-manager/commit/67a60e373ac619bad24e06c2e78a1e373112f14e))
* **main:** release 1.17.1 ([dd39b37](https://github.com/LindemannRock/craft-smartlink-manager/commit/dd39b374c2b34c0c162136228a32d75a4321d0be))
* **main:** release 1.17.2 ([ccb27f5](https://github.com/LindemannRock/craft-smartlink-manager/commit/ccb27f5e5cfe53ad968a8d439ece24812032db57))
* **main:** release 1.17.2 ([5ad99b1](https://github.com/LindemannRock/craft-smartlink-manager/commit/5ad99b1fae773de22607b4a70ac347481da98cc6))
* **main:** release 1.18.0 ([26e14d3](https://github.com/LindemannRock/craft-smartlink-manager/commit/26e14d39ed9442ddf9501d4f9aca175cf43cdf76))
* **main:** release 1.18.0 ([a26a6ba](https://github.com/LindemannRock/craft-smartlink-manager/commit/a26a6baef33dd7dfe88eb5426d8f5cf2ac0cf39d))
* **main:** release 1.19.0 ([f48d24a](https://github.com/LindemannRock/craft-smartlink-manager/commit/f48d24a9dfb9f2df59441c348c438b4e8d755340))
* **main:** release 1.19.0 ([d740cc7](https://github.com/LindemannRock/craft-smartlink-manager/commit/d740cc78e5821fb9a3a4ab0cfb79458e67388890))
* **main:** release 1.2.0 ([5ab969b](https://github.com/LindemannRock/craft-smartlink-manager/commit/5ab969b09a24f9ed2d534211227465eaba12536a))
* **main:** release 1.2.0 ([9a71da0](https://github.com/LindemannRock/craft-smartlink-manager/commit/9a71da0b3f1079a5421ce36b2282efa1c7a959c3))
* **main:** release 1.2.1 ([160cab5](https://github.com/LindemannRock/craft-smartlink-manager/commit/160cab500248ca727a8bf5df52eeafed4fb23858))
* **main:** release 1.2.1 ([8c08a56](https://github.com/LindemannRock/craft-smartlink-manager/commit/8c08a565b6d43190490d79be65ba69c8ba030bc2))
* **main:** release 1.2.2 ([665d1bf](https://github.com/LindemannRock/craft-smartlink-manager/commit/665d1bf7efec85cba32fdf9efec9e7c3fcd1df7e))
* **main:** release 1.2.2 ([bc6edd6](https://github.com/LindemannRock/craft-smartlink-manager/commit/bc6edd6b93ed78c9002791c5041dd84f1ec8339b))
* **main:** release 1.3.0 ([05f7bd0](https://github.com/LindemannRock/craft-smartlink-manager/commit/05f7bd0346b2d86db88aa592f972b055e74a0401))
* **main:** release 1.3.0 ([c2e627f](https://github.com/LindemannRock/craft-smartlink-manager/commit/c2e627fe2729fec4afcd2626721c810ff2362844))
* **main:** release 1.4.0 ([5c6aaad](https://github.com/LindemannRock/craft-smartlink-manager/commit/5c6aaad5a83c2e3e2ea0e2340a306782d9ed1039))
* **main:** release 1.4.0 ([faafc82](https://github.com/LindemannRock/craft-smartlink-manager/commit/faafc82f62bcf989ff35f19c4ab338ca646f266d))
* **main:** release 1.4.1 ([c3aacb9](https://github.com/LindemannRock/craft-smartlink-manager/commit/c3aacb94caed580a8debd0f9c3446f40ee8f20c6))
* **main:** release 1.4.1 ([c46249d](https://github.com/LindemannRock/craft-smartlink-manager/commit/c46249dd34971b47900f18ddb917f878d8d0496d))
* **main:** release 1.4.2 ([1fa1a6a](https://github.com/LindemannRock/craft-smartlink-manager/commit/1fa1a6a90c2a97f1ebf329495f62cb86a143b4f0))
* **main:** release 1.4.2 ([3091864](https://github.com/LindemannRock/craft-smartlink-manager/commit/3091864ed0c199c18e8b6ef4bdcf4d992f885438))
* **main:** release 1.5.0 ([c9951aa](https://github.com/LindemannRock/craft-smartlink-manager/commit/c9951aa43bcae7a3ff5fec52df712e4a547a8b8c))
* **main:** release 1.5.0 ([2b877b6](https://github.com/LindemannRock/craft-smartlink-manager/commit/2b877b61036631af2e9231c22bd96833a0e72120))
* **main:** release 1.6.0 ([e43f2bf](https://github.com/LindemannRock/craft-smartlink-manager/commit/e43f2bffb4e48e051c61e66169cedb9d5d548b19))
* **main:** release 1.6.0 ([10a835d](https://github.com/LindemannRock/craft-smartlink-manager/commit/10a835d22e014c0e5c9364464389eda34e180657))
* **main:** release 1.7.0 ([a31f28d](https://github.com/LindemannRock/craft-smartlink-manager/commit/a31f28dbe85a38df924556a6a9be5065dc3646ad))
* **main:** release 1.7.0 ([5978949](https://github.com/LindemannRock/craft-smartlink-manager/commit/5978949f053a6e5fc7accc9aae96771481eeb9d7))
* **main:** release 1.7.1 ([0bc5e61](https://github.com/LindemannRock/craft-smartlink-manager/commit/0bc5e61a9739fa19acdb377518cafd1f0260d7c1))
* **main:** release 1.7.1 ([6e3b38e](https://github.com/LindemannRock/craft-smartlink-manager/commit/6e3b38e3fb67195ff597110772b31a3e9534a457))
* **main:** release 1.8.0 ([af64789](https://github.com/LindemannRock/craft-smartlink-manager/commit/af647893ae30445d04b423b81d6d057e5e8fd612))
* **main:** release 1.8.0 ([ab8c894](https://github.com/LindemannRock/craft-smartlink-manager/commit/ab8c894241ede35c84ca061c1b48aec9568f682e))
* **main:** release 1.9.0 ([49279a9](https://github.com/LindemannRock/craft-smartlink-manager/commit/49279a92b0ba86820adcbadb014d913f90d8872a))
* **main:** release 1.9.0 ([9b0b7cc](https://github.com/LindemannRock/craft-smartlink-manager/commit/9b0b7cc1216c8558838237c1d82eb74d34dbfd23))
* **main:** release 1.9.1 ([daf8f8b](https://github.com/LindemannRock/craft-smartlink-manager/commit/daf8f8b885e943f6ca8f35b805d017dd2e7ef51a))
* **main:** release 1.9.1 ([47d7b9f](https://github.com/LindemannRock/craft-smartlink-manager/commit/47d7b9f540d10d75d3d703a7b19bafef7f4720df))
* **main:** release 1.9.2 ([33331fe](https://github.com/LindemannRock/craft-smartlink-manager/commit/33331feda5b84294e28e30ec9c6a1876fa05aa0a))
* **main:** release 1.9.2 ([310abf8](https://github.com/LindemannRock/craft-smartlink-manager/commit/310abf8a302c6d96cbd0bbd73667bf675ec8534e))
* release 1.19.1 ([c1fc18e](https://github.com/LindemannRock/craft-smartlink-manager/commit/c1fc18e529c115fd52c4e465b1cb35d06c9fe2e4))

## [1.19.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.18.0...v1.19.0) - 2025-10-02


### Features

* Add interaction type breakdown to Performance card ([9c47423](https://github.com/LindemannRock/craft-smartlink-manager/commit/9c47423dc73360e24710ff79fcf001badf0d5de9))
* remove redundant enabled and clicks columns from smartlinks table ([ec79d43](https://github.com/LindemannRock/craft-smartlink-manager/commit/ec79d43e4a0b28e4415150a3d6297cdbbe4c069e))


### Bug Fixes

* enabled status requiring two saves to work ([19a7723](https://github.com/LindemannRock/craft-smartlink-manager/commit/19a77233e4ce6add702e903c453217b4d0392fd5))
* enabled status requiring two saves to work ([1106a02](https://github.com/LindemannRock/craft-smartlink-manager/commit/1106a028603c6c0886800ad78cc0822ba66f3b2f))

## [1.19.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.18.0...v1.19.0) - 2025-10-01


### Features

* Add interaction type breakdown to Performance card ([9c47423](https://github.com/LindemannRock/craft-smartlink-manager/commit/9c47423dc73360e24710ff79fcf001badf0d5de9))
* remove redundant enabled and clicks columns from smartlinks table ([ec79d43](https://github.com/LindemannRock/craft-smartlink-manager/commit/ec79d43e4a0b28e4415150a3d6297cdbbe4c069e))

## [1.18.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.17.2...v1.18.0) - 2025-10-01


### Features

* Improve analytics data management and platform display ([d60def7](https://github.com/LindemannRock/craft-smartlink-manager/commit/d60def7a5fa4014e6ed9a201e251bedc28879c4f))


### Bug Fixes

* multi-site analytics tracking ([493bbc4](https://github.com/LindemannRock/craft-smartlink-manager/commit/493bbc427bca5b0ba4e4575f88c4d98ef1405ac9))
* Update URL assignment to check both redirectUrl and buttonUrl formats ([832f196](https://github.com/LindemannRock/craft-smartlink-manager/commit/832f1962242a6be8ac206f21e5d27ea8b1f212bd))

## [1.17.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.17.1...v1.17.2) - 2025-10-01


### Bug Fixes

* Show read-only notice only on Field Layout settings page ([049d7ca](https://github.com/LindemannRock/craft-smartlink-manager/commit/049d7ca021d451ccf7756a1e06af4c4b73949924))

## [1.17.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.17.0...v1.17.1) - 2025-10-01


### Bug Fixes

* Preserve QR source parameter and display destination URLs in analytics ([a579481](https://github.com/LindemannRock/craft-smartlink-manager/commit/a579481cb2fc65772a47fc380405b8c106527f78))

## [1.17.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.16.0...v1.17.0) - 2025-10-01


### Features

* Add read-only mode for Smart Links settings when allowAdminChanges is disabled ([a9ad703](https://github.com/LindemannRock/craft-smartlink-manager/commit/a9ad70344ceaf8b304b848de739600a2d0d00e90))

## [1.16.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.15.0...v1.16.0) - 2025-10-01


### Features

* Add field layout support with project config sync ([21e0ba8](https://github.com/LindemannRock/craft-smartlink-manager/commit/21e0ba8551bd5a7c58e603e93db3651cadcac3cc))

## [1.15.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.14.0...v1.15.0) - 2025-10-01


### Features

* Register project config event handlers and save field layout UID ([3490026](https://github.com/LindemannRock/craft-smartlink-manager/commit/34900265fa6609fd8fbc092d67fa53100dab01dc))

## [1.14.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.7...v1.14.0) - 2025-10-01


### Features

* Add Field Layout support to Smart Links element type ([7b77015](https://github.com/LindemannRock/craft-smartlink-manager/commit/7b77015311250dd08af76b7069c8bb3e0d8377eb))

## [1.13.7](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.6...v1.13.7) - 2025-10-01


### Bug Fixes

* smart link tracking to work with static page caching ([1fb2774](https://github.com/LindemannRock/craft-smartlink-manager/commit/1fb2774df9761bd8b8c5c7aaad9cf925ed969add))

## [1.13.6](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.5...v1.13.6) - 2025-09-30


### Bug Fixes

* wait for tracking to complete before redirect ([4400b5e](https://github.com/LindemannRock/craft-smartlink-manager/commit/4400b5e7196541cb65ceaa86b40bbc570594be60))

## [1.13.5](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.4...v1.13.5) - 2025-09-30


### Bug Fixes

* replace sendBeacon with fetch POST for CDN compatibility ([71a62dd](https://github.com/LindemannRock/craft-smartlink-manager/commit/71a62dd917f1a1d8ec8d4b9bf97b8ac11708af59))

## [1.13.4](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.3...v1.13.4) - 2025-09-30


### Bug Fixes

* use action URLs for tracking endpoints to bypass CDN caching ([67fb674](https://github.com/LindemannRock/craft-smartlink-manager/commit/67fb674273cd8649e817fb45a20ba7d4e765bac4))

## [1.13.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.2...v1.13.3) - 2025-09-30


### Bug Fixes

* use action URLs for tracking endpoints to bypass CDN caching ([44ba917](https://github.com/LindemannRock/craft-smartlink-manager/commit/44ba917e05622ac04902e6ac4426bccbf675e207))

## [1.13.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.1...v1.13.2) - 2025-09-30


### Bug Fixes

* make redirects truly cache-safe by moving URL selection to client-side ([bdbfa15](https://github.com/LindemannRock/craft-smartlink-manager/commit/bdbfa15bacdaf5484602b10e623f935420c509d9))

## [1.13.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.13.0...v1.13.1) - 2025-09-30


### Bug Fixes

* improve tracking and analytics display ([d94701c](https://github.com/LindemannRock/craft-smartlink-manager/commit/d94701c5290c2323bc811a7b1acdf0fd5a8a6f48))

## [1.13.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.12.0...v1.13.0) - 2025-09-30


### Features

* refactor analytics tracking to client-side JavaScript for CDN compatibility ([edfd7a9](https://github.com/LindemannRock/craft-smartlink-manager/commit/edfd7a91bccb7bacc0caeba9ea805e59c2b3cf42))

## [1.12.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.11.0...v1.12.0) - 2025-09-30


### Features

* add QR code cache busting setting to fix tracking with CDN caching ([72eac94](https://github.com/LindemannRock/craft-smartlink-manager/commit/72eac947123e427262617346103543810347fb4d))

## [1.11.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.10.0...v1.11.0) - 2025-09-30


### Features

* enhance settings UI with URL and template configuration options for smart links and QR codes ([239219d](https://github.com/LindemannRock/craft-smartlink-manager/commit/239219d1c4449067f558148b5bab2d1ca0ae7d88))

## [1.10.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.9.2...v1.10.0) - 2025-09-30


### Features

* add configurable URL prefixes for smart links and QR codes ([f7239b2](https://github.com/LindemannRock/craft-smartlink-manager/commit/f7239b2f47d3e3329c1d0bc4dc181e69eb033b4d))
* add custom QR code template settings and update related translations ([c362642](https://github.com/LindemannRock/craft-smartlink-manager/commit/c362642eb71a064e27da7cbc360225efe100ae3e))
* add customizable URL prefixes and templates for smart links and QR codes ([eff264d](https://github.com/LindemannRock/craft-smartlink-manager/commit/eff264d7cc39d6d81d622f1628978a6d261ef28f))

## [1.9.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.9.1...v1.9.2) - 2025-09-30


### Bug Fixes

* update device detection method in RedirectController ([198fc1a](https://github.com/LindemannRock/craft-smartlink-manager/commit/198fc1acadd5a050052b2c1ca8db9343bfea914e))

## [1.9.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.9.0...v1.9.1) - 2025-09-30


### Bug Fixes

* update device detection method in RedirectController ([3e7fb1a](https://github.com/LindemannRock/craft-smartlink-manager/commit/3e7fb1abcfd76bbbbecd9fb4bfca2706edbf47c9))

## [1.9.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.8.0...v1.9.0) - 2025-09-30


### Features

* update caching strategy in RedirectController to vary by device type ([9bb8e4b](https://github.com/LindemannRock/craft-smartlink-manager/commit/9bb8e4bd881509e72fb5f8f60f2c8d9726ddfbc1))

## [1.8.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.7.1...v1.8.0) - 2025-09-30


### Features

* enhance CSRF token response with device detection information ([5af440b](https://github.com/LindemannRock/craft-smartlink-manager/commit/5af440ba912c25b3e97df877cf8f60de1747af26))

## [1.7.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.7.0...v1.7.1) - 2025-09-30


### Bug Fixes

* update site selection logic in multi-site configuration ([d2bd97b](https://github.com/LindemannRock/craft-smartlink-manager/commit/d2bd97baae4bd6f865f9da53621e581f12e36cca))

## [1.7.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.6.0...v1.7.0) - 2025-09-30


### Features

* add CSRF token refresh for cached pages and fix metadata serialization ([c22c2b1](https://github.com/LindemannRock/craft-smartlink-manager/commit/c22c2b138e3c93382621cb7f1fcaaf9999a4c898))


### Bug Fixes

* update instruction for custom redirect template field ([de0a299](https://github.com/LindemannRock/craft-smartlink-manager/commit/de0a299fd959ff56f2f8a48357e0e3424455548f))
* update PHP requirement from ^8.0.2 to ^8.2 in composer.json ([29d375d](https://github.com/LindemannRock/craft-smartlink-manager/commit/29d375d857f2f3eb9277318c24150ac3034e1120))
* use array_key_exists for attribute checks in settings configuration ([31e8b40](https://github.com/LindemannRock/craft-smartlink-manager/commit/31e8b40191b9c7f1d689e86e97a10f26f401a347))

## [1.6.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.5.0...v1.6.0) - 2025-09-25


### Features

* add Smart Links utility template with link statistics and recent analytics ([acf62c7](https://github.com/LindemannRock/craft-smartlink-manager/commit/acf62c7ad344275381fdce7cfbefa74b8f674591))

## [1.5.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.4.2...v1.5.0) - 2025-09-24


### Features

* enhance settings handling with additional debug logging and auto-setting for qrLogoVolumeUid ([a3b7d71](https://github.com/LindemannRock/craft-smartlink-manager/commit/a3b7d7112493de5c0c56a27c29914bf02c87768a))

## [1.4.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.4.1...v1.4.2) - 2025-09-24


### Bug Fixes

* update repository links in README and composer.json to reflect new naming ([a239296](https://github.com/LindemannRock/craft-smartlink-manager/commit/a239296fbe4e9cc70bd86863bd89fbcec3031043))

## [1.4.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.4.0...v1.4.1) - 2025-09-24


### Bug Fixes

* improve description in CleanupAnalyticsJob and format .gitignore entries ([3a58cbc](https://github.com/LindemannRock/craft-smartlink-manager/commit/3a58cbc9cd5403b2413e9a644ec7b7026baab72f))

## [1.4.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.3.0...v1.4.0) - 2025-09-15


### Features

* update README and migration for site settings in Smart Links ([c309b1b](https://github.com/LindemannRock/craft-smartlink-manager/commit/c309b1b98e1a00b75f09c039b6054c736e0ed1b5))

## [1.3.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.2.2...v1.3.0) - 2025-09-15


### Features

* add checkbox group for enabling Smart Links on specific sites ([a0d6f85](https://github.com/LindemannRock/craft-smartlink-manager/commit/a0d6f8586d7135625128b61857bc50d52abcd46d))
* add enabledSites property to Settings model for site-specific Smart Links configuration ([828b105](https://github.com/LindemannRock/craft-smartlink-manager/commit/828b105f4fc2335edec9227be4b0a81198233e31))
* add multi-site management and site selection configuration for Smart Links ([304ebc1](https://github.com/LindemannRock/craft-smartlink-manager/commit/304ebc1470760ad2e8e7f66d11996358bc81f279))
* add site settings and default settings row to smartlinks_settings table ([c143d41](https://github.com/LindemannRock/craft-smartlink-manager/commit/c143d41a1fb7d5b2cd0c2d8deb254284a5bff4e2))
* implement site-specific Smart Links functionality and enable site selection in templates ([6c87105](https://github.com/LindemannRock/craft-smartlink-manager/commit/6c871052fcfa89f39611b97ed62c4bd2d1a04d60))

## [1.2.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.2.1...v1.2.2) - 2025-09-15


### Bug Fixes

* handle empty QR logo and image IDs in SmartLinksController ([d9a7e65](https://github.com/LindemannRock/craft-smartlink-manager/commit/d9a7e65055ca27534f382ad29aec7a95eeaa10e7))

## [1.2.1](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.2.0...v1.2.1) - 2025-09-15


### Bug Fixes

* update copyright notice in LICENSE file ([3a2531c](https://github.com/LindemannRock/craft-smartlink-manager/commit/3a2531cd2086d5dddc2e7a16905ed3ae6fa35f05))

## [1.2.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.1.0...v1.2.0) - 2025-09-14


### Features

* add plugin credit component to settings and analytics templates ([c22cf96](https://github.com/LindemannRock/craft-smartlink-manager/commit/c22cf96fde791c79b1e650964985cf44f8beeba6))

## [1.1.0](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.0.4...v1.1.0) - 2025-09-11


### Features

* enhance README with additional features for image management and landing page customization ([8162b36](https://github.com/LindemannRock/craft-smartlink-manager/commit/8162b36ffec42db3b9701d2cf6dd96cf92f9617f))


### Bug Fixes

* Smart Links database schema to match working installation ([03fe1dd](https://github.com/LindemannRock/craft-smartlink-manager/commit/03fe1dd45e8985bafe8996f3b38dde2d01740057))

## [1.0.4](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.0.3...v1.0.4) - 2025-09-10


### Bug Fixes

* update requirements in README for clarity and consistency ([a17ca25](https://github.com/LindemannRock/craft-smartlink-manager/commit/a17ca2501f162c2c60df0f82449f142f5337d7e3))

## [1.0.3](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.0.2...v1.0.3) - 2025-09-10


### Bug Fixes

* update displayName method to return plugin name and rename iconPath to icon ([aca60a0](https://github.com/LindemannRock/craft-smartlink-manager/commit/aca60a06bc689820a2d407270541e1c4222d5853))

## [1.0.2](https://github.com/LindemannRock/craft-smartlink-manager/compare/v1.0.1...v1.0.2) - 2025-09-02


### Bug Fixes

* remove development backups and IDE files ([f078fdb](https://github.com/LindemannRock/craft-smartlink-manager/commit/f078fdb024b40398b2ad93c9d9499ffc9172a021))

## 1.0.1 - 2025-09-02


### Features

* initial Smart Links plugin implementation ([6b5c0ed](https://github.com/LindemannRock/craft-smartlink-manager/commit/6b5c0ed5911f8ecdb803cb0c76395fdce7bb03ef))
